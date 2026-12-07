/* SoSmart — live five-minute countdown for urgent requests.

   Two looks share one clock:
     .live-countdown  the big "3:42" in the middle of the request page's
                      dial; the ring around it empties in step
                      (data-total = full window).
     anything else    the small "3m 42s left" on list cards.
*/
document.addEventListener('DOMContentLoaded', function () {
    var countdowns = document.querySelectorAll('[data-expires-at]');

    function updateCountdown(element) {
        var deadline = new Date(element.getAttribute('data-expires-at')).getTime();
        var seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        var big = element.classList.contains('live-countdown');

        if (seconds === 0) {
            element.textContent = big ? '0:00' : 'Expired';

            var emptyRing = element.closest('.live-dial');
            if (emptyRing) {
                emptyRing.querySelector('.live-ring-fill').style.strokeDashoffset = 100;
                emptyRing.classList.add('is-expired');
            }
            element.classList.add('is-expired');

            // The deadline is the source of truth. Reload once so the server
            // also changes the status and response explanation instead of
            // leaving an "Active" page beside an expired timer.
            if (!element.hasAttribute('data-reload-scheduled')) {
                element.setAttribute('data-reload-scheduled', 'true');
                window.setTimeout(function () {
                    window.location.reload();
                }, 1000);
            }
            return;
        }

        var minutes = Math.floor(seconds / 60);
        var remainingSeconds = String(seconds % 60).padStart(2, '0');

        if (big) {
            element.textContent = minutes + ':' + remainingSeconds;

            // The ring is measured in percent (pathLength=100): offset 0 is
            // full, 100 is empty.
            var total = parseInt(element.getAttribute('data-total'), 10) || 300;
            var dial = element.closest('.live-dial');
            var ring = dial ? dial.querySelector('.live-ring-fill') : null;
            if (ring) {
                ring.style.strokeDashoffset = 100 - Math.min(100, (seconds / total) * 100);
            }

            // The last minute reads as urgent: the digits pulse.
            element.classList.toggle('is-final-minute', seconds <= 60);
            if (dial) {
                dial.classList.toggle('is-final-minute', seconds <= 60);
            }
        } else {
            element.textContent = minutes + 'm ' + remainingSeconds + 's left';
        }
    }

    for (var i = 0; i < countdowns.length; i++) {
        updateCountdown(countdowns[i]);
    }

    if (countdowns.length > 0) {
        window.setInterval(function () {
            for (var i = 0; i < countdowns.length; i++) {
                updateCountdown(countdowns[i]);
            }
        }, 1000);
    }
});
