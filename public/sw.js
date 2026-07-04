const CACHE_NAME = 'school-erp-v1';
const PRECACHE = ['/favicon.svg', '/favicon.ico'];

self.addEventListener('install', e => {
    e.waitUntil(caches.open(CACHE_NAME).then(c => c.addAll(PRECACHE)));
    self.skipWaiting();
});

self.addEventListener('activate', e => {
    e.waitUntil(
        caches.keys().then(names => Promise.all(
            names.filter(n => n !== CACHE_NAME).map(n => caches.delete(n))
        ))
    );
    self.clients.claim();
});

// ── Push Notifications ──
self.addEventListener('push', e => {
    let data = { title: 'School ERP', body: 'You have a new notification', icon: '/favicon.svg', badge: '/favicon.svg' };
    try { data = Object.assign(data, e.data.json()); } catch (err) {}
    e.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body || data.message,
            icon: data.icon || '/favicon.svg',
            badge: data.badge || '/favicon.svg',
            data: { url: data.url || data.action_url || '/admin' },
            tag: data.tag || 'school-erp-' + Date.now(),
        })
    );
});

self.addEventListener('notificationclick', e => {
    e.notification.close();
    const url = e.notification.data?.url || '/admin';
    e.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(cls => {
            for (const c of cls) { if (c.url.includes(url) && 'focus' in c) return c.focus(); }
            return clients.openWindow(url);
        })
    );
});

self.addEventListener('fetch', e => {
    if (e.request.method !== 'GET') return;
    if (e.request.url.includes('/api/') || e.request.url.includes('/livewire/')) return;

    e.respondWith(
        fetch(e.request)
            .then(response => {
                if (response.ok && e.request.url.match(/\.(css|js|woff2?|svg|png|jpg|ico)$/)) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(c => c.put(e.request, clone));
                }
                return response;
            })
            .catch(() => caches.match(e.request))
    );
});
