/*
 | SoSmart - market-scene.js
 | Moves the pasar malam scene (partials/market-scene) on the landing page,
 | Log in, Register and Verify. It only writes CSS variables on the element
 | with data-scene; market-scene.css and stall.css decide what each moves.
 |
 |   --scroll  pixels scrolled      -> each layer moves at its own speed
 |   --px/--py mouse position -1..1  -> the scene's layers shift sideways
 |   --swing   (on the stall, if the page has one)
 |                                   -> the price tags and lamp swing
 |
 | The stall itself stays still under the mouse (its camera is fixed in
 | stall.css); moving the mouse only brushes the tags into a swing.
 |
 | One requestAnimationFrame loop, which stops as soon as everything has
 | settled. Nothing runs for prefers-reduced-motion: the still picture is
 | the page.
 */
(function () {
    var hero = document.querySelector('[data-scene]');
    var stall = hero ? hero.querySelector('.stall-scene') : null; // optional

    if (!hero || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Where the mouse is (target) and where the scene has eased to so far.
    var target = { x: 0, y: 0 };
    var eased = { x: 0, y: 0 };

    // The tags are one pendulum: an angle and the speed it is turning at.
    var swing = 0;
    var swingSpeed = 0;

    var lastScroll = window.scrollY;
    var lastMouseX = null;
    var running = false;

    // Ask for one animation frame, unless one is already coming.
    function wake() {
        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    }

    function frame() {
        var scrollY = window.scrollY;
        var height = hero.offsetHeight;

        // Scrolling pushes the tags: faster scrolling, bigger push.
        swingSpeed += (scrollY - lastScroll) * 0.012;
        lastScroll = scrollY;

        // A spring pulls them back to hanging straight; friction slows them.
        swingSpeed += -swing * 0.05;
        swingSpeed *= 0.92;
        swing = Math.max(-12, Math.min(12, swing + swingSpeed));

        // The scene follows the mouse a tenth of the way each frame (easing).
        eased.x += (target.x - eased.x) * 0.1;
        eased.y += (target.y - eased.y) * 0.1;

        // Past the hero nothing can be seen, so the numbers stop there.
        var scroll = Math.min(scrollY, height);

        hero.style.setProperty('--scroll', scroll.toFixed(1));
        hero.style.setProperty('--px', eased.x.toFixed(3));
        hero.style.setProperty('--py', eased.y.toFixed(3));
        if (stall) {
            stall.style.setProperty('--swing', swing.toFixed(2) + 'deg');
        }

        // Keep going only while something is still moving.
        var settled = Math.abs(swing) < 0.05 && Math.abs(swingSpeed) < 0.05 &&
            Math.abs(target.x - eased.x) < 0.002 && Math.abs(target.y - eased.y) < 0.002;

        if (settled) {
            running = false;
        } else {
            requestAnimationFrame(frame);
        }
    }

    window.addEventListener('scroll', wake, { passive: true });

    // Mouse only: a phone has no hover, and touch already scrolls the page.
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        hero.addEventListener('pointermove', function (event) {
            var box = hero.getBoundingClientRect();
            target.x = (event.clientX - box.left) / box.width * 2 - 1;
            target.y = (event.clientY - box.top) / box.height * 2 - 1;

            // Moving the mouse sideways brushes the tags too.
            if (lastMouseX !== null) {
                swingSpeed += (event.clientX - lastMouseX) * 0.004;
            }
            lastMouseX = event.clientX;

            wake();
        });

        hero.addEventListener('pointerleave', function () {
            target.x = 0;
            target.y = 0;
            lastMouseX = null;
            wake();
        });
    }

    wake();
})();
