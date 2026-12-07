import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

// Turns the page scroll into one number, `scrolled.progress` (0 → 1).
//
// Three smoothing layers, each with one job:
//   1. Lenis        smooths the wheel itself (no stepped mouse-wheel jumps);
//   2. scrub        ScrollTrigger lets the progress trail the scroll by SCRUB_SECONDS;
//   3. DAMPING      main.js glides the camera toward that progress every frame.

// How many screen-heights of scrolling the flight lasts (its last 8% holds the finished hero,
// END_HOLD in timeline.js). Plus the pinned screen
// itself, that makes the section about 650vh tall.
export const SCROLL_SCREENS = 5.5;

// Seconds the progress takes to catch up with the scrollbar (the spec's `scrub: 1`).
export const SCRUB_SECONDS = 0.3;

/**
 * smooth: false for visitors who asked for reduced motion. Then there is no Lenis and no
 * scrub delay: the page scrolls the browser's own way and the progress follows it exactly.
 */
export function createScroll(stage, { smooth = true } = {}) {
    // Always open at the start of the story, not wherever the last visit left off.
    history.scrollRestoration = 'manual';
    window.scrollTo(0, 0);

    // --- LENIS: smooth wheel and touch scrolling ---
    const lenis = smooth ? new Lenis() : null;
    lenis?.on('scroll', ScrollTrigger.update);

    // One clock for everything: GSAP's ticker drives Lenis (and main.js's frame loop).
    if (lenis) gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    // --- SCROLLTRIGGER: pin the stage and read the progress ---
    const scrolled = { progress: 0 };
    const tween = gsap.to(scrolled, {
        progress: 1,
        ease: 'none', // pacing is done by timeline.js, not by a GSAP ease
        scrollTrigger: {
            trigger: stage,
            start: 'top top',
            end: () => `+=${window.innerHeight * SCROLL_SCREENS}`,
            pin: true,
            scrub: smooth ? SCRUB_SECONDS : true,
            invalidateOnRefresh: true, // recompute `end` when the window is resized
        },
    });

    /**
     * Skip intro: puts the page at the end of the flight in one step. The scrub would
     * otherwise glide `scrolled.progress` there and play the whole film in fast-forward.
     */
    function jumpToEnd() {
        const trigger = tween.scrollTrigger;
        if (lenis) lenis.scrollTo(trigger.end, { immediate: true, force: true });
        else window.scrollTo({ top: trigger.end, behavior: 'instant' });
        ScrollTrigger.update();
        trigger.getTween()?.progress(1); // finish the scrub glide now
        scrolled.progress = 1;
    }

    return { lenis, scrolled, jumpToEnd };
}

/** Adds a function GSAP calls every frame with (time, deltaMilliseconds). */
export function onEveryFrame(callback) {
    gsap.ticker.add(callback);
}
