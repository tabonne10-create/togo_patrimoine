// Tests unitaires de la logique de cache PWA (sw-core.js).
// Exécution : node --test tests/js/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import vm from 'node:vm';

const here = dirname(fileURLToPath(import.meta.url));
const corePath = join(here, '../../public/sw-core.js');
const sandbox = { URL };
vm.runInNewContext(readFileSync(corePath, 'utf8'), sandbox);

const {
    cacheNameForSession,
    isAllowedPage,
    isStaticAsset,
    shouldCacheHtml,
    isCacheableRequest,
} = sandbox;

const ORIGIN = 'https://togopatrim.example';

function fakeRequest(url, method = 'GET') {
    return { method, url };
}

function fakeResponse(url, { ok = true, redirected = false, contentType = 'text/html; charset=utf-8' } = {}) {
    return {
        ok,
        redirected,
        url,
        headers: { get: (name) => (name.toLowerCase() === 'content-type' ? contentType : null) },
    };
}

test('cacheNameForSession inclut l’id de session', () => {
    assert.equal(cacheNameForSession('abc123'), 'togopatrim-abc123');
    assert.equal(cacheNameForSession(null), 'togopatrim-anon');
});

test('isAllowedPage : pages métier oui, sensibles non', () => {
    for (const p of ['/dashboard', '/scan', '/patrimoine', '/patrimoine/abc', '/inventaires', '/inventaires/c1', '/mouvements', '/notifications', '/rapports', '/carte', '/domaines']) {
        assert.equal(isAllowedPage(p), true, p);
    }
    for (const p of ['/login', '/logout', '/exports/biens', '/admin', '/admin/audit', '/documents/x/telecharger']) {
        assert.equal(isAllowedPage(p), false, p);
    }
});

test('isStaticAsset : assets publics seulement', () => {
    assert.equal(isStaticAsset('/icons/icon-192.png'), true);
    assert.equal(isStaticAsset('/assets/symbols/armoiries-togo.svg'), true);
    assert.equal(isStaticAsset('/offline.html'), true);
    assert.equal(isStaticAsset('/dashboard'), false);
    assert.equal(isStaticAsset('/patrimoine'), false);
});

test('shouldCacheHtml : réponse nominale mise en cache', () => {
    const req = fakeRequest(ORIGIN + '/dashboard');
    const res = fakeResponse(ORIGIN + '/dashboard');
    assert.equal(shouldCacheHtml(req, res), true);
});

test('shouldCacheHtml : réponse REDIRIGÉE jamais en cache', () => {
    // Session expirée : GET /dashboard → 302 → /login (fetch suit, 200 HTML)
    const req = fakeRequest(ORIGIN + '/dashboard');
    const res = fakeResponse(ORIGIN + '/login', { redirected: true });
    assert.equal(shouldCacheHtml(req, res), false);
});

test('shouldCacheHtml : pathname final différent jamais en cache', () => {
    const req = fakeRequest(ORIGIN + '/dashboard');
    const res = fakeResponse(ORIGIN + '/login', { redirected: false });
    assert.equal(shouldCacheHtml(req, res), false);
});

test('shouldCacheHtml : /login jamais en cache même sans redirection', () => {
    const req = fakeRequest(ORIGIN + '/login');
    const res = fakeResponse(ORIGIN + '/login');
    assert.equal(shouldCacheHtml(req, res), false);
});

test('shouldCacheHtml : content-type non HTML rejeté', () => {
    const req = fakeRequest(ORIGIN + '/scan');
    const res = fakeResponse(ORIGIN + '/scan', { contentType: 'application/pdf' });
    assert.equal(shouldCacheHtml(req, res), false);
});

test('shouldCacheHtml : POST, erreur et page sensible rejetés', () => {
    assert.equal(shouldCacheHtml(fakeRequest(ORIGIN + '/dashboard', 'POST'), fakeResponse(ORIGIN + '/dashboard')), false);
    assert.equal(shouldCacheHtml(fakeRequest(ORIGIN + '/dashboard'), fakeResponse(ORIGIN + '/dashboard', { ok: false })), false);
    assert.equal(shouldCacheHtml(fakeRequest(ORIGIN + '/admin/audit'), fakeResponse(ORIGIN + '/admin/audit')), false);
    assert.equal(shouldCacheHtml(fakeRequest(ORIGIN + '/exports/biens'), fakeResponse(ORIGIN + '/exports/biens')), false);
});

test('isCacheableRequest : GET même origine uniquement', () => {
    assert.equal(isCacheableRequest(fakeRequest(ORIGIN + '/x'), ORIGIN), true);
    assert.equal(isCacheableRequest(fakeRequest('https://autre.example/x'), ORIGIN), false);
    assert.equal(isCacheableRequest(fakeRequest(ORIGIN + '/x', 'POST'), ORIGIN), false);
});
