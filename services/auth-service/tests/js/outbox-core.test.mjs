// Tests unitaires de la logique outbox hors ligne (outbox-core.js).
// Exécution : node --test tests/js/outbox-core.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import vm from 'node:vm';

const here = dirname(fileURLToPath(import.meta.url));
const corePath = join(here, '../../public/outbox-core.js');
const sandbox = {};
vm.runInNewContext(readFileSync(corePath, 'utf8'), sandbox);

const {
    makeEntry, entrySignature, isRecentDuplicate,
    flushableEntries, releveEntries, anomalieEntries,
    toScanPayload, toSyncBody, toAnomaliePayload,
    transitionAfterOutcome, nextRetryDelayMs, isTransientMessage,
    resetForRetry, pendingCount, badgeText, canEnqueue,
    MAX_ENTRIES_PER_USER, MAX_ATTEMPTS, DEDUPE_WINDOW_MS,
    STATUS_PENDING, STATUS_SYNCING, STATUS_FAILED, STATUS_NEEDS_LOGIN,
    KINDS,
} = sandbox;

const NOW = '2026-11-23T10:00:00.000Z';
const NOW_MS = Date.parse(NOW);
const USER_A = 'user-a-uuid';
const USER_B = 'user-b-uuid';
const CAMPAIGN = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

function releveInput(over = {}) {
    return {
        client_ref: '11111111-2222-3333-4444-555555555555',
        user_id: USER_A,
        kind: KINDS.RELEVE,
        campaign_id: CAMPAIGN,
        code: 'PAT-2026-00001',
        scanned_at: '2026-11-23T09:55:00.000Z',
        source: 'offline',
        ...over,
    };
}

function anomalieInput(over = {}) {
    return {
        client_ref: '22222222-3333-4444-5555-666666666666',
        user_id: USER_A,
        kind: KINDS.ANOMALIE,
        campaign_id: CAMPAIGN,
        code: 'PAT-2026-00002',
        type: 'endommage',
        description: 'Coin éraflé',
        scanned_at: '2026-11-23T09:56:00.000Z',
        source: 'live',
        ...over,
    };
}

function makeReleve(over = {}) {
    const r = makeEntry(releveInput(over), NOW);
    assert.equal(r.ok, true, JSON.stringify(r.errors));
    return r.entry;
}

function makeAnomalie(over = {}) {
    const r = makeEntry(anomalieInput(over), NOW);
    assert.equal(r.ok, true, JSON.stringify(r.errors));
    return r.entry;
}

// ---------------- Construction ----------------

test('makeEntry : champs préservés (client_ref, scanned_at, source)', () => {
    const e = makeReleve();
    assert.equal(e.client_ref, '11111111-2222-3333-4444-555555555555');
    assert.equal(e.scanned_at, '2026-11-23T09:55:00.000Z'); // heure terrain, pas NOW
    assert.equal(e.queued_at, NOW);
    assert.equal(e.source, 'offline');
    assert.equal(e.status, STATUS_PENDING);
    assert.equal(e.attempts, 0);
});

test('makeEntry : saisie invalide refusée', () => {
    assert.equal(makeEntry({ ...releveInput(), code: '' }, NOW).ok, false);
    assert.equal(makeEntry({ ...releveInput(), kind: 'mouvement' }, NOW).ok, false);
    assert.equal(makeEntry(anomalieInput({ type: 'invente' }), NOW).ok, false);
    // Anomalie : code OU asset_uuid suffit.
    assert.equal(makeEntry(anomalieInput({ code: '', asset_uuid: CAMPAIGN }), NOW).ok, true);
    assert.equal(makeEntry(anomalieInput({ code: '', asset_uuid: null }), NOW).ok, false);
});

// ---------------- Isolation par utilisateur ----------------

test('flushableEntries : seuls les pending/needs_login de l’utilisateur', () => {
    const a1 = makeReleve({ client_ref: 'a1' });
    const a2 = makeReleve({ client_ref: 'a2', user_id: USER_B });
    const a3 = makeReleve({ client_ref: 'a3' });
    a3.status = STATUS_FAILED;
    const entries = [a1, a2, a3];

    const forA = flushableEntries(entries, USER_A, NOW_MS);
    assert.deepEqual(forA.map(e => e.client_ref), ['a1']);

    const forB = flushableEntries(entries, USER_B, NOW_MS);
    assert.deepEqual(forB.map(e => e.client_ref), ['a2']);
});

test('pendingCount et badge : comptent uniquement l’utilisateur courant', () => {
    const entries = [
        makeReleve({ client_ref: 'a1' }),
        makeReleve({ client_ref: 'a2' }),
        makeReleve({ client_ref: 'b1', user_id: USER_B }),
        (() => { const e = makeReleve({ client_ref: 'a3' }); e.status = STATUS_NEEDS_LOGIN; return e; })(),
        (() => { const e = makeReleve({ client_ref: 'a4' }); e.status = STATUS_FAILED; return e; })(),
    ];
    assert.equal(pendingCount(entries, USER_A), 3); // a1,a2 pending + a3 needs_login
    assert.equal(pendingCount(entries, USER_B), 1);
    assert.equal(badgeText(3), '3 scans en attente');
    assert.equal(badgeText(1), '1 scan en attente');
    assert.equal(badgeText(0), '');
});

// ---------------- Anti double-tap ----------------

test('isRecentDuplicate : même signature dans la fenêtre = doublon', () => {
    const first = makeReleve();
    const second = makeReleve({ client_ref: 'different-ref' }); // même signature, ref différente
    assert.equal(isRecentDuplicate(first, second, NOW_MS), true);

    // signature différente → pas doublon
    const other = makeReleve({ code: 'AUTRE-CODE' });
    assert.equal(isRecentDuplicate(first, other, NOW_MS), false);

    // hors fenêtre → pas doublon
    const old = makeReleve();
    old.queued_at = new Date(NOW_MS - DEDUPE_WINDOW_MS - 1000).toISOString();
    assert.equal(isRecentDuplicate(first, old, NOW_MS), false);
});

test('entrySignature inclut user, kind, campagne, code, type', () => {
    const a = makeReleve();
    const b = makeReleve({ client_ref: 'x' });
    assert.equal(entrySignature(a), entrySignature(b));
    assert.notEqual(entrySignature(a), entrySignature(makeAnomalie()));
    assert.notEqual(entrySignature(a), entrySignature(makeReleve({ user_id: USER_B })));
});

// ---------------- Payloads de rejeu ----------------

test('toSyncBody : payload /scan/sync avec client_ref et scanned_at', () => {
    const e = makeReleve();
    const body = toSyncBody([e], USER_A);
    assert.equal(body.scans.length, 1);
    assert.equal(body.scans[0].client_ref, e.client_ref);
    assert.equal(body.scans[0].campaign_id, CAMPAIGN);
    assert.equal(body.scans[0].code, 'PAT-2026-00001');
    assert.equal(body.scans[0].scanned_at, '2026-11-23T09:55:00.000Z');
    assert.equal(body.scans[0].source, 'offline');
});

test('toSyncBody : entrée d’un autre utilisateur exclue', () => {
    const entries = [makeReleve({ client_ref: 'a1' }), makeReleve({ client_ref: 'b1', user_id: USER_B })];
    const body = toSyncBody(entries, USER_A);
    assert.equal(body.scans.length, 1);
    assert.equal(body.scans[0].client_ref, 'a1');
    assert.equal(toSyncBody(entries, USER_B).scans[0].client_ref, 'b1');
});

test('toSyncBody : aucun relevé → null', () => {
    assert.equal(toSyncBody([makeAnomalie()], USER_A), null);
});

test('toAnomaliePayload : code brut + asset_uuid optionnel', () => {
    const e = makeAnomalie({ asset_uuid: CAMPAIGN });
    const p = toAnomaliePayload(e);
    assert.equal(p.client_ref, e.client_ref);
    assert.equal(p.code, 'PAT-2026-00002');
    assert.equal(p.type, 'endommage');
    assert.equal(p.asset_uuid, CAMPAIGN);

    const e2 = makeAnomalie();
    assert.equal('asset_uuid' in toAnomaliePayload(e2), false);
});

// ---------------- Transitions d’état ----------------

test('succès et doublon → suppression avec récap', () => {
    const e = makeReleve();
    const ok = transitionAfterOutcome(e, { type: 'success', result: 'trouve' }, NOW_MS);
    assert.equal(ok.action, 'delete');
    assert.equal(ok.recap.result, 'trouve');

    const dup = transitionAfterOutcome(makeReleve(), { type: 'duplicate' }, NOW_MS);
    assert.equal(dup.action, 'delete');
    assert.equal(dup.recap.result, 'deja_synchronise');
});

test('401/419 → needs_login, file intacte', () => {
    const e = makeReleve();
    const t = transitionAfterOutcome(e, { type: 'auth', message: 'Session expirée.' }, NOW_MS);
    assert.equal(t.action, 'keep');
    assert.equal(t.entry.status, STATUS_NEEDS_LOGIN);
    assert.equal(t.entry.attempts, 0); // pas de retry compté
});

test('403 et erreur métier → failed immédiat', () => {
    const e1 = makeReleve();
    const t1 = transitionAfterOutcome(e1, { type: 'forbidden', message: 'Permission refusée.' }, NOW_MS);
    assert.equal(t1.entry.status, STATUS_FAILED);
    assert.equal(t1.entry.last_error, 'Permission refusée.');

    const e2 = makeReleve();
    const t2 = transitionAfterOutcome(e2, { type: 'business', message: 'Campagne clôturée.' }, NOW_MS);
    assert.equal(t2.entry.status, STATUS_FAILED);
});

test('échec réseau → pending + backoff, failed après MAX_ATTEMPTS', () => {
    let e = makeReleve();
    for (let i = 0; i < MAX_ATTEMPTS - 1; i++) {
        const t = transitionAfterOutcome(e, { type: 'network', message: 'Réseau coupé.' }, NOW_MS);
        assert.equal(t.action, 'keep');
        assert.equal(t.entry.status, STATUS_PENDING);
        assert.ok(Date.parse(t.entry.next_retry_at) > NOW_MS);
        e = t.entry;
    }
    const last = transitionAfterOutcome(e, { type: 'network' }, NOW_MS);
    assert.equal(last.entry.status, STATUS_FAILED);
    assert.equal(last.entry.attempts, MAX_ATTEMPTS);
});

test('backoff borné et transitoire détecté', () => {
    assert.equal(nextRetryDelayMs(0), 30000);
    assert.equal(nextRetryDelayMs(1), 60000);
    assert.equal(nextRetryDelayMs(4), 300000);
    assert.equal(nextRetryDelayMs(99), 300000); // plafonné
    assert.equal(isTransientMessage('Service métier injoignable.'), true);
    assert.equal(isTransientMessage('La campagne n\'est pas en cours.'), false);
});

test('resetForRetry : failed → pending, compteur remis à zéro', () => {
    const e = makeReleve();
    e.status = STATUS_FAILED;
    e.attempts = MAX_ATTEMPTS;
    e.last_error = 'x';
    const r = resetForRetry(e);
    assert.equal(r.status, STATUS_PENDING);
    assert.equal(r.attempts, 0);
    assert.equal(r.last_error, null);
});

// ---------------- Plafond ----------------

test('canEnqueue : plafond de 500 entrées par utilisateur', () => {
    const entries = [];
    for (let i = 0; i < MAX_ENTRIES_PER_USER; i++) {
        entries.push(makeReleve({ client_ref: 'ref-' + i, code: 'C' + i }));
    }
    assert.equal(canEnqueue(entries, USER_A), false);
    // Un autre utilisateur n'est pas impacté.
    assert.equal(canEnqueue(entries, USER_B), true);
});
