/* SMEB — live five-minute countdown for emergency broadcasts.

   Two looks share one clock:
     .live-countdown  the big "3:42" on the request page, with a bar under
                      it that shrinks in step (data-total = full window).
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

            var total = parseInt(element.getAttribute('data-total'), 10) || 300;
            var bar = element.nextElementSibling;
            if (bar && bar.classList.contains('live-bar')) {
                bar.firstElementChild.style.width = Math.min(100, (seconds / total) * 100) + '%';
            }

            // The last minute reads as urgent: the digits pulse.
            element.classList.toggle('is-final-minute', seconds <= 60);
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
