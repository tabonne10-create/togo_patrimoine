/*
 * TogoPatrim — outbox IndexedDB + rejeu des écritures hors ligne (P2).
 * Dépend de outbox-core.js (fonctions pures chargées avant ce script).
 *
 * Flux :
 *   formulaire /scan/releve|anomalie → enqueue() → flush() immédiat.
 *   flush() : POST /scan/sync (relevés, groupés côté serveur) puis
 *   POST /scan/anomalie une par une. Le token CSRF est lu depuis la
 *   meta À CHAQUE flush — jamais stocké (419 en boucle sinon).
 *
 * Sécurité :
 *   - user_id sur chaque entrée ; flush et badge limités à
 *     l'utilisateur de la page (window.TOGOPATRIM.userId).
 *   - Rien dans CacheStorage : l'outbox survit au LOGOUT du SW pour
 *     permettre le rejeu après reconnexion (419 → needs_login).
 *   - Aucun secret stocké : ni token, ni CSRF, ni cookie.
 *
 * Déclencheurs de flush : enfilement, événement 'online', intervalle
 * 60 s, retour sur /scan, bouton « Tout synchroniser », après login
 * (rechargement de page).
 */
'use strict';

(function () {
    var CFG = window.TOGOPATRIM || {};
    var USER_ID = CFG.userId ? String(CFG.userId) : null;
    if (!USER_ID || typeof indexedDB === 'undefined') { return; }

    var db = null;
    var flushing = false;
    var lastRecap = null;

    // ---------------- IndexedDB ----------------

    function openDb() {
        return new Promise(function (resolve, reject) {
            var req = indexedDB.open(OUTBOX_DB_NAME, OUTBOX_DB_VERSION);
            req.onupgradeneeded = function () {
                var d = req.result;
                if (!d.objectStoreNames.contains(OUTBOX_STORE)) {
                    var store = d.createObjectStore(OUTBOX_STORE, { keyPath: 'client_ref' });
                    store.createIndex('by_user', 'user_id', { unique: false });
                    store.createIndex('by_status', 'status', { unique: false });
                }
            };
            req.onsuccess = function () { resolve(req.result); };
            req.onerror = function () { reject(req.error); };
        });
    }

    function tx(mode, fn) {
        return openDb().then(function (d) {
            return new Promise(function (resolve, reject) {
                var t = d.transaction(OUTBOX_STORE, mode);
                var store = t.objectStore(OUTBOX_STORE);
                var out = fn(store);
                t.oncomplete = function () { resolve(out && out.result !== undefined ? out.result : out); };
                t.onerror = function () { reject(t.error); };
                t.onabort = function () { reject(t.error); };
            });
        });
    }

    function allEntries() {
        return tx('readonly', function (store) {
            return store.getAll();
        });
    }

    function putEntry(entry) {
        return tx('readwrite', function (store) {
            store.put(entry);
        });
    }

    function deleteEntry(clientRef) {
        return tx('readwrite', function (store) {
            store.delete(clientRef);
        });
    }

    // ---------------- HTTP ----------------

    // Token CSRF lu à chaque appel : un token périmé après reconnexion
    // ne doit jamais être rejoué depuis la file.
    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function apiPost(path, body) {
        return fetch(path, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(body),
        }).then(function (res) {
            return res.json().catch(function () { return {}; })
                .then(function (json) { return { status: res.status, json: json }; });
        });
    }

    // Traduit une réponse HTTP en outcome pour transitionAfterOutcome.
    function classifyHttp(res) {
        if (res.status === 401 || res.status === 419) {
            return { type: 'auth', message: 'Session expirée — reconnectez-vous.' };
        }
        if (res.status === 403) {
            return { type: 'forbidden', message: (res.json && res.json.message) || 'Permission refusée.' };
        }
        if (res.status === 400 || res.status === 422) {
            return { type: 'business', message: (res.json && res.json.message) || 'Données refusées par le serveur.' };
        }
        if (res.status >= 500) {
            return { type: 'server', message: (res.json && res.json.message) || 'Service indisponible.' };
        }
        return null; // 2xx : le détail est par entrée
    }

    // ---------------- Flush ----------------

    // Remet en 'pending' les entrées restées 'syncing' : un onglet
    // fermé en pleine synchronisation ne doit pas les bloquer à jamais.
    function resetStaleSyncing(entries) {
        return Promise.all(entries.map(function (e) {
            if (e.status === STATUS_SYNCING) {
                e.status = STATUS_PENDING;
                return putEntry(e);
            }
        }));
    }

    function markSyncing(entries, refs) {
        var wanted = {};
        refs.forEach(function (r) { wanted[r] = true; });
        return Promise.all(entries.map(function (e) {
            if (wanted[e.client_ref]
                && (e.status === STATUS_PENDING || e.status === STATUS_NEEDS_LOGIN)) {
                e.status = STATUS_SYNCING;
                return putEntry(e);
            }
        }));
    }

    function applyOutcome(entry, outcome) {
        var t = transitionAfterOutcome(entry, outcome, Date.now());
        if (t.action === 'delete') {
            return deleteEntry(entry.client_ref).then(function () {
                if (t.recap) { lastRecap.push(t.recap); }
            });
        }
        return putEntry(t.entry);
    }

    function flush() {
        if (flushing) { return Promise.resolve({ skipped: true }); }
        flushing = true;
        lastRecap = [];

        return allEntries().then(function (entries) {
            return resetStaleSyncing(entries).then(function () { return entries; });
        }).then(function (entries) {
            var now = Date.now();
            var releves = flushableEntries(entries, USER_ID, now)
                .filter(function (e) { return e.kind === KINDS.RELEVE; });
            var anomalies = flushableEntries(entries, USER_ID, now)
                .filter(function (e) { return e.kind === KINDS.ANOMALIE; });
            var refs = releves.concat(anomalies).map(function (e) { return e.client_ref; });
            if (!refs.length) { flushing = false; return { done: 0 }; }

            // Corps calculé AVANT le marquage 'syncing' : toSyncBody ne
            // retient que pending/needs_login.
            var syncBody = releves.length ? toSyncBody(entries, USER_ID) : null;

            return markSyncing(entries, refs).then(function () {
                // 1) Relevés : un seul POST /scan/sync pour tout le lot.
                var scanStep = syncBody
                    ? apiPost('/scan/sync', syncBody).then(function (res) {
                        var httpOutcome = classifyHttp(res);
                        if (httpOutcome) {
                            return Promise.all(releves.map(function (e) {
                                var cur = Object.assign({}, e, { status: STATUS_SYNCING });
                                return applyOutcome(cur, httpOutcome);
                            }));
                        }
                        var results = (res.json && res.json.results) || {};
                        return Promise.all(releves.map(function (e) {
                            var r = results[e.client_ref];
                            var outcome;
                            if (!r) {
                                outcome = { type: 'transient', message: 'Résultat absent de la réponse.' };
                            } else if (r.status === 'ok') {
                                outcome = { type: r.duplicate ? 'duplicate' : 'success', result: r.result };
                            } else {
                                outcome = isTransientMessage(r.error)
                                    ? { type: 'transient', message: r.error }
                                    : { type: 'business', message: r.error || 'Scan refusé.' };
                            }
                            return applyOutcome(Object.assign({}, e, { status: STATUS_SYNCING }), outcome);
                        }));
                    })
                    : Promise.resolve();

                // 2) Anomalies : une par une (contrat unitaire).
                var anomalyStep = anomalies.reduce(function (chain, e) {
                    return chain.then(function () {
                        return apiPost('/scan/anomalie', toAnomaliePayload(e)).then(function (res) {
                            var httpOutcome = classifyHttp(res);
                            if (httpOutcome) {
                                return applyOutcome(Object.assign({}, e, { status: STATUS_SYNCING }), httpOutcome);
                            }
                            var data = res.json && res.json.data;
                            var dup = !!(data && data.discrepancy && data.discrepancy.duplicate);
                            var ok = !!(res.json && res.json.ok);
                            var outcome = ok
                                ? { type: dup ? 'duplicate' : 'success' }
                                : { type: isTransientMessage(res.json && res.json.message) ? 'transient' : 'business',
                                    message: (res.json && res.json.message) || 'Signalement refusé.' };
                            return applyOutcome(Object.assign({}, e, { status: STATUS_SYNCING }), outcome);
                        }).catch(function () {
                            return applyOutcome(Object.assign({}, e, { status: STATUS_SYNCING }),
                                { type: 'network', message: 'Réseau indisponible.' });
                        });
                    });
                }, Promise.resolve());

                return Promise.all([scanStep, anomalyStep]).then(function () {
                    flushing = false;
                    return refreshBadge().then(function () { return { recap: lastRecap }; });
                });
            });
        }).catch(function (err) {
            flushing = false;
            // IndexedDB indisponible : on ne casse rien, la file reste.
            console.warn('Outbox indisponible :', err);
            return { error: true };
        });
    }

    // ---------------- Enfilement ----------------

    function enqueue(input) {
        var made = makeEntry(input, new Date().toISOString());
        if (!made.ok) {
            return Promise.resolve({ ok: false, errors: made.errors });
        }
        var entry = made.entry;

        return allEntries().then(function (entries) {
            // Plafond par utilisateur.
            if (!canEnqueue(entries, USER_ID)) {
                return { ok: false, error: 'File pleine (500 éléments). Synchronisez avant d\'ajouter d\'autres relevés.' };
            }
            // Anti double-tap : même signature récente → on garde l'existante.
            var nowMs = Date.now();
            var dup = entries.find(function (e) {
                return isRecentDuplicate(e, entry, nowMs);
            });
            if (dup) {
                return { ok: true, entry: dup, deduplicated: true };
            }
            return putEntry(entry).then(function () {
                return { ok: true, entry: entry };
            });
        }).then(function (res) {
            if (res && res.ok) {
                refreshBadge();
                // Tente un flush immédiat : en ligne c'est quasi temps réel.
                flush();
            }
            return res;
        }).catch(function () {
            return { ok: false, error: 'Stockage local indisponible (IndexedDB).' };
        });
    }

    // UUID v4 : crypto.randomUUID partout ailleurs, repli manuel.
    function uuid() {
        if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
    }

    // ---------------- UI ----------------

    function badgeEl() { return document.getElementById('outbox-badge'); }
    function recapEl() { return document.getElementById('outbox-recap'); }

    function refreshBadge() {
        return allEntries().then(function (entries) {
            var n = pendingCount(entries, USER_ID);
            var el = badgeEl();
            if (el) {
                el.textContent = badgeText(n);
                el.style.display = n > 0 ? 'inline-flex' : 'none';
            }
            renderPanel(entries);
            return n;
        }).catch(function () { return 0; });
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    var STATUS_LABELS = {
        pending: 'En attente', syncing: 'Envoi…', failed: 'Échec', needs_login: 'Session requise',
    };

    function renderPanel(entries) {
        var panel = document.getElementById('outbox-panel');
        if (!panel) { return; }
        var mine = (entries || []).filter(function (e) { return e && e.user_id === USER_ID; });
        if (!mine.length) {
            panel.innerHTML = '';
            panel.style.display = 'none';
            return;
        }
        panel.style.display = '';
        var html = '<h3>File de synchronisation</h3><ul class="outbox-liste">';
        mine.forEach(function (e) {
            var label = e.kind === KINDS.ANOMALIE ? 'Écart' : 'Relevé';
            html += '<li class="outbox-item outbox-' + esc(e.status) + '">'
                + '<span class="outbox-kind">' + label + '</span> '
                + '<code>' + esc(e.code) + '</code> '
                + '<span class="badge">' + esc(STATUS_LABELS[e.status] || e.status) + '</span>'
                + (e.attempts ? ' <span class="outbox-tentatives">' + e.attempts + ' essai(s)</span>' : '')
                + (e.last_error ? ' <span class="outbox-erreur">' + esc(e.last_error) + '</span>' : '')
                + '<span class="outbox-actions">';
            if (e.status === STATUS_FAILED) {
                html += '<button type="button" class="btn-mini" data-outbox-retry="' + esc(e.client_ref) + '">Réessayer</button>';
            }
            html += '<button type="button" class="btn-mini btn-mini-danger" data-outbox-delete="' + esc(e.client_ref) + '">Supprimer</button>'
                + '</span></li>';
        });
        html += '</ul>'
            + '<div class="outbox-toolbar">'
            + '<button type="button" id="outbox-flush" class="btn-mini">Tout synchroniser</button>'
            + '<span class="outbox-info">Entrées réservées à votre compte.</span>'
            + '</div>';
        panel.innerHTML = html;

        panel.querySelectorAll('[data-outbox-retry]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var ref = btn.getAttribute('data-outbox-retry');
                allEntries().then(function (entries) {
                    var e = entries.find(function (x) { return x.client_ref === ref; });
                    if (e) { return putEntry(resetForRetry(e)); }
                }).then(refreshBadge).then(flush);
            });
        });
        panel.querySelectorAll('[data-outbox-delete]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                deleteEntry(btn.getAttribute('data-outbox-delete')).then(refreshBadge);
            });
        });
        var flushBtn = document.getElementById('outbox-flush');
        if (flushBtn) {
            flushBtn.addEventListener('click', function () { flush().then(showRecap); });
        }
    }

    function showRecap() {
        var el = recapEl();
        if (!el) { return; }
        if (!lastRecap || !lastRecap.length) {
            el.style.display = 'none';
            el.innerHTML = '';
            return;
        }
        var ok = lastRecap.filter(function (r) { return r.result !== 'deja_synchronise'; }).length;
        var dup = lastRecap.filter(function (r) { return r.result === 'deja_synchronise'; }).length;
        var parts = [];
        if (ok) { parts.push(ok + ' élément(s) synchronisé(s)'); }
        if (dup) { parts.push(dup + ' déjà synchronisé(s)'); }
        el.textContent = parts.join(' — ') + '.';
        el.style.display = '';
        setTimeout(function () { el.style.display = 'none'; }, 8000);
    }

    // ---------------- Interception des formulaires ----------------

    function readForm(form) {
        var data = {};
        new FormData(form).forEach(function (v, k) { data[k] = v; });
        return data;
    }

    function bindForm(form, kind) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var btn = form.querySelector('button[type="submit"], button:not([type])');
            if (btn) { btn.disabled = true; }

            var f = readForm(form);
            var scannedAt = new Date().toISOString();
            var online = navigator.onLine;
            var input = {
                client_ref: uuid(),
                user_id: USER_ID,
                kind: kind,
                campaign_id: f.campaign_id,
                code: kind === KINDS.RELEVE ? f.code : (f.code || f.asset_code || ''),
                scanned_at: scannedAt,
                source: online ? 'live' : 'offline',
            };
            if (kind === KINDS.ANOMALIE) {
                input.type = f.type;
                input.description = f.description || null;
                input.asset_uuid = f.asset_uuid || null;
                input.code = f.code || '';
            }

            enqueue(input).then(function (res) {
                if (btn) { btn.disabled = false; }
                if (!res || !res.ok) {
                    var msg = res && res.error ? res.error : 'Enfilement impossible : données invalides.';
                    showRecapMessage(msg, true);
                    return;
                }
                // Flush déjà lancé par enqueue() ; on attend son bilan.
                setTimeout(function () { flush().then(showRecap); }, 300);
            }).catch(function () {
                if (btn) { btn.disabled = false; }
                showRecapMessage('Erreur locale : la saisie n\'a pas pu être enregistrée.', true);
            });
        });
    }

    function showRecapMessage(msg, isError) {
        var el = recapEl();
        if (!el) { return; }
        el.textContent = msg;
        el.style.display = '';
        el.style.background = isError ? '#fef2f2' : '#ecfdf5';
        el.style.color = isError ? '#991b1b' : '#065f46';
        setTimeout(function () { el.style.display = 'none'; }, 8000);
    }

    // ---------------- Démarrage ----------------

    function boot() {
        refreshBadge();

        document.querySelectorAll('form[action="/scan/releve"]').forEach(function (f) {
            bindForm(f, KINDS.RELEVE);
        });
        document.querySelectorAll('form[action="/scan/anomalie"]').forEach(function (f) {
            bindForm(f, KINDS.ANOMALIE);
        });

        window.addEventListener('online', function () { flush().then(showRecap); });
        setInterval(function () { flush().then(showRecap); }, 60000);

        // Retour sur /scan : flush + badge à jour.
        if (location.pathname.indexOf('/scan') === 0) {
            flush().then(showRecap);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    // API minimale exposée pour les tests manuels en console.
    window.TogoOutbox = {
        enqueue: enqueue,
        flush: flush,
        refreshBadge: refreshBadge,
    };
})();
