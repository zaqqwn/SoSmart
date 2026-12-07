/*
 | SoSmart - home.js
 | Landing page only.
 |
 | REVEAL: adds .is-visible to each [data-reveal] section the first time it
 | scrolls into view, which lets home.css bring in the urgent request card
 | and make its megaphone call.
 |
 | The pasar malam scene's movement lives in market-scene.js, which the
 | landing page shares with Log in, Register and Verify.
 */

// --- REVEAL ---
(function () {
    var sections = document.querySelectorAll('[data-reveal]');

    if (!sections.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        sections.forEach(function (section) {
            section.classList.add('is-visible');
        });
        return;
    }

    // Set first, so the card is hidden only when this script is running;
    // without JavaScript it simply shows.
    document.documentElement.classList.add('js-reveal');

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.35 });

    sections.forEach(function (section) {
        observer.observe(section);
    });
})();
