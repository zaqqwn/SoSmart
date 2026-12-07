import * as THREE from 'three';
import { PLACES } from './scene.js';
import { SCREEN, addScreen, createPhone } from './phone.js';
import { PHONE_CLEAR_BOTTOM, PHONE_CLEAR_TOP, PHONE_SCREEN_PX, glowTexture, phoneScreenTexture } from './textures.js';
import { local, smooth } from './timeline.js';

// Stage 5, the ending: the buyer waits at the hostel entrance holding a phone with SoSmart
// open; the camera pushes into its screen; the real HTML hero takes over.
//
// Why there is no visible jump: the middle band of the phone screen is plain hero-green.
// Every frame we project that band's corners through the camera. Once the band covers the
// whole window, the canvas shows nothing but that green, so the HTML hero (same green) is
// switched on underneath the eye's notice, and only then do its words fade in.

const SCREEN_W = SCREEN.width; // metres

// The clear band, in metres from the screen's centre (from the canvas pixel rows).
const pxToY = (px) => SCREEN.height / 2 - (px / PHONE_SCREEN_PX.height) * SCREEN.height;
const CLEAR_TOP = pxToY(PHONE_CLEAR_TOP);
const CLEAR_BOTTOM = pxToY(PHONE_CLEAR_BOTTOM);

// The buyer who posted the request, standing behind the phone they hold up.
const BUYER_AT = new THREE.Vector3(PLACES.handoffPhone.x, 0, PLACES.handoffPhone.z - 0.55);
const BUYER_IN = [0.80, 0.84];

// The hero's words fade in over this stretch, but never before the screen covers the window.
const WORDS_IN = [0.986, 1.0];

export function createEnding(scene, stage) {
    // --- PHONE ---
    const phone = createPhone('handoff phone');
    const screen = addScreen(phone, phoneScreenTexture());
    screen.name = 'phone screen';
    phone.position.copy(PLACES.handoffPhone);
    scene.add(phone);
    phone.updateMatrixWorld(true);

    // Corners of the clear band, in world space (the phone never moves).
    const band = [
        [-SCREEN_W / 2, CLEAR_TOP], [SCREEN_W / 2, CLEAR_TOP],
        [-SCREEN_W / 2, CLEAR_BOTTOM], [SCREEN_W / 2, CLEAR_BOTTOM],
    ].map(([x, y]) => screen.localToWorld(new THREE.Vector3(x, y, 0)));
    const [topLeft, topRight, bottomLeft, bottomRight] = band.map(() => new THREE.Vector3());

    // --- BUYER (same marker shape as the students in urgent.js) ---
    // Lit by the night like the buildings, so it reads as a dark figure and the phone
    // screen is the brightest thing in the shot. (Glowing, it washed out the push-in.)
    const buyerColour = new THREE.MeshLambertMaterial({ color: 0x6f8790 });
    const buyer = new THREE.Group();
    buyer.add(new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.42, 1.2, 12).translate(0, 0.6, 0), buyerColour));
    buyer.add(new THREE.Mesh(new THREE.SphereGeometry(0.3, 16, 12).translate(0, 1.55, 0), buyerColour));
    buyer.position.copy(BUYER_AT);
    scene.add(buyer);
    // A faint green spill from the screen onto the buyer.
    const screenGlow = new THREE.Sprite(new THREE.SpriteMaterial({
        map: glowTexture(), color: 0x2e8a5a, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, fog: false,
    }));
    screenGlow.position.copy(PLACES.handoffPhone).add(new THREE.Vector3(0, 0, -0.05));
    screenGlow.scale.setScalar(0.9);
    scene.add(screenGlow);

    // --- HTML HERO ---
    const hero = stage.querySelector('[data-fly-hero]');
    const words = hero ? [...hero.querySelectorAll('[data-fly-hero-part]')] : [];
    // From here on the script decides when the hero shows (without JavaScript it simply shows).
    stage.toggleAttribute('data-flying', true);

    return {
        /**
         * Returns true while the hero covers the whole stage, so main.js can skip drawing
         * the 3D scene nobody can see.
         */
        update(story, camera) {
            const appear = smooth(local(story, ...BUYER_IN));
            buyer.scale.setScalar(Math.max(appear, 0.001));
            buyer.visible = appear > 0;
            screenGlow.material.opacity = 0.5 * appear;
            screenGlow.visible = appear > 0;

            // Does the clear band cover all four corners of the window?
            topLeft.copy(band[0]).project(camera);
            topRight.copy(band[1]).project(camera);
            bottomLeft.copy(band[2]).project(camera);
            bottomRight.copy(band[3]).project(camera);
            const inFront = [topLeft, topRight, bottomLeft, bottomRight].every((p) => p.z > -1 && p.z < 1);
            const covered = inFront
                && Math.max(topLeft.x, bottomLeft.x) <= -1.01
                && Math.min(topRight.x, bottomRight.x) >= 1.01
                && Math.min(topLeft.y, topRight.y) >= 1.01
                && Math.max(bottomLeft.y, bottomRight.y) <= -1.01;

            if (!hero) return false;

            const wordsIn = covered ? smooth(local(story, ...WORDS_IN)) : 0;
            hero.classList.toggle('is-covering', covered);
            hero.inert = wordsIn < 0.5; // no tabbing to buttons you cannot see
            words.forEach((part, i) => {
                // Each part follows a little after the one before.
                const own = smooth(local(wordsIn, i * 0.12, 0.64 + i * 0.12));
                part.style.opacity = own.toFixed(3);
                part.style.translate = `0 ${((1 - own) * 24).toFixed(1)}px`;
            });
            return covered;
        },
    };
}
