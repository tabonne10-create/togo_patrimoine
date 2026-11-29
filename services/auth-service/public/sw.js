/*
 * TogoPatrim — Service Worker (P1 : consultation hors ligne).
 *
 * Enregistrement : /sw.js une seule fois (jamais d'URL versionnée).
 * La session est transmise par postMessage({type:'SET_SESSION', sessionId})
 * après controllerchange ; le nom de cache en découle.
 *
 * Stratégies :
 * - Navigation HTML : network-first, repli cache, repli offline.html.
 *   Mise en cache uniquement via shouldCacheHtml() (sw-core.js) :
 *   response.redirected === false, même pathname final, text/html,
 *   GET, whitelist ALLOWED_PAGES. Jamais de cache-first sur l'HTML
 *   authentifié, jamais de page /login en cache.
 * - Assets statiques : cache-first (STATIC_CACHE, public, non sensible).
 * - POST/PUT/DELETE : jamais interceptés.
 *
 * Messages :
 * - SET_SESSION {sessionId} : nomme le cache de session.
 * - LOGOUT : supprime tous les caches togopatrim-* (déconnexion).
 *
 * Pas de skipWaiting : une mise à jour du SW attend la fermeture
 * des onglets (documenté dans sw-core.js).
 */
'use strict';

importScripts('/sw-core.js');

var sessionCacheName = cacheNameForSession('anon');

self.addEventListener('install', function (event) {
    // Pré-cache les ressources indispensables au mode hors ligne.
    event.waitUntil(
        caches.open(STATIC_CACHE).then(function (cache) {
            return cache.addAll([
                OFFLINE_URL,
                '/manifest.webmanifest',
                '/assets/icons/icon-192.png',
                '/assets/icons/icon-512.png'
            ]);
        })
    );
    // Pas de skipWaiting : le nouveau SW attend la fermeture des onglets.
});

self.addEventListener('activate', function (event) {
    event.waitUntil((async function () {
        // Purge les caches d'autres sessions (ou sessions expirées).
        var names = await caches.keys();
        await Promise.all(names.map(function (name) {
            if (name.indexOf(CACHE_PREFIX) === 0 &&
                name !== sessionCacheName &&
                name !== STATIC_CACHE) {
                return caches.delete(name);
            }
            return Promise.resolve();
        }));
        await self.clients.claim();
    })());
});

self.addEventListener('message', function (event) {
    var data = event.data || {};
    if (data.type === 'SET_SESSION' && data.sessionId) {
        sessionCacheName = cacheNameForSession(String(data.sessionId));
        return;
    }
    if (data.type === 'LOGOUT') {
        event.waitUntil((async function () {
            var names = await caches.keys();
            await Promise.all(names.map(function (name) {
                return name.indexOf(CACHE_PREFIX) === 0 ? caches.delete(name) : Promise.resolve();
            }));
        })());
    }
});

// ---------- Stratégies ----------

async function cacheFirst(request) {
    var cache = await caches.open(STATIC_CACHE);
    var cached = await cache.match(request);
    if (cached) { return cached; }
    var response = await fetch(request);
    if (response && response.ok) {
        cache.put(request, response.clone());
    }
    return response;
}

async function networkFirstPage(request) {
    var cache = await caches.open(sessionCacheName);
    try {
        var response = await fetch(request);
        // Garde-fous anti-empoisonnement : redirection, mauvais pathname,
        // mauvais Content-Type, page hors whitelist → jamais en cache.
        if (shouldCacheHtml(request, response)) {
            cache.put(request, response.clone());
        }
        return response;
    } catch (err) {
        var cached = await cache.match(request);
        if (cached) { return cached; }
        var offline = await caches.match(OFFLINE_URL);
        return offline || new Response('Mode hors ligne — connexion requise.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' }
        });
    }
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (!isCacheableRequest(request, self.location.origin)) { return; }

    var url = new URL(request.url);

    // Pages (navigation) : network-first + repli cache.
    if (request.mode === 'navigate') {
        event.respondWith(networkFirstPage(request));
        return;
    }

    // Assets statiques : cache-first.
    if (isStaticAsset(url.pathname)) {
        event.respondWith(cacheFirst(request));
    }
    // Autres GET (données, POST…) : non interceptés.
});
