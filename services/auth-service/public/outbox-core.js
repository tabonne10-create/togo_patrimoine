/*
 * TogoPatrim — logique pure de l'outbox hors ligne (testable hors navigateur).
 * Chargé par outbox.js ; réutilisé par les tests node (vm).
 *
 * Règles :
 * - Chaque entrée porte user_id : le flush et le badge ne concernent
 *   QUE l'utilisateur connecté. Les entrées des autres comptes restent
 *   en file, invisibles et non rejouées (poste partagé).
 * - client_ref uuid généré une fois à l'enfilement, jamais régénéré :
 *   c'est la clé d'idempotence côté serveur.
 * - scanned_at = heure réelle de l'action terrain, pas l'heure de rejeu.
 * - Le token CSRF n'est JAMAIS stocké ici : il est lu depuis la meta
 *   au moment du flush (un ancien token provoquerait des 419 en boucle
 *   après reconnexion).
 * - Plafond : MAX_ENTRIES_PER_USER entrées par utilisateur.
 * - Après MAX_ATTEMPTS échecs : statut 'failed', rejeu manuel (« Réessayer »).
 *
 * Limites documentées :
 * - IndexedDB peut être évincé par iOS Safari sous pression mémoire.
 * - Les entrées 'needs_login' (401/419) survivent à la déconnexion :
 *   elles sont rejouées après reconnexion du MÊME utilisateur.
 */
'use strict';

var OUTBOX_DB_NAME = 'togopatrim-outbox';
var OUTBOX_STORE = 'items';
var OUTBOX_DB_VERSION = 1;

var MAX_ENTRIES_PER_USER = 500;
var MAX_ATTEMPTS = 5;
var DEDUPE_WINDOW_MS = 10000; // anti double-tap : même signature < 10 s

var STATUS_PENDING = 'pending';
var STATUS_SYNCING = 'syncing';
var STATUS_FAILED = 'failed';
var STATUS_NEEDS_LOGIN = 'needs_login';

var KINDS = { RELEVE: 'releve', ANOMALIE: 'anomalie' };

var ECART_TYPES = ['endommage', 'localisation_douteuse'];

// ------------------------------------------------------------------
// Construction et validation d'une entrée
// ------------------------------------------------------------------

// input : {client_ref, user_id, kind, campaign_id, code,
//          type?, description?, asset_uuid?, scanned_at, source}
// now   : ISO string (injectée pour les tests)
// Retourne {ok:true, entry} ou {ok:false, errors:[…]}.
function makeEntry(input, now) {
    var errors = [];
    var kind = input && input.kind;

    if (!input || !input.client_ref) { errors.push('client_ref manquant'); }
    if (!input || !input.user_id) { errors.push('user_id manquant'); }
    if (kind !== KINDS.RELEVE && kind !== KINDS.ANOMALIE) { errors.push('kind invalide'); }
    if (!input || !input.campaign_id) { errors.push('campaign_id manquant'); }
    var hasCode = input && input.code && String(input.code).trim() !== '';
    var hasAsset = input && input.asset_uuid;
    if (kind === KINDS.ANOMALIE && !hasCode && !hasAsset) {
        errors.push('code ou asset_uuid manquant');
    } else if (kind === KINDS.RELEVE && !hasCode) {
        errors.push('code manquant');
    }
    if (kind === KINDS.ANOMALIE && ECART_TYPES.indexOf(input.type) === -1) {
        errors.push('type d\'écart invalide');
    }
    if (errors.length) { return { ok: false, errors: errors }; }

    return {
        ok: true,
        entry: {
            client_ref: String(input.client_ref),
            user_id: String(input.user_id),
            kind: kind,
            campaign_id: String(input.campaign_id),
            code: String(input.code || ''),
            type: kind === KINDS.ANOMALIE ? String(input.type) : null,
            description: kind === KINDS.ANOMALIE ? (input.description || null) : null,
            asset_uuid: kind === KINDS.ANOMALIE && input.asset_uuid ? String(input.asset_uuid) : null,
            scanned_at: input.scanned_at || now,
            queued_at: now,
            source: input.source === 'offline' ? 'offline' : 'live',
            status: STATUS_PENDING,
            attempts: 0,
            last_error: null,
            next_retry_at: null,
        }
    };
}

// Signature métier : deux entrées identiques dans la fenêtre
// DEDUPE_WINDOW_MS sont considérées un double-tap.
function entrySignature(e) {
    return [e.user_id, e.kind, e.campaign_id, e.code,
        e.type || '', e.description || '', e.asset_uuid || ''].join('|');
}

function isRecentDuplicate(a, b, nowMs) {
    if (!a || !b) { return false; }
    if (entrySignature(a) !== entrySignature(b)) { return false; }
    var ta = Date.parse(a.queued_at);
    var tb = Date.parse(b.queued_at);
    if (isNaN(ta) || isNaN(tb)) { return false; }
    return Math.abs(ta - tb) <= DEDUPE_WINDOW_MS && Math.abs(ta - nowMs) <= DEDUPE_WINDOW_MS;
}

// ------------------------------------------------------------------
// Rejeu : regroupement et payloads
// ------------------------------------------------------------------

// Entrées éligibles au flush pour un utilisateur donné.
// needs_login est inclus : après reconnexion, la page se recharge
// et le flush rejoue automatiquement avec le nouveau token CSRF.
function flushableEntries(entries, userId, nowMs) {
    return (entries || []).filter(function (e) {
        if (!e || e.user_id !== String(userId)) { return false; }
        if (e.status !== STATUS_PENDING && e.status !== STATUS_NEEDS_LOGIN) { return false; }
        if (e.next_retry_at && Date.parse(e.next_retry_at) > nowMs) { return false; }
        return true;
    });
}

function releveEntries(entries, userId) {
    return flushableEntries(entries, userId, Date.now())
        .filter(function (e) { return e.kind === KINDS.RELEVE; });
}

function anomalieEntries(entries, userId) {
    return flushableEntries(entries, userId, Date.now())
        .filter(function (e) { return e.kind === KINDS.ANOMALIE; });
}

// Payload d'une entrée relevé pour POST /scan/sync.
function toScanPayload(e) {
    return {
        client_ref: e.client_ref,
        campaign_id: e.campaign_id,
        code: e.code,
        scanned_at: e.scanned_at,
        source: e.source,
    };
}

// Corps complet de POST /scan/sync : tous les relevés en attente
// (le serveur regroupe lui-même par campagne).
function toSyncBody(entries, userId) {
    var scans = releveEntries(entries, userId).map(toScanPayload);
    return scans.length ? { scans: scans } : null;
}

// Payload d'une anomalie pour POST /scan/anomalie (une par une :
// le contrat service est unitaire et le volume est faible).
function toAnomaliePayload(e) {
    var payload = {
        client_ref: e.client_ref,
        campaign_id: e.campaign_id,
        code: e.code,
        type: e.type,
        description: e.description,
    };
    if (e.asset_uuid) { payload.asset_uuid = e.asset_uuid; }
    return payload;
}

// ------------------------------------------------------------------
// Transitions d'état
// ------------------------------------------------------------------

// Backoff exponentiel borné : 30 s → 10 min max.
function nextRetryDelayMs(attempts) {
    var delays = [30000, 60000, 120000, 240000, 300000];
    var i = Math.min(Math.max(attempts, 0), delays.length - 1);
    return delays[i];
}

// Une erreur « transitoire » mérite une nouvelle tentative automatique ;
// une erreur métier (campagne fermée, permission, validation) non.
function isTransientMessage(msg) {
    return /injoignable|indisponible|timeout|délai|503|504|réseau|network/i
        .test(String(msg || ''));
}

// outcomes possibles :
//   {type:'success'|'duplicate'}          → supprimer l'entrée (récap)
//   {type:'network'|'server'|'transient'} → pending + backoff, ou failed à MAX_ATTEMPTS
//   {type:'auth'}                          → needs_login (file intacte)
//   {type:'forbidden'|'business'}          → failed + message
// Retourne {action:'delete'|'keep', entry, recap?}.
function transitionAfterOutcome(entry, outcome, nowMs) {
    switch (outcome.type) {
        case 'success':
        case 'duplicate':
            return { action: 'delete', entry: entry,
                recap: { client_ref: entry.client_ref, kind: entry.kind,
                    result: outcome.type === 'duplicate' ? 'deja_synchronise' : (outcome.result || 'ok') } };

        case 'auth':
            entry.status = STATUS_NEEDS_LOGIN;
            entry.last_error = outcome.message || 'Session expirée.';
            return { action: 'keep', entry: entry };

        case 'forbidden':
        case 'business':
            entry.status = STATUS_FAILED;
            entry.last_error = outcome.message || 'Refusé par le serveur.';
            return { action: 'keep', entry: entry };

        case 'network':
        case 'server':
        case 'transient':
        default: {
            entry.attempts = (entry.attempts || 0) + 1;
            entry.last_error = outcome.message || 'Échec réseau.';
            if (entry.attempts >= MAX_ATTEMPTS) {
                entry.status = STATUS_FAILED;
                entry.next_retry_at = null;
            } else {
                entry.status = STATUS_PENDING;
                entry.next_retry_at = new Date(nowMs + nextRetryDelayMs(entry.attempts)).toISOString();
            }
            return { action: 'keep', entry: entry };
        }
    }
}

// « Réessayer » : remet une entrée failed en pending (compteur remis à zéro).
function resetForRetry(entry) {
    if (!entry || entry.status !== STATUS_FAILED) { return entry; }
    entry.status = STATUS_PENDING;
    entry.attempts = 0;
    entry.last_error = null;
    entry.next_retry_at = null;
    return entry;
}

// ------------------------------------------------------------------
// Badge et comptage
// ------------------------------------------------------------------

// Le badge ne compte QUE les entrées de l'utilisateur connecté :
// pending + needs_login (failed est listé à part sur /scan).
function pendingCount(entries, userId) {
    return (entries || []).filter(function (e) {
        return e && e.user_id === String(userId)
            && (e.status === STATUS_PENDING || e.status === STATUS_NEEDS_LOGIN);
    }).length;
}

function badgeText(count) {
    if (count <= 0) { return ''; }
    return count + (count > 1 ? ' scans en attente' : ' scan en attente');
}

// Plafond par utilisateur : l'entrée n°501 est refusée.
function canEnqueue(entries, userId) {
    var n = (entries || []).filter(function (e) {
        return e && e.user_id === String(userId);
    }).length;
    return n < MAX_ENTRIES_PER_USER;
}
