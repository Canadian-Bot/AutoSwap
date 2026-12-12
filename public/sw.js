/*
 * AutoSwap service worker.
 *
 * - Pages are always fetched from the network (never cached), so nobody sees stale prices or another
 *   person's account on a shared phone. If the network is down, an offline page is shown instead.
 * - Hashed build assets (/build/…) and icons are cached for good; car photos and fonts use
 *   stale-while-revalidate with a size limit, so repeat visits are fast on slow connections.
 * - Admin, Livewire, payments, messages, phone numbers and any non-GET request are never touched.
 */
const VERSION = 'autoswap-v1';
const STATIC_CACHE = `${VERSION}-static`;
const IMAGE_CACHE = `${VERSION}-images`;
const OFFLINE_URL = '/offline';
const MAX_IMAGES = 80;

const NEVER = [/^\/admin/, /^\/livewire/, /^\/payment/, /^\/ads\//, /\/phone$/, /\/messages/, /^\/api\//, /^\/login/, /^\/logout/, /^\/register/, /^\/sell/, /^\/settings/];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png', '/manifest.webmanifest']))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - max)).map((k) => cache.delete(k)));
}

async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    const network = fetch(request)
        .then((response) => {
            if (response.ok || response.type === 'opaque') {
                cache.put(request, response.clone()).then(() => cacheName === IMAGE_CACHE && trim(IMAGE_CACHE, MAX_IMAGES));
            }
            return response;
        })
        .catch(() => cached);
    return cached || network;
}

async function cacheFirst(request) {
    const cache = await caches.open(STATIC_CACHE);
    const cached = await cache.match(request);
    if (cached) return cached;
    const response = await fetch(request);
    if (response.ok) cache.put(request, response.clone());
    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    const sameOrigin = url.origin === self.location.origin;

    if (sameOrigin && NEVER.some((re) => re.test(url.pathname))) return;

    // Pages: network only, offline page as the fallback.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    if (sameOrigin && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/'))) {
        event.respondWith(cacheFirst(request));
        return;
    }

    if ((sameOrigin && url.pathname.startsWith('/storage/')) || url.hostname === 'fonts.bunny.net') {
        event.respondWith(staleWhileRevalidate(request, url.hostname === 'fonts.bunny.net' ? STATIC_CACHE : IMAGE_CACHE));
    }
});
