/*
 | SoSmart - urgent-request-live.js
 | The Urgent Request's live moments. Three independent parts:
 |
 | 1. WATCH (buyer's request page, while active): every 5 seconds the page
 |    quietly fetches itself again. The server renders the status into
 |    data-live-status, so when a seller accepts, the fetched copy no longer
 |    says "active" and the page reloads to show the order. No new route or
 |    API: it is the same page, with the same login and ownership checks.
 |    (The countdown script already reloads the page when time runs out.)
 |
 | 2. STAMP (buyer's request page, accepted): "Accepted" lands like a rubber
 |    stamp, once per request. sessionStorage remembers it has been shown,
 |    so opening the page again does not replay it.
 |
 | 3. ACCEPT (seller's Available work): a short buzz on an Android phone when
 |    the seller confirms Accept. Browsers only allow vibration straight after
 |    a tap, which is why the buyer's side cannot buzz.
 |
 | Motion is skipped for prefers-reduced-motion; the page still updates.
 */

// --- 1. WATCH ---
(function () {
    var block = document.querySelector('[data-live-status="active"]');

    if (!block || !window.fetch) {
        return;
    }

    var checking = false;

    function check() {
        // A hidden tab waits; it checks again as soon as it is shown.
        if (checking || document.hidden) {
            return;
        }
        checking = true;

        fetch(window.location.href, { cache: 'no-store', credentials: 'same-origin' })
            .then(function (response) {
                return response.ok ? response.text() : '';
            })
            .then(function (html) {
                checking = false;

                // Still active (or the check failed): keep waiting.
                if (html === '' || html.indexOf('data-live-status="active"') !== -1) {
                    return;
                }
                window.location.reload();
            })
            .catch(function () {
                checking = false; // offline for a moment; try again later
            });
    }

    window.setInterval(check, 5000);
    document.addEventListener('visibilitychange', check);
})();

// --- 2. STAMP ---
(function () {
    var stamp = document.querySelector('[data-stamp]');

    if (!stamp || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    var key = 'urgent-stamp-' + stamp.getAttribute('data-stamp');

    try {
        if (window.sessionStorage.getItem(key)) {
            return;
        }
        window.sessionStorage.setItem(key, '1');
    } catch (error) {
        return; // storage blocked: the stamp is shown still, without landing
    }

    stamp.classList.add('is-landing');
    stamp.closest('.live-block').classList.add('is-stamped');
})();

// --- 3. ACCEPT ---
(function () {
    document.querySelectorAll('[data-accept-request]').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (navigator.vibrate) {
                navigator.vibrate(40);
            }
        });
    });
})();
