/**
 * NoteLoom Voice service worker: makes the app installable, keeps the hashed build files
 * for a fast start and shows an offline page when a page cannot load.
 * Pages and Inertia data are never cached: they hold a user's private notes.
 */
const VERSION = 'v6';
const OFFLINE_CACHE = `noteloom-offline-${VERSION}`;
const ASSET_CACHE = `noteloom-assets-${VERSION}`;
const OFFLINE_URL = '/offline.html';
const MAX_ASSETS = 120;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(OFFLINE_CACHE)
            .then((cache) => cache.addAll([OFFLINE_URL, '/icons/logo.svg']))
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
                        .filter(
                            (key) =>
                                key.startsWith('noteloom-') &&
                                ![OFFLINE_CACHE, ASSET_CACHE].includes(key),
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL)),
        );

        return;
    }

    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(fromCacheOrNetwork(request));
    }
});

/** Build files carry a content hash in their name, so a cached copy is never stale. */
async function fromCacheOrNetwork(request) {
    const cache = await caches.open(ASSET_CACHE);
    const cached = await cache.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        await cache.put(request, response.clone());
        await trimAssetCache(cache);
    }

    return response;
}

/** Old builds pile up with every release; keep only the newest files. */
async function trimAssetCache(cache) {
    const keys = await cache.keys();

    await Promise.all(
        keys
            .slice(0, Math.max(0, keys.length - MAX_ASSETS))
            .map((key) => cache.delete(key)),
    );
}
