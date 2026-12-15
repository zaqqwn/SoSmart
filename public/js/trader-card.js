/*
 | SoSmart - trader-card.js
 | Profile page only. While the student edits their name in "Your details",
 | the trader card at the top of the page shows the new name and initials,
 | so they can see it before saving. Nothing is saved until they press
 | Save details; reloading shows the saved name again.
 |
 | Text is set with textContent, never as HTML. The laminate shine sweeps
 | across again once the typing pauses (.is-shining, profile.css).
 */
(function () {
    var input = document.getElementById('userName');
    var name = document.querySelector('[data-trader-name]');
    var initials = document.querySelector('[data-trader-initials]');

    if (!input || !name || !initials) {
        return;
    }

    var card = name.closest('.trader-card');
    var saved = name.textContent;
    var pause = null;

    input.addEventListener('input', function () {
        var typed = input.value.trim();
        var words = typed.split(/\s+/).filter(Boolean);

        name.textContent = typed || saved;
        initials.textContent = words.length
            ? words.slice(0, 2).map(function (word) { return word.charAt(0).toUpperCase(); }).join('')
            : initials.textContent;

        // Shine once the typing pauses, not on every key (it would flicker).
        window.clearTimeout(pause);
        pause = window.setTimeout(function () {
            // Restart: remove the class, let the browser notice, add it.
            card.classList.remove('is-shining');
            void card.offsetWidth;
            card.classList.add('is-shining');
        }, 450);
    });
})();
