"use strict";

const CACHE_NAME = "offline-cache-v15";
const OFFLINE_URL = '/offline.html';

const filesToCache = [
    OFFLINE_URL,
    '/images/icons/icon-192.png'
];

self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(filesToCache))
    );
});

// Pantalla y archivos del mecánico (los llena resources/js/field.js).
const FIELD_CACHE = "field-v1";

self.addEventListener("fetch", (event) => {
    const url = new URL(event.request.url);

    // El servidor de desarrollo y otros orígenes no pasan por el service worker.
    if (url.origin !== self.location.origin) {
        return;
    }

    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request)
                .catch(async () => {
                    const cache = await caches.open(FIELD_CACHE);
                    const field = url.pathname.endsWith('/field') || url.pathname === '/'
                        ? (await cache.keys()).find((request) => new URL(request.url).pathname.endsWith('/field'))
                        : null;

                    return (field && await cache.match(field)) || caches.match(OFFLINE_URL);
                })
        );
    } else {
        event.respondWith(
            caches.match(event.request)
                .then((response) => {
                    return response || fetch(event.request);
                })
        );
    }
});

self.addEventListener('push', (event) => {
    const data = event.data?.json() ?? {};

    event.waitUntil(self.registration.showNotification(data.title ?? 'FleetCar', {
        body: data.body,
        icon: '/images/icons/icon-192.png',
        data: { url: data.url ?? '/' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(event.notification.data.url));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME && cacheName !== FIELD_CACHE) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
});
