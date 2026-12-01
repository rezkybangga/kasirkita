const CACHE_NAME = 'kasirkita-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});

self.addEventListener('fetch', (event) => {
    // Basic network-first strategy for a dynamic POS system
    event.respondWith(
        fetch(event.request).catch(() => {
            return new Response('Anda sedang offline. Silakan periksa koneksi internet Anda.', {
                status: 503,
                statusText: 'Service Unavailable'
            });
        })
    );
});
