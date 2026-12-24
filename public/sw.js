const CACHE_NAME = 'duitku-static-v1';

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/favicon.ico',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-512-maskable.png',
    '/icons/apple-touch-icon.png',
];

const BYPASS_PREFIXES = ['/livewire', '/logout', '/auth', '/ai-coach'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

function isBypassed(request, url) {
    if (request.method !== 'GET') {
        return true;
    }

    if (url.origin !== self.location.origin) {
        return true;
    }

    if (request.headers.has('X-Livewire')) {
        return true;
    }

    return BYPASS_PREFIXES.some((prefix) => url.pathname === prefix || url.pathname.startsWith(prefix + '/'));
}

function isStaticAsset(url) {
    return url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/icons/');
}

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(request);
    if (response.ok && response.type === 'basic') {
        const cache = await caches.open(CACHE_NAME);
        await cache.put(request, response.clone());
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    if (isBypassed(event.request, url)) {
        return;
    }

    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(async () => {
                const offline = await caches.match('/offline.html');
                return offline || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain' } });
            }),
        );
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(cacheFirst(event.request));
    }
});
