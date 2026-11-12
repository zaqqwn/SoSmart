/* --- PHONE NOTIFICATION SETUP (plain browser APIs, no automatic permission prompt) --- */
(() => {
    const panel = document.querySelector('[data-push-settings]');
    if (!panel) return;

    const status = panel.querySelector('[data-push-status]');
    const enable = panel.querySelector('[data-push-enable]');
    const disable = panel.querySelector('[data-push-disable]');
    const test = panel.querySelector('[data-push-test]');
    let registration;
    let subscription;
    let saved = false;

    function controls(busy = false) {
        enable.disabled = busy || !registration || saved;
        disable.disabled = busy || !registration || !subscription;
        test.disabled = busy || !saved || Notification.permission !== 'granted';
    }

    function keyBytes(value) {
        const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
        return Uint8Array.from(atob(base64 + '='.repeat((4 - base64.length % 4) % 4)), c => c.charCodeAt(0));
    }

    async function request(url, body) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(url, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': panel.querySelector('[data-push-csrf]').value
                },
                body: JSON.stringify(body), signal: controller.signal
            });
            if (response.redirected || response.status === 401 || response.status === 419) {
                throw new Error('Your session ended. Sign in again and reopen your Profile.');
            }
            if (response.status === 409) {
                throw new Error('This subscription belongs to another account or changed. Press Disable on this device, then Enable again.');
            }
            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                const firstError = Object.values(data.errors || {}).flat()[0];
                throw new Error(firstError || 'Could not save notification settings. Reload and try again.');
            }
            return await response.json();
        } finally {
            clearTimeout(timeout);
        }
    }

    function failure(error) {
        status.textContent = error.name === 'AbortError'
            ? 'The connection timed out. Check your connection and try again.'
            : error.message || 'Notification setup failed. Please try again.';
    }

    async function initialize() {
        if (!window.isSecureContext) {
            status.textContent = 'Open the HTTPS address to set up phone notifications.';
            return;
        }
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            status.textContent = 'Use normal Chrome on Android to set up phone notifications.';
            return;
        }
        if (!panel.dataset.publicKey) {
            status.textContent = 'Phone notification setup is not configured on the server yet.';
            return;
        }
        try {
            await navigator.serviceWorker.register('/service-worker.js', { scope: '/', updateViaCache: 'none' });
            let timeout;
            try {
                registration = await Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((_, reject) => {
                        timeout = setTimeout(() => reject(new Error('The notification worker did not start. Reload this page.')), 15000);
                    })
                ]);
            } finally {
                clearTimeout(timeout);
            }
            subscription = await registration.pushManager.getSubscription();
            if (subscription) {
                const result = await request(panel.dataset.statusUrl, { endpoint: subscription.endpoint });
                saved = result.enabled;
            }
            status.textContent = Notification.permission === 'denied'
                ? 'Notifications are blocked. Allow them in Chrome site settings, then reload this page.'
                : saved
                    ? 'This device is registered. You can test notification display below.'
                    : 'Phone notifications are not enabled for this account on this browser.';
        } catch (error) {
            failure(error);
        } finally {
            controls();
        }
    }

    enable.addEventListener('click', async () => {
        controls(true);
        try {
            // Called directly from a user click, as required by permission policies.
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                status.textContent = 'Permission was not granted. New urgent requests still appear under Available work.';
                return;
            }
            subscription = await registration.pushManager.getSubscription();
            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true, applicationServerKey: keyBytes(panel.dataset.publicKey)
                });
            }
            await request(panel.dataset.subscribeUrl, subscription.toJSON());
            saved = true;
            status.textContent = 'This device is registered. Tap Show a test notification to check phone display.';
        } catch (error) {
            failure(error);
        } finally {
            controls();
        }
    });

    disable.addEventListener('click', async () => {
        controls(true);
        try {
            if (subscription) {
                // Stop server delivery before attempting browser cleanup.
                await request(panel.dataset.unsubscribeUrl, { endpoint: subscription.endpoint });
                saved = false;
                await subscription.unsubscribe();
                subscription = await registration.pushManager.getSubscription();
            }
            status.textContent = 'Phone notifications are disabled for this account on this device.';
        } catch (error) {
            failure(error);
        } finally {
            controls();
        }
    });

    test.addEventListener('click', async () => {
        controls(true);
        try {
            await registration.showNotification('SoSmart setup test', {
                body: 'Notification display works. This is a local device test, not an urgent request.',
                icon: '/images/sosmart-logo.png', tag: 'sosmart-setup-test', data: { url: '/urgent-requests/available' }
            });
            status.textContent = 'Test notification requested. Check your notification shade; phone settings control pop-up banners.';
        } catch (error) {
            failure(error);
        } finally {
            controls();
        }
    });

    initialize();
})();
