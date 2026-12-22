/*
 * PrimeBzr service worker: one app for the website, dashboard and partner panel.
 * - Pages (HTML) always come from the network, so private data is never stored on the phone.
 *   If the network is down, a friendly offline page is shown.
 * - Static files (CSS, JS, fonts, images) are served from the cache and refreshed in the background.
 * - POST requests, API/function endpoints, exports and other sites are never touched.
 */
var VERSION = 'pb-v2';
var STATIC = VERSION + '-static';
var BASE = self.registration.scope; // e.g. https://primebzr.com/
var OFFLINE = BASE + 'offline.html';

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(STATIC).then(function (c) {
        return c.addAll([OFFLINE, BASE + 'assets/icons/icon-192.png']);
    }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k.indexOf(VERSION) !== 0; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

function isStatic(url) {
    return /\.(css|js|woff2?|ttf|eot|png|jpe?g|gif|webp|svg|ico)$/i.test(url.pathname)
        && url.pathname.indexOf('/function/') === -1;
}

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (url.origin !== self.location.origin) { return; }
    if (url.searchParams.has('export')) { return; }

    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(function () { return caches.match(OFFLINE); }));
        return;
    }
    if (isStatic(url)) {
        event.respondWith(caches.open(STATIC).then(function (cache) {
            return cache.match(req).then(function (hit) {
                var net = fetch(req).then(function (res) {
                    if (res && res.status === 200 && res.type === 'basic') { cache.put(req, res.clone()); }
                    return res;
                }).catch(function () { return hit; });
                return hit || net;
            });
        }));
    }
});
