import * as THREE from 'three';
import { clamp01 } from './timeline.js';

// --- KEYFRAMES: THE ONLY PLACE TO TUNE THE PATH ---
// Each line reads: "at this progress, the camera stands at `cam` and looks at `look`".
// Units are roughly metres, y is up. The table with the opening phone is at the origin;
// the floating group chats and the campus lie beyond it in -z (see PLACES in scene.js).
//
// Rules: `at` must rise from 0.00 to 1.00. Add a line to bend the path, delete one
// to straighten it. Open /dev/flythrough?debug=1 to see the result.
export const KEYFRAMES = [
    // 26 cm above the phone lying on the table (its screen is at y 0.769), looking down at it.
    // The two look points are far away along the line of sight (below the ground, which is
    // fine for aiming): aiming at far points makes the tilt up to 0.19 even. Aiming at the
    // phone itself made the camera swing up all at once just after 0.10.
    { at: 0.00, label: 'Phone close-up',          cam: [0.00, 1.01, 0.095],  look: [0.00, -6.43, -2.84] },
    { at: 0.10, label: 'Chat still flooding',     cam: [0.04, 1.10, 0.20],   look: [-0.77, -5.36, -4.45] },
    { at: 0.19, label: 'Lifting off the table',   cam: [0.60, 1.90, 1.60],   look: [0.00, 2.40, -6.00] },
    { at: 0.25, label: 'Group chats everywhere',  cam: [4.50, 3.60, 10.50],  look: [-0.50, 4.20, -8.00] },
    { at: 0.29, label: 'Useful posts light up',   cam: [1.50, 4.80, 6.50],   look: [0.00, 5.20, -7.00] },
    { at: 0.33, label: 'Posts become cards',      cam: [1.00, 6.00, 9.50],   look: [0.00, 6.60, -3.00] },
    { at: 0.37, label: 'Now in one place',        cam: [0.00, 7.60, 8.50],   look: [0.00, 7.40, -1.50] },
    { at: 0.42, label: 'Cards head over campus',  cam: [0.00, 13.00, 9.00],  look: [0.00, 6.00, -18.00] },
    { at: 0.50, label: 'Cards landed',            cam: [-2.00, 26.00, 12.00], look: [0.00, 5.50, -26.00] },
    { at: 0.56, label: 'Night over the hostel',   cam: [12.00, 12.00, -24.00], look: [2.00, 8.00, -45.00] },
    { at: 0.60, label: 'Beacon launches',         cam: [14.00, 16.00, -22.00], look: [2.00, 19.00, -46.00] },
    { at: 0.66, label: 'Pulse reaches runners',   cam: [-4.00, 22.00, 2.00], look: [-4.00, 0.00, -26.00] },
    { at: 0.70, label: 'Runner accepts',          cam: [-3.00, 6.50, -7.00], look: [-9.50, 1.00, -18.00] },
    { at: 0.77, label: 'Runner on the road',      cam: [-1.50, 4.50, -18.00], look: [-6.00, 1.00, -30.00] },
    { at: 0.84, label: 'Nearly at the hostel',    cam: [-1.00, 4.00, -31.00], look: [-3.00, 1.00, -43.00] },
    { at: 0.90, label: 'Handoff',                 cam: [-1.50, 2.20, -38.50], look: [2.00, 1.15, -44.30] },
    // The push into the phone ends straight on: the screen's surface is at z -44.1953.
    { at: 0.95, label: 'Facing the phone',        cam: [1.60, 1.20, -42.40], look: [1.60, 1.15, -44.30] },
    // 3.7 cm away: the plain green middle of the screen now fills a 16:9 to 21:9 window.
    { at: 0.985, label: 'Screen fills the view',  cam: [1.60, 1.15, -44.158], look: [1.60, 1.15, -44.30] },
    // 2 cm away: a last slow settle while the hero's words fade in (ending.js).
    { at: 1.00, label: 'Into the hero',           cam: [1.60, 1.15, -44.175], look: [1.60, 1.15, -44.30] },
];

// The look target is sampled this much further along the story than the camera,
// so the camera turns into a bend before it reaches it instead of snapping.
export const LOOK_AHEAD = 0.01;

// --- THE TWO SPLINES ---
// 'centripetal' Catmull-Rom never loops or overshoots between uneven points.
const toVector = ([x, y, z]) => new THREE.Vector3(x, y, z);

export const cameraCurve = new THREE.CatmullRomCurve3(KEYFRAMES.map((k) => toVector(k.cam)), false, 'centripetal');
export const lookCurve   = new THREE.CatmullRomCurve3(KEYFRAMES.map((k) => toVector(k.look)), false, 'centripetal');

// --- PROGRESS → CURVE POSITION ---
// A Catmull-Rom curve reaches control point i at u = i / (n - 1), whatever its `at`.
// smoothMap() bends progress so keyframe i is reached exactly at its `at`, with a
// smooth (monotone cubic) speed change between keyframes instead of a sudden one.
const progressToU = smoothMap(
    KEYFRAMES.map((k) => k.at),
    KEYFRAMES.map((_, i) => i / (KEYFRAMES.length - 1)),
);

/** Writes the camera position and look target for a progress (0 → 1) into the two vectors. */
export function sampleCamera(progress, outCam, outLook, lookAhead = LOOK_AHEAD) {
    const p = clamp01(progress);
    cameraCurve.getPoint(progressToU(p), outCam);
    lookCurve.getPoint(progressToU(clamp01(p + lookAhead)), outLook);
}

// --- MONOTONE CUBIC INTERPOLATION (Fritsch–Carlson) ---
// Passes through every (x, y) pair, never overshoots, and has no corners.
function smoothMap(xs, ys) {
    const n = xs.length;
    for (let i = 1; i < n; i++) {
        if (!(xs[i] > xs[i - 1])) {
            console.error(`cameraPath: keyframe ${i} (at ${xs[i]}) must have a larger "at" than the one before it.`);
        }
    }

    const slopes = [];
    for (let i = 0; i < n - 1; i++) {
        slopes.push((ys[i + 1] - ys[i]) / (xs[i + 1] - xs[i]));
    }

    const tangents = new Array(n);
    tangents[0] = slopes[0];
    tangents[n - 1] = slopes[n - 2];
    for (let i = 1; i < n - 1; i++) {
        tangents[i] = slopes[i - 1] * slopes[i] <= 0 ? 0 : (slopes[i - 1] + slopes[i]) / 2;
    }
    for (let i = 0; i < n - 1; i++) {
        const a = tangents[i] / slopes[i];
        const b = tangents[i + 1] / slopes[i];
        const length = a * a + b * b;
        if (length > 9) {
            const scale = 3 / Math.sqrt(length);
            tangents[i] = scale * a * slopes[i];
            tangents[i + 1] = scale * b * slopes[i];
        }
    }

    return (x) => {
        if (x <= xs[0]) return ys[0];
        if (x >= xs[n - 1]) return ys[n - 1];

        let i = 0;
        while (x > xs[i + 1]) i++;

        const h = xs[i + 1] - xs[i];
        const t = (x - xs[i]) / h;
        const t2 = t * t;
        const t3 = t2 * t;

        return (2 * t3 - 3 * t2 + 1) * ys[i]
            + (t3 - 2 * t2 + t) * h * tangents[i]
            + (-2 * t3 + 3 * t2) * ys[i + 1]
            + (t3 - t2) * h * tangents[i + 1];
    };
}
