const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const root = path.resolve(__dirname, '../..');
const script = fs.readFileSync(path.join(root, 'public/js/push-settings.js'), 'utf8');
const tick = () => new Promise(resolve => setImmediate(resolve));

async function setup({ secure = true, permission = 'granted', rejectSave = false } = {}) {
    const elements = {};
    for (const name of ['status', 'enable', 'disable', 'test', 'csrf']) {
        elements[name] = { disabled: true, textContent: '', value: 'csrf',
            addEventListener(event, handler) { this[event] = handler; } };
    }
    const panel = {
        dataset: { publicKey: 'BA', statusUrl: '/status', subscribeUrl: '/subscribe', unsubscribeUrl: '/unsubscribe' },
        querySelector(selector) { return elements[selector.match(/data-push-(\w+)/)[1]]; }
    };
    let subscription = null;
    const calls = [];
    const registration = {
        pushManager: {
            async getSubscription() { return subscription; },
            async subscribe() {
                subscription = { endpoint: 'https://fcm.googleapis.com/fcm/send/test',
                    toJSON() { return { endpoint: this.endpoint, keys: {} }; },
                    async unsubscribe() { calls.push('browser-unsubscribe'); subscription = null; return true; } };
                return subscription;
            }
        },
        async showNotification(title) { calls.push(title); }
    };
    const Notification = { permission,
        async requestPermission() { calls.push('permission'); return permission; } };
    const navigator = { serviceWorker: {
        async register() { return registration; }, ready: Promise.resolve(registration)
    } };
    vm.runInNewContext(script, {
        document: { querySelector: () => panel },
        window: { isSecureContext: secure, Notification, PushManager: {} },
        navigator, Notification, Uint8Array, atob, AbortController, setTimeout, clearTimeout,
        async fetch(url) {
            calls.push(url);
            return { ok: !(rejectSave && url === '/subscribe'), status: rejectSave && url === '/subscribe' ? 500 : 200,
                async json() { return { enabled: url === '/subscribe' }; } };
        }
    });
    await tick();
    return { elements, calls };
}

test('HTTP explains the HTTPS requirement without prompting', async () => {
    const { elements, calls } = await setup({ secure: false });
    assert.match(elements.status.textContent, /HTTPS/);
    assert.equal(elements.enable.disabled, true);
    assert.deepEqual(calls, []);
});

test('permission is requested only after a click and denial never subscribes', async () => {
    const { elements, calls } = await setup({ permission: 'denied' });
    assert.deepEqual(calls, []);
    await elements.enable.click();
    assert.deepEqual(calls, ['permission']);
    assert.match(elements.status.textContent, /not granted/);
});

test('successful setup enables local test; disabling stops server delivery first', async () => {
    const { elements, calls } = await setup();
    await elements.enable.click();
    assert.equal(elements.test.disabled, false);
    await elements.test.click();
    assert.ok(calls.includes('SoSmart setup test'));
    await elements.disable.click();
    assert.ok(calls.indexOf('/unsubscribe') < calls.indexOf('browser-unsubscribe'));
    assert.equal(elements.test.disabled, true);
    assert.equal(elements.enable.disabled, false);
});

test('failed persistence never claims the device is registered', async () => {
    const { elements } = await setup({ rejectSave: true });
    await elements.enable.click();
    assert.match(elements.status.textContent, /Could not save/);
    assert.equal(elements.test.disabled, true);
    assert.equal(elements.enable.disabled, false);
});

test('worker displays generic text and ignores external notification destinations', async () => {
    const events = {};
    const calls = [];
    vm.runInNewContext(fs.readFileSync(path.join(root, 'public/service-worker.js'), 'utf8'), {
        URL,
        self: {
            location: { origin: 'https://sosmart.example' },
            addEventListener(name, callback) { events[name] = callback; },
            registration: { async showNotification(title, options) { calls.push({ title, options }); } },
            clients: { async openWindow(url) { calls.push(url); } }
        }
    });
    let pending;
    events.push({ data: { json: () => ({ body: 'private text', url: 'https://evil.example' }) },
        waitUntil(promise) { pending = promise; } });
    await pending;
    assert.equal(calls[0].title, 'SoSmart update');
    assert.equal(calls[0].options.body.includes('private text'), false);
    events.notificationclick({ notification: { data: { url: 'https://evil.example' }, close() {} },
        waitUntil(promise) { pending = promise; } });
    await pending;
    assert.equal(calls[1], 'https://sosmart.example/urgent-requests/available');
    assert.equal(events.fetch, undefined);
});
