/*
 * Service worker of DotA Smart Guide (HLD 4.9): the app is online only, and
 * only static files are cached. Pages and data are never stored, because they
 * can hold account data.
 *
 * Change VERSION to drop every cache on the next visit.
 */
const VERSION = 'v1';
const SHELL = `shell-${VERSION}`;
const BUILD = `build-${VERSION}`;
const IMAGES = `images-${VERSION}`;

const OFFLINE_PAGE = '/offline.html';
const BUILD_LIMIT = 200;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(SHELL)
            .then((cache) => cache.addAll([OFFLINE_PAGE, '/pwa/icon-192.png']))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => ![SHELL, BUILD, IMAGES].includes(key))
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_PAGE)),
        );
    } else if (url.pathname.startsWith('/build/assets/')) {
        // Build files have a content hash in their name, so they never change.
        event.respondWith(cacheFirst(event, BUILD));
    } else if (
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/pwa/')
    ) {
        // Icons can be replaced by a new data import.
        event.respondWith(staleWhileRevalidate(event, IMAGES));
    }
    // Everything else (Inertia visits, the API) goes to the network untouched.
});

async function fetchAndStore(event, cache) {
    const response = await fetch(event.request);

    if (response.ok) {
        event.waitUntil(cache.put(event.request, response.clone()));
    }

    return response;
}

async function cacheFirst(event, name) {
    const cache = await caches.open(name);
    const cached = await cache.match(event.request);

    if (cached) {
        return cached;
    }

    const response = await fetchAndStore(event, cache);
    event.waitUntil(trim(cache, BUILD_LIMIT));

    return response;
}

async function staleWhileRevalidate(event, name) {
    const cache = await caches.open(name);
    const cached = await cache.match(event.request);
    const fresh = fetchAndStore(event, cache);

    if (!cached) {
        return fresh;
    }

    event.waitUntil(fresh.catch(() => undefined));

    return cached;
}

/* Old deployments leave their hashed files behind. */
async function trim(cache, limit) {
    const keys = await cache.keys();

    await Promise.all(
        keys
            .slice(0, Math.max(0, keys.length - limit))
            .map((key) => cache.delete(key)),
    );
}
