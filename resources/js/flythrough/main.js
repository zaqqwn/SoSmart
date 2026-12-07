import * as THREE from 'three';
import { buildScene } from './scene.js';
import { createChats } from './chats.js';
import { createUrgent } from './urgent.js';
import { createEnding } from './ending.js';
import { createLighting, nightAmount } from './lighting.js';
import { createOverlays } from './overlays.js';
import { createAccountBar } from './accountBar.js';
import { sampleCamera } from './cameraPath.js';
import { scrollToStory, stillAt } from './timeline.js';
import { createScroll, onEveryFrame } from './scroll.js';

// Entry point of the flythrough.
// Scroll → scroll progress (scroll.js) → story progress (timeline.js pacing)
//        → damped progress (here) → camera position and aim (cameraPath.js).
// With ?debug=1 the slider can take over from the scroll (debug.js).
//
// Reduced motion (the visitor's device setting): no flight. The scroll picks one of the
// STILLS in timeline.js, the camera jumps there, and the picture fades in (CSS).
const REDUCE_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Each frame the shown progress moves this share of the way to the wanted progress
// (measured at 60 fps), so any jump becomes a short, smooth glide.
const DAMPING = 0.06;

const stage = document.querySelector('[data-flythrough]');
if (stage) start(stage);

async function start(stage) {
    const canvas = stage.querySelector('canvas');

    // --- RENDERER ---
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = false; // no real-time shadows, by design

    // Chat, card and tracker text is painted once onto canvases, so Inter must be ready first
    // (but never wait more than 1.5 s for it).
    await Promise.race([
        Promise.all(['800 50px Inter', '600 24px Inter', '500 30px Inter'].map((font) => document.fonts.load(font))),
        new Promise((resolve) => setTimeout(resolve, 1500)),
    ]);

    const { scene, lights, update: updateCampus } = buildScene();
    const lighting = createLighting(scene, lights);
    const chats = createChats(scene);
    const urgent = createUrgent(scene, chats);
    const ending = createEnding(scene, stage);
    const overlays = createOverlays(stage.querySelector('[data-fly-overlays]'));
    const accountBar = createAccountBar(document.querySelector('.fly-bar'));
    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 400); // near is adjusted each frame (fitNearPlane)
    const lookTarget = new THREE.Vector3();

    // target = where the story should be; current = where the camera shows it (damped).
    const progress = { target: 0, current: 0 };

    const scroll = createScroll(stage, { smooth: !REDUCE_MOTION });
    stage.toggleAttribute('data-stills', REDUCE_MOTION);

    // --- SKIP INTRO ---
    // Straight to the hero: the page jumps to the end of the flight, the camera does not
    // glide there (snapNext), and the hero fades in over the last drawn frame (CSS,
    // [data-skipped]). Focus moves to the hero title, so the next Tab is Browse Marketplace.
    let snapNext = true; // the first frame also starts in place, with no glide on load
    const hero = stage.querySelector('[data-fly-hero]');
    stage.querySelector('[data-fly-skip]')?.addEventListener('click', (event) => {
        event.preventDefault();
        scroll.jumpToEnd();
        snapNext = true;
        stage.toggleAttribute('data-skipped', true);
        requestAnimationFrame(() => requestAnimationFrame(() => {
            hero?.querySelector('h1')?.focus({ preventScroll: true }); // after the hero is no longer inert
        }));
    });
    hero?.addEventListener('animationend', () => stage.removeAttribute('data-skipped'));

    // --- DEBUG TOOLS (downloaded only when the page prints the debug panel) ---
    const panel = document.querySelector('[data-flythrough-debug]');
    let debug = null;
    if (panel) {
        const { createDebug } = await import('./debug.js');
        debug = createDebug({ scene, renderer, stage, panel, storyCamera: camera, progress, scroll });
    }

    // --- SIZE ---
    let width = 0;
    let height = 0;
    /** Returns true when the stage changed size this frame. */
    function fitToStage() {
        if (stage.clientWidth === width && stage.clientHeight === height) return false;
        width = stage.clientWidth;
        height = stage.clientHeight;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        debug?.resize(width, height);
        return true;
    }

    // --- STILLS (reduced motion): fade each new still in from the page's green ---
    function fadeInStill() {
        canvas.classList.remove('is-arriving');
        void canvas.offsetWidth; // restart the CSS animation
        canvas.classList.add('is-arriving');
    }

    // --- FRAME LOOP ---
    let drawnStory = null; // the story progress on screen now
    let warmedUp = false;
    onEveryFrame((time, deltaMs) => {
        // The debug slider wins while it is in control; otherwise the scroll decides.
        const slider = debug?.sliderTarget();
        if (slider != null) {
            progress.target = slider;
        } else if (REDUCE_MOTION) {
            progress.target = stillAt(scroll.scrolled.progress);
            if (progress.target !== progress.current) {
                snapNext = true; // a cut, not a glide
                fadeInStill();
            }
        } else {
            progress.target = scrollToStory(scroll.scrolled.progress);
        }

        if (snapNext) {
            progress.current = progress.target; // on load and after Skip intro: no glide
            snapNext = false;
        }

        // Same feel at 60, 120 or 30 fps.
        const seconds = Math.min(deltaMs / 1000, 0.1);
        const step = 1 - Math.pow(1 - DAMPING, seconds * 60);
        progress.current += (progress.target - progress.current) * step;
        if (Math.abs(progress.target - progress.current) < 0.00001) progress.current = progress.target;

        // Everything on screen follows from the story progress and the window size, so when
        // neither has changed the last frame is still right: skip it (no work while the
        // visitor reads). Debug keeps drawing, because its overview camera can be orbited.
        const resized = fitToStage();
        if (!debug && !resized && progress.current === drawnStory) return;
        drawnStory = progress.current;
        sampleCamera(progress.current, camera.position, lookTarget);
        camera.lookAt(lookTarget);
        fitNearPlane(camera, lookTarget);

        // Every moving part follows the same damped story progress as the camera.
        // Order matters: urgent.js dims the hostel card after chats.js has set it.
        const story = progress.current;
        const night = nightAmount(story);
        lighting.update(story);
        updateCampus(night); // street lamps and kafe bulbs
        chats.update(story, night);
        urgent.update(story, night);
        overlays.update(story);
        accountBar.update(story);

        camera.updateMatrixWorld(); // ending.js projects through this frame's camera
        const heroCovers = ending.update(story, camera);

        // Once, after every part has set itself up for the first time (the student markers
        // only get their per-instance colours in their first update, and a shader compiled
        // before that leaves them out).
        if (!warmedUp) {
            warmUp(renderer, scene);
            warmedUp = true;
        }

        if (debug) {
            debug.render(lookTarget);
        } else if (!heroCovers) { // nothing to draw while the opaque hero covers the stage
            renderer.render(scene, camera);
        }
    });
}

// --- WARM-UP ---
// The first time the GPU meets a material or a shape it compiles a shader and uploads the
// shape and its pictures. Done mid-scroll, that stalled a frame by 40–60 ms just as the
// campus came into view. So at load, everything (hidden things too) is drawn once from high
// above; the first real frame is drawn over it before the page is shown.
function warmUp(renderer, scene) {
    const changed = [];
    scene.traverse((object) => {
        changed.push([object, object.visible, object.frustumCulled]);
        object.visible = true;
        object.frustumCulled = false;
    });

    const above = new THREE.PerspectiveCamera(90, 1, 0.5, 400);
    above.position.set(0, 120, -20);
    above.lookAt(0, 0, -25);
    renderer.render(scene, above);

    for (const [object, visible, frustumCulled] of changed) {
        object.visible = visible;
        object.frustumCulled = frustumCulled;
    }
}

// --- NEAR PLANE ---
// The camera skips anything closer than `near`. The phone close-up needs it tiny (the screen is
// 3 cm away), but a tiny `near` in wide shots makes far roads flicker. So `near` is a tenth
// of the distance to whatever the camera is looking at, between 5 mm and 10 cm.
function fitNearPlane(camera, lookTarget) {
    const near = THREE.MathUtils.clamp(camera.position.distanceTo(lookTarget) * 0.1, 0.005, 0.1);
    if (Math.abs(near - camera.near) > 0.0005) {
        camera.near = near;
        camera.updateProjectionMatrix();
    }
}
