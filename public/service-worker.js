/*
 * Phone notifications were removed on 15 December 2026.
 * Browsers that registered the old worker fetch this file on their next update
 * check; it unregisters itself so nothing is left behind on those devices.
 * Safe to delete once no device has the old worker installed.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => {
    event.waitUntil(self.registration.unregister());
});
