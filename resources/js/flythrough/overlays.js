import { OVERLAY_BEATS, local, smooth } from './timeline.js';

// The HTML text lines over the 3D scene, one per story beat (texts live in timeline.js).
// Each fades and slides in, stays, then fades and slides out, all from story progress,
// so scrolling back brings the previous line back.

// Acts 1–3 are built; the final hero line (1.00) arrives with Stage 5.
const BUILT_UNTIL = 0.9;

const FADE = 0.03;    // story progress a line takes to come in or go out
const SLIDE_PX = 28;  // how far it slides while doing so

export function createOverlays(container) {
    const lines = OVERLAY_BEATS
        .filter((beat) => beat.at < BUILT_UNTIL)
        .map((beat) => {
            const element = document.createElement('p');
            element.className = 'fly-overlay';
            element.classList.toggle('is-long', beat.text.length > 30);
            element.classList.toggle('is-bottom-right', beat.place === 'bottom-right');
            element.textContent = beat.text;
            container.append(element);
            return { beat, element };
        });

    const cue = container.querySelector('[data-fly-cue]');

    return {
        update(story) {
            for (const { beat, element } of lines) {
                const fadeIn = smooth(local(story, beat.at - FADE, beat.at));
                const fadeOut = smooth(local(story, beat.at + beat.hold, beat.at + beat.hold + FADE));
                show(element, fadeIn * (1 - fadeOut), (1 - fadeIn) * SLIDE_PX - fadeOut * SLIDE_PX);
            }

            // "Scroll to explore" leaves as soon as the story starts moving.
            if (cue) show(cue, 1 - smooth(local(story, 0.002, 0.02)), 0);
        },
    };
}

function show(element, opacity, offsetPx) {
    element.style.opacity = opacity.toFixed(3);
    element.style.translate = `0 ${offsetPx.toFixed(1)}px`;
    // Hidden lines are skipped by screen readers too.
    element.style.visibility = opacity > 0.01 ? 'visible' : 'hidden';
}
