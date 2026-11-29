/*
 * TogoPatrim — logique de cache pure (testable hors service worker).
 * Chargé par sw.js via importScripts ; réutilisé par les tests node.
 *
 * Règles :
 * - Pages authentifiées : JAMAIS de cache-first. Network-first avec
 *   repli cache, uniquement après validation stricte de la réponse.
 * - Une réponse n'est mise en cache que si :
 *     response.redirected === false        (pas de 302 suivi, ex. /login)
 *     pathname(final) === pathname(demandé) (la session n'a pas expiré)
 *     Content-Type contient text/html
 *     méthode GET, même origine
 *     pathname dans ALLOWED_PAGES (whitelist : /login, /exports,
 *     /documents/…/telecharger et /admin exclus)
 * - Les caches sont nommés par session : togopatrim-{sessionId}.
 *   À la déconnexion (LOGOUT) ou à l'activation, les caches d'une
 *   autre session sont supprimés.
 *
 * Limites documentées :
 * - Une page servie depuis le cache contient un token CSRF potentiellement
 *   périmé : soumettre un formulaire hors ligne peut renvoyer 419.
 * - HTTPS obligatoire en production (les SW exigent un contexte sécurisé,
 *   localhost excepté).
 * - Pas de skipWaiting : une mise à jour du SW attend la fermeture
 *   de tous les onglets du site.
 */
'use strict';

var CACHE_PREFIX = 'togopatrim-';
var STATIC_CACHE = 'togopatrim-static-v1';
var OFFLINE_URL = '/offline.html';

// Pages consultables hors ligne (lecture seule, authentifiées).
var ALLOWED_PAGES = [
    /^\/$/,
    /^\/dashboard$/,
    /^\/scan/,
    /^\/patrimoine/,
    /^\/inventaires/,
    /^\/mouvements/,
    /^\/notifications$/,
    /^\/rapports$/,
    /^\/carte/,
    /^\/domaines/
];

// Exclus volontairement : /login, /logout, /exports/…,
// /documents/…/telecharger, /admin/… (données sensibles).

var STATIC_ASSETS = [
    '/favicon.ico',
    '/manifest.webmanifest',
    '/offline.html',
    '/sw.js',
    '/sw-core.js'
];

function cacheNameForSession(sessionId) {
    return CACHE_PREFIX + (sessionId || 'anon');
}

function isAllowedPage(pathname) {
    return ALLOWED_PAGES.some(function (re) { return re.test(pathname); });
}

function isStaticAsset(pathname) {
    return STATIC_ASSETS.indexOf(pathname) !== -1 ||
        pathname.indexOf('/assets/icons/') === 0 ||
        pathname.indexOf('/assets/') === 0;
}

// Une réponse HTML n'est mise en cache que si elle est bien celle
// demandée : pas de redirection suivie, même pathname final,
// Content-Type text/html, GET only.
function shouldCacheHtml(request, response) {
    if (!request || !response) { return false; }
    if (request.method !== 'GET') { return false; }
    if (!response.ok) { return false; }
    if (response.redirected) { return false; }

    var contentType = '';
    try {
        contentType = response.headers.get('content-type') || '';
    } catch (e) { return false; }
    if (contentType.indexOf('text/html') === -1) { return false; }

    var reqPath, resPath;
    try {
        reqPath = new URL(request.url).pathname;
        resPath = new URL(response.url).pathname;
    } catch (e) { return false; }
    if (resPath !== reqPath) { return false; }

    return isAllowedPage(reqPath);
}

// Les requêtes éligibles à une stratégie de cache : GET même origine.
function isCacheableRequest(request, origin) {
    if (!request || request.method !== 'GET') { return false; }
    try {
        return new URL(request.url).origin === origin;
    } catch (e) { return false; }
}
