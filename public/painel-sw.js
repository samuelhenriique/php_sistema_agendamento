// Service worker do painel: deixa instalar como app e mostra as notificações de agendamento.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Sem cache offline de propósito: a agenda precisa estar sempre atualizada.
self.addEventListener('fetch', () => {});

self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data && event.data.text() }; }

    event.waitUntil(self.registration.showNotification(data.title || 'Painel FR Estética', {
        body: data.body || '',
        icon: '/images/icone-app-192.png',
        badge: '/images/icone-app-192.png',
        tag: data.tag || undefined,
        renotify: !!data.tag,
        vibrate: [120, 60, 120],
        data: { url: data.url || '/admin' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data.url, self.location.origin).href;

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
        const open = list.find((c) => c.url.startsWith(self.location.origin + '/admin'));
        if (open) return open.navigate(url).then((c) => (c || open).focus());
        return self.clients.openWindow(url);
    }));
});
