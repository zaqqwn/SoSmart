/* SMEB — live five-minute countdown for emergency broadcasts. */
document.addEventListener('DOMContentLoaded', function () {
    var countdowns = document.querySelectorAll('[data-expires-at]');

    function updateCountdown(element) {
        var deadline = new Date(element.getAttribute('data-expires-at')).getTime();
        var seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));

        if (seconds === 0) {
            element.textContent = 'Expired';
            element.classList.add('is-expired');

            // The deadline is the source of truth. Reload once so the server
            // also changes the status pill and response explanation instead
            // of leaving an "Active" card beside an expired timer.
            if (!element.hasAttribute('data-reload-scheduled')) {
                element.setAttribute('data-reload-scheduled', 'true');
                window.setTimeout(function () {
                    window.location.reload();
                }, 1000);
            }
            return;
        }

        var minutes = Math.floor(seconds / 60);
        var remainingSeconds = seconds % 60;
        element.textContent = minutes + 'm ' + String(remainingSeconds).padStart(2, '0') + 's left';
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
