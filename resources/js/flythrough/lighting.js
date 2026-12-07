import * as THREE from 'three';
import { local, smooth } from './timeline.js';

// The time of day, driven by story progress: late afternoon at the table,
// sunset as the cards land, dusk as the window lights up, deep green-blue night for the
// Urgent Request. Sky, fog, the sky light and the sun all blend between these moments.

// --- TIMES OF DAY ---
//   sky / fog         background colour and the haze that hides the edge of the world
//   density           how thick the haze is (FogExp2: higher = shorter view)
//   skyLight / ground hemisphere light: colour from above and from the ground
//   sun / sunPos      the directional light (the moon at night)
const TIMES = [
    {
        // Warm but light: a stronger orange turned white paper sepia (Stage 3 lesson).
        at: 0.00, sky: '#f7e6c4', fog: '#f4e2c0', density: 0.012,
        skyLight: '#fff7ea', ground: '#a89c80', skyStrength: 2.7,
        sun: '#ffe7c6', sunStrength: 2.6, sunPos: [-30, 28, 18],
    },
    {
        at: 0.30, sky: '#f9dcae', fog: '#f6d8aa', density: 0.012,
        skyLight: '#ffedd2', ground: '#94805f', skyStrength: 2.2,
        sun: '#ffcf96', sunStrength: 2.3, sunPos: [-40, 18, 6],
    },
    {
        at: 0.48, sky: '#f0b57e', fog: '#ecbd8f', density: 0.013,
        skyLight: '#ffcda6', ground: '#6b5848', skyStrength: 1.35,
        sun: '#ff9c5c', sunStrength: 1.6, sunPos: [-50, 8, -10],
    },
    {
        // Teal, not blue: blending peach into blue passes through a greyish mauve.
        at: 0.56, sky: '#3d6470', fog: '#3f616b', density: 0.015,
        skyLight: '#8aa0b8', ground: '#2c3438', skyStrength: 0.9,
        sun: '#e3926a', sunStrength: 0.5, sunPos: [-50, 4, -20],
    },
    {
        at: 0.63, sky: '#12283a', fog: '#15303a', density: 0.017,
        skyLight: '#3f6074', ground: '#0d181c', skyStrength: 0.75,
        sun: '#a9cfe0', sunStrength: 0.55, sunPos: [30, 40, 20],
    },
    {
        at: 1.00, sky: '#12283a', fog: '#15303a', density: 0.017,
        skyLight: '#3f6074', ground: '#0d181c', skyStrength: 0.75,
        sun: '#a9cfe0', sunStrength: 0.55, sunPos: [30, 40, 20],
    },
];

const COLOUR_KEYS = ['sky', 'fog', 'skyLight', 'ground', 'sun'];
const MOMENTS = TIMES.map((time) => {
    const moment = { ...time, sunPos: new THREE.Vector3(...time.sunPos) };
    for (const key of COLOUR_KEYS) moment[key] = new THREE.Color(time[key]);
    return moment;
});

/** 0 by day, 1 at night. Used for window glass and for dimming the daytime cards. */
export function nightAmount(story) {
    return smooth(local(story, 0.52, 0.63));
}

export function createLighting(scene, lights) {
    scene.background = new THREE.Color();
    scene.fog = new THREE.FogExp2(0xffffff, 0.012);

    return {
        update(story) {
            // Find the two times of day around this moment and blend them.
            let i = 0;
            while (i < MOMENTS.length - 2 && story > MOMENTS[i + 1].at) i++;
            const from = MOMENTS[i];
            const to = MOMENTS[i + 1];
            const t = smooth(local(story, from.at, to.at));

            scene.background.lerpColors(from.sky, to.sky, t);
            scene.fog.color.lerpColors(from.fog, to.fog, t);
            scene.fog.density = THREE.MathUtils.lerp(from.density, to.density, t);

            lights.sky.color.lerpColors(from.skyLight, to.skyLight, t);
            lights.sky.groundColor.lerpColors(from.ground, to.ground, t);
            lights.sky.intensity = THREE.MathUtils.lerp(from.skyStrength, to.skyStrength, t);

            lights.sun.color.lerpColors(from.sun, to.sun, t);
            lights.sun.intensity = THREE.MathUtils.lerp(from.sunStrength, to.sunStrength, t);
            lights.sun.position.lerpVectors(from.sunPos, to.sunPos, t);
        },
    };
}
