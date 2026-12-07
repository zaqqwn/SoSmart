import * as THREE from 'three';
import { PLACES } from './scene.js';
import { CARD_ASPECT, TRACKER_ASPECT, glowTexture, trackerTexture, urgentCardTexture } from './textures.js';
import { URGENT, bump, local, smooth } from './timeline.js';

// Act 3: the Urgent Request. A hostel window lights up; the card above the hostel turns
// amber and shoots up as a beacon; pulse rings spread over campus and light up the
// students they reach; Aina by the cafeteria accepts (the others dim: first seller wins)
// and walks the road to the hostel, leaving a glowing trail. Over her head the order
// tracker ticks through the real order steps (problem (c): no texting to ask).
//
// Like everything else, update() works it all out from story progress alone: a marker is
// lit when the ring's radius has passed its distance from the hostel, so scrolling back
// shrinks the ring and the markers go dark again in reverse order.

const AMBER = new THREE.Color('#f3a93a');
const AMBER_BRIGHT = new THREE.Color('#ffd27a');
const MARKER_DIM = new THREE.Color('#5b6e7c');

// --- STUDENT MARKERS: [x, z] on the ground ---
// The first one is the runner (Aina, by the cafeteria). The rest are other sellers.
const MARKERS = [
    [-9.5, -18],  // Aina, beside the cafeteria
    [-12, -46],
    [16, -40],
    [-22, -32],
    [11, -16],
    [6.5, -7],
    [-3, -4],
];

// Aina's walk: out of the cafeteria, down the main road, along the hostel drive.
const RUN_PATH = [
    [-9.5, -18], [-7, -19.5], [-6, -24], [-6, -36], [-5.5, -41],
    [-2, -42.4], [1.5, -42.8], [3.3, -43.9],
];

const RING_CENTRE = PLACES.hostel;
const RING_MAX = 50;          // metres the first ring reaches
const BEACON_RISE = 10;       // metres the card climbs
const HOSTEL_ROOF = 12;

// Hostel front windows: 6 across, 4 floors, on the face at z = -45.
const WINDOW_COLUMNS = [-3.4, -1.0, 1.4, 3.8, 6.2, 8.6].map((x) => x - 2.6 + PLACES.hostel.x);
const WINDOW_FLOORS = [2.2, 5.0, 7.8, 10.6];
const LIT_WINDOW = 2 * WINDOW_COLUMNS.length + 3; // third floor, fourth from the left
const GLASS_DAY = new THREE.Color('#a9bcc6');
const GLASS_NIGHT = new THREE.Color('#1c2b34');
const WINDOW_LIT = new THREE.Color('#ffc061');

const TRAIL_SEGMENTS = 240;
const TRAIL_SIDES = 6;

/**
 * A card flip, 0 → 1: the front narrows to an edge, then the back opens out.
 * Returns how wide each side is drawn [front, back], each 0–1. Cleaner than a crossfade,
 * which shows both cards' text on top of each other halfway through.
 */
function flipSides(t) {
    return t < 0.5 ? [Math.cos(Math.PI * t), 0] : [0, -Math.cos(Math.PI * t)];
}

export function createUrgent(scene, chats) {
    const glowMap = glowTexture();
    const hostelCard = chats.cards.find((card) => card.place === 'hostel');
    const additive = (options) => new THREE.MeshBasicMaterial({
        transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, fog: false, ...options,
    });
    const glowSprite = (color) => new THREE.Sprite(new THREE.SpriteMaterial({
        map: glowMap, color, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, fog: false,
    }));

    // --- HOSTEL WINDOWS (one instanced mesh, 24 panes) ---
    const windows = new THREE.InstancedMesh(
        new THREE.PlaneGeometry(1.1, 1.4),
        new THREE.MeshBasicMaterial(),
        WINDOW_COLUMNS.length * WINDOW_FLOORS.length,
    );
    const matrix = new THREE.Matrix4();
    let pane = 0;
    for (const y of WINDOW_FLOORS) {
        for (const x of WINDOW_COLUMNS) {
            windows.setMatrixAt(pane, matrix.makeTranslation(x, y, -44.98));
            windows.setColorAt(pane++, GLASS_DAY);
        }
    }
    windows.name = 'hostel windows';
    scene.add(windows);
    windows.getMatrixAt(LIT_WINDOW, matrix);
    const litWindowAt = new THREE.Vector3().setFromMatrixPosition(matrix);
    const windowGlow = glowSprite(0xffb347);
    // 1.4 m out from the wall, so the glow is never cut by the wall when seen at an angle.
    windowGlow.position.copy(litWindowAt).add(new THREE.Vector3(0, 0, 1.4));
    windowGlow.scale.set(3.2, 3.2, 1);
    scene.add(windowGlow);

    // --- BEACON: the amber card (waiting, then accepted), its glow and a beam of light ---
    const beaconMaterial = (accepted) => new THREE.SpriteMaterial({
        map: urgentCardTexture({ accepted }), transparent: true, depthWrite: false, fog: false,
    });
    const beaconWaiting = new THREE.Sprite(beaconMaterial(false));
    const beaconAccepted = new THREE.Sprite(beaconMaterial(true));
    beaconWaiting.renderOrder = 4;
    beaconAccepted.renderOrder = 5;
    const beaconGlow = glowSprite(0xffa630);
    beaconGlow.renderOrder = 3;
    const beam = new THREE.Mesh(new THREE.CylinderGeometry(0.35, 0.9, 1, 16, 1, true), additive({ color: 0xffa630, side: THREE.DoubleSide }));
    scene.add(beaconWaiting, beaconAccepted, beaconGlow, beam);

    // --- PULSE RINGS on the ground around the hostel ---
    const rings = [0, 1].map(() => {
        const ring = new THREE.Mesh(new THREE.RingGeometry(0.97, 1, 160), additive({ color: 0xffa21f, side: THREE.DoubleSide }));
        ring.rotation.x = -Math.PI / 2;
        ring.position.set(RING_CENTRE.x, 0.06, RING_CENTRE.z);
        scene.add(ring);
        return ring;
    });

    // --- STUDENT MARKERS (instanced bodies and heads, a glow each) ---
    const bodies = new THREE.InstancedMesh(new THREE.CylinderGeometry(0.28, 0.42, 1.2, 12).translate(0, 0.6, 0), new THREE.MeshBasicMaterial(), MARKERS.length);
    const heads = new THREE.InstancedMesh(new THREE.SphereGeometry(0.3, 16, 12).translate(0, 1.55, 0), new THREE.MeshBasicMaterial(), MARKERS.length);
    bodies.name = 'students';
    scene.add(bodies, heads);
    const markers = MARKERS.map(([x, z], i) => {
        const halo = glowSprite(0xffb347);
        scene.add(halo);
        const start = new THREE.Vector3(x, 0, z);
        return { start, at: start.clone(), distance: Math.hypot(x - RING_CENTRE.x, z - RING_CENTRE.z), runner: i === 0, halo };
    });
    const runner = markers[0];

    // --- ORDER TRACKER over Aina: one picture per step, swapped as the order moves on ---
    const trackerMaps = URGENT.steps.map((_, step) => trackerTexture(step));
    const tracker = new THREE.Sprite(new THREE.SpriteMaterial({ map: trackerMaps[0], transparent: true, depthWrite: false, fog: false }));
    tracker.name = 'order tracker';
    tracker.renderOrder = 6;
    scene.add(tracker);

    // --- RUNNER PATH AND TRAIL (a tube revealed segment by segment) ---
    const runPath = new THREE.CatmullRomCurve3(RUN_PATH.map(([x, z]) => new THREE.Vector3(x, 0, z)), false, 'centripetal');
    const trailGeometry = new THREE.TubeGeometry(runPath, TRAIL_SEGMENTS, 0.2, TRAIL_SIDES, false);
    // The glow tube wraps the core, so its front faces lie in front of the core. Drawn after
    // the core, the glow added on top of the amber and turned it lemon yellow. So the core is
    // drawn last (renderOrder) and keeps its own amber; the glow shows only round its edge.
    const trail = new THREE.Mesh(trailGeometry, new THREE.MeshBasicMaterial({ color: 0xffb53d, fog: false, transparent: true }));
    const trailGlow = new THREE.Mesh(new THREE.TubeGeometry(runPath, TRAIL_SEGMENTS, 0.34, TRAIL_SIDES, false), additive({ color: 0xff8a12, opacity: 0.5 }));
    trailGlow.renderOrder = 1;
    trail.renderOrder = 2;
    trail.position.y = trailGlow.position.y = 0.05;
    scene.add(trail, trailGlow);

    const scale = new THREE.Vector3();
    const noTurn = new THREE.Quaternion();
    const colour = new THREE.Color();

    return {
        update(story, night) {
            const U = URGENT;

            // --- WINDOW ---
            const windowOn = smooth(local(story, ...U.windowOn));
            const glass = colour.copy(GLASS_DAY).lerp(GLASS_NIGHT, night);
            for (let i = 0; i < windows.count; i++) {
                windows.setColorAt(i, i === LIT_WINDOW ? glass.clone().lerp(WINDOW_LIT, windowOn) : glass);
            }
            windows.instanceColor.needsUpdate = true;
            windowGlow.material.opacity = 0.9 * windowOn;
            windowGlow.visible = windowOn > 0;

            // --- BEACON ---
            const turn = local(story, ...U.turnAmber);
            const amber = smooth(turn);
            const launch = smooth(local(story, ...U.launch));
            const acceptTurn = local(story, ...U.accept);
            const accepted = smooth(acceptTurn);
            const [goodsSide, amberSide] = flipSides(turn);
            const [waitingSide, acceptedSide] = flipSides(acceptTurn);

            // The daytime hostel card flips over to show the amber Urgent Request side.
            if (hostelCard) {
                hostelCard.card.scale.x *= Math.max(goodsSide, 0.001);
                hostelCard.card.visible = hostelCard.card.visible && goodsSide > 0;
                hostelCard.glow.material.opacity *= 1 - amber;
                hostelCard.tether.material.opacity *= 1 - amber;
            }
            const base = hostelCard ? hostelCard.card.position : new THREE.Vector3(RING_CENTRE.x, 15.6, RING_CENTRE.z);
            const width = THREE.MathUtils.lerp(4.2, 5.4, launch);
            const height = width / CARD_ASPECT;
            // Once Aina accepts, it flips again to its accepted side.
            for (const [sprite, side] of [[beaconWaiting, amberSide * waitingSide], [beaconAccepted, acceptedSide]]) {
                sprite.position.copy(base);
                sprite.position.y += BEACON_RISE * launch;
                sprite.scale.set(width * Math.max(side, 0.001), height, 1);
                sprite.material.opacity = 1;
                sprite.visible = side > 0;
            }
            const flash = bump(story, U.launch[1], 0.02);
            beaconGlow.position.copy(beaconWaiting.position);
            beaconGlow.scale.set(width * (2.6 + flash * 1.5), height * (3.2 + flash * 1.5), 1);
            beaconGlow.material.opacity = amber * (0.55 + 0.45 * flash);
            beaconGlow.visible = amber > 0;

            // Beam from the roof up to the card, strongest while it climbs and pulses.
            const beamTop = beaconWaiting.position.y - height / 2;
            beam.position.set(base.x, (HOSTEL_ROOF + beamTop) / 2, base.z);
            beam.scale.set(1, Math.max(beamTop - HOSTEL_ROOF, 0.01), 1);
            beam.material.opacity = amber * launch * (0.35 - 0.2 * accepted);
            beam.visible = beam.material.opacity > 0.001;

            // --- PULSE RINGS ---
            let reach = 0;
            rings.forEach((ring, k) => {
                const t = local(story, U.ring[0] + k * U.ringGap, U.ring[1] + k * U.ringGap);
                const radius = RING_MAX * (1 - (1 - t) * (1 - t)); // fast out, slowing down
                if (k === 0) reach = radius;
                ring.scale.set(Math.max(radius, 0.01), Math.max(radius, 0.01), 1);
                ring.material.opacity = (1 - t * t) * (k === 0 ? 1 : 0.55); // stays bright, fades at the end
                ring.visible = t > 0 && t < 1;
            });

            // --- MARKERS ---
            const othersDim = smooth(local(story, ...U.othersDim));
            const run = local(story, ...U.run);
            const walked = 0.5 * run + 0.5 * smooth(run); // eases in and out, never stalls
            if (run > 0) runPath.getPointAt(walked, runner.at);
            else runner.at.copy(runner.start);

            // Once Aina has arrived her glow settles, so the phone takes the spotlight.
            const arrived = smooth(local(story, U.run[1], U.run[1] + 0.05));

            markers.forEach((marker, i) => {
                const appear = smooth(local(story, U.markersIn[0] + i * 0.004, U.markersIn[1] + i * 0.004));
                const reached = smooth((reach - marker.distance) / 4);
                const lit = marker.runner ? reached * (1 - 0.5 * arrived) : reached * (1 - 0.85 * othersDim);
                const boost = marker.runner ? accepted * (1 - arrived) : 0;

                colour.copy(MARKER_DIM).lerp(AMBER, lit).lerp(AMBER_BRIGHT, boost);
                bodies.setColorAt(i, colour);
                heads.setColorAt(i, colour);
                scale.setScalar(Math.max(appear, 0.001));
                matrix.compose(marker.at, noTurn, scale);
                bodies.setMatrixAt(i, matrix);
                heads.setMatrixAt(i, matrix);

                // Kept small and high enough that the ground barely cuts the glow's lower edge.
                marker.halo.position.set(marker.at.x, 1.4, marker.at.z);
                marker.halo.scale.setScalar(2.4 + 1.2 * boost);
                marker.halo.material.opacity = appear * (0.7 * lit + 0.3 * boost);
                marker.halo.visible = marker.halo.material.opacity > 0.001;
            });
            for (const mesh of [bodies, heads]) {
                mesh.instanceMatrix.needsUpdate = true;
                mesh.instanceColor.needsUpdate = true;
            }

            // --- ORDER TRACKER: the latest step reached, with a small pop as each one ticks ---
            const step = Math.max(0, U.steps.findLastIndex((at) => story >= at));
            if (tracker.material.map !== trackerMaps[step]) tracker.material.map = trackerMaps[step];
            const tick = Math.max(...U.steps.slice(1).map((at) => bump(story, at + 0.004, 0.006)));
            const trackerWidth = 4.6 * (1 + 0.08 * tick);
            const trackerOpacity = smooth(local(story, ...U.trackerIn)) * (1 - smooth(local(story, ...U.trackerOut)));
            tracker.position.set(runner.at.x, 3.6, runner.at.z);
            tracker.scale.set(trackerWidth, trackerWidth / TRACKER_ASPECT, 1);
            tracker.material.opacity = trackerOpacity;
            tracker.visible = trackerOpacity > 0.001;

            // --- TRAIL: show only the tube segments Aina has walked ---
            const indices = Math.floor(walked * TRAIL_SEGMENTS) * TRAIL_SIDES * 6;
            for (const tube of [trail, trailGlow]) {
                tube.geometry.setDrawRange(0, indices);
                tube.visible = indices > 0;
            }
        },
    };
}
