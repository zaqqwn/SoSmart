/* Phone alerts only. No fetch handler or page caching: private pages stay online. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

self.addEventListener('push', event => {
    // Keep lock-screen wording generic; account-specific details require login.
    event.waitUntil(self.registration.showNotification('SMEBS update', {
        body: 'A new emergency request may match your listings. Open Available work to respond.',
        icon: '/images/smeb-logo.png',
        tag: 'smebs-update',
        data: { url: '/broadcasts/available' }
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    // Fixed same-origin destination; never follow a URL from a push payload.
    event.waitUntil(self.clients.openWindow(new URL('/broadcasts/available', self.location.origin).href));
});
