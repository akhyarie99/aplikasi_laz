const CACHE_NAME = 'laz-cilacap-pwa-v1';
const OFFLINE_URL = '/offline';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS)).catch(() => null)
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/admin/')) return;

    // Static assets: cache-first
    if (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/fonts/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/images/')
    ) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) return cached;
                return fetch(req).then((res) => {
                    if (res && res.status === 200) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
                    }
                    return res;
                });
            })
        );
        return;
    }

    // Navigation requests: network-first with offline fallback
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
    }
});

self.addEventListener('push', (event) => {
    let data = {
        campaign_uuid: null,
        title: 'LAZ Al Azhar Cilacap',
        body: 'Ada pembaruan kebaikan untuk Anda.',
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        url: '/',
    };

    try {
        if (event.data) {
            data = { ...data, ...event.data.json() };
        }
    } catch {
        if (event.data) {
            data.body = event.data.text();
        }
    }

    const tasks = [
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: data.icon || '/icons/icon-192.png',
            badge: data.badge || '/icons/icon-192.png',
            image: data.image || undefined,
            data: {
                url: data.url || '/',
                campaign_uuid: data.campaign_uuid || null,
            },
            vibrate: [150, 80, 150],
        }),
    ];

    if (data.campaign_uuid) {
        tasks.push(
            fetch(`/api/push/track/${encodeURIComponent(data.campaign_uuid)}/delivered`, {
                method: 'POST',
                keepalive: true,
            }).catch(() => null)
        );
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = event.notification.data?.url || '/';
    const campaignUuid = event.notification.data?.campaign_uuid;

    const tasks = [];
    if (campaignUuid) {
        tasks.push(
            fetch(`/api/push/track/${encodeURIComponent(campaignUuid)}/clicked`, {
                method: 'POST',
                keepalive: true,
            }).catch(() => null)
        );
    }

    tasks.push(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );

    event.waitUntil(Promise.all(tasks));
});
