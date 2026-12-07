import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { seededRandom } from './random.js';
import { glowTexture, signTexture, woodTexture } from './textures.js';

// The campus: the outdoor table the film opens on, the cafeteria, library, hostel, bus stop,
// roads, street lamps and trees. The phones are in chats.js (opening) and ending.js (handoff);
// the floating group chats in chats.js.
//
// Stage 6: the blockout boxes became low-poly models, built here from simple shapes (no
// model files to download). A Malaysian campus, not a generic one: an open-sided kafe under
// a zinc roof with plastic stools, a library under a tiled hip roof, a hostel block with
// concrete window hoods and water tanks on the roof, a bus shelter, rain trees and palms.
//
// Every piece that never moves is painted with a colour per vertex and merged into ONE mesh,
// so the whole campus costs one draw call (see createPainter). The things that change are
// separate: the signboards (they need a picture), the lamp bulbs and their glow (they light
// up at night, update()).

// --- LAYOUT ---
// Units are roughly metres, y is up. The table stands at the origin; the opening camera
// looks down at the phone lying on it, and the campus spreads out beyond it in -z.
export const TABLE_TOP = 0.76;

export const PLACES = {
    table:          new THREE.Vector3(0, 0, 0),
    openingPhone:   new THREE.Vector3(0, TABLE_TOP + 0.0045, 0), // lying flat, screen up
    busStop:        new THREE.Vector3(9, 0, -9),
    cafeteria:      new THREE.Vector3(-15, 0, -18),
    library:        new THREE.Vector3(15, 0, -24),
    hostel:         new THREE.Vector3(2, 0, -48),
    hostelEntrance: new THREE.Vector3(2, 0, -44.8),
    handoffPhone:   new THREE.Vector3(1.6, 1.15, -44.2), // held at chest height
};

// Heights other files rely on: the cards' tethers drop to these roofs (chats.js LANDING),
// the beacon's beam starts at the hostel roof (urgent.js), and the hostel's front face is at
// z -45, where urgent.js puts the 24 window panes. Keep them if a building changes.

// --- PAINT (Campus Bloom: cream walls, forest-green trim, terracotta and zinc roofs) ---
const PAINT = {
    sky:       '#dfe3e8',
    grass:     '#7f9b5c',
    asphalt:   '#5f6267',
    roadPaint: '#ebe5d3',
    paving:    '#cbc1ab',
    concrete:  '#c4bcac',
    wall:      '#f1e6cf',
    wallShade: '#e0d1b4',
    trim:      '#2f6b47',
    zinc:      '#9aa5aa',
    tile:      '#b3633e',
    tileDark:  '#8f4a2d',
    glass:     '#5c7b89',
    frosted:   '#a9bdb8',
    dark:      '#383733',
    wood:      '#8a5a33',
    steel:     '#6d7276',
    tank:      '#7b96a6',
    amber:     '#e8a33d',
    tableTop:  '#ece4d2',
    stools:    ['#c8553d', '#3d6fb0'], // the red and blue plastic stools of every kedai
    trunk:     '#6b4a2f',
    palmTrunk: '#8a7458',
    leaves:    ['#4e7a40', '#5a8848', '#43703a', '#689350'],
    fronds:    '#5d8c3d',
};

/** Builds the whole campus. Returns the scene, its two lights and update(night). */
export function buildScene() {
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(PAINT.sky);

    const lights = addLights(scene);
    addTable(scene);

    const painter = createPainter();
    const nightLights = [];
    paintGround(painter.paint);
    paintRoads(painter.paint);
    paintCafeteria(painter.paint, nightLights);
    paintLibrary(painter.paint);
    paintHostel(painter.paint);
    paintBusStop(painter.paint);
    paintStreetLamps(painter.paint, nightLights);
    paintTrees(painter.paint);

    const campus = painter.mesh(new THREE.MeshLambertMaterial({ vertexColors: true, flatShading: true }));
    campus.name = 'campus';
    scene.add(campus);

    addSigns(scene);
    const lamps = addNightLights(scene, nightLights);

    return { scene, lights, update: lamps.update };
}

// --- THE PAINTER ---
// paint(shape, colour, x, y, z, turn) puts a copy of a shape in place with every vertex
// painted one colour. mesh() merges all of them into a single mesh at the end.
// A building is drawn in its own frame (frame()), so its numbers read "1 m left of the
// door", not world coordinates.
function createPainter() {
    const parts = [];
    const place = new THREE.Object3D();
    const colour = new THREE.Color();

    function paint(shape, hex, x = 0, y = 0, z = 0, { rx = 0, ry = 0, rz = 0, frame = null } = {}) {
        const piece = shape.index ? shape.toNonIndexed() : shape.clone();
        for (const name of Object.keys(piece.attributes)) {
            if (name !== 'position' && name !== 'normal') piece.deleteAttribute(name); // uv not needed
        }
        place.position.set(x, y, z);
        place.rotation.set(rx, ry, rz);
        place.updateMatrix();
        piece.applyMatrix4(place.matrix);
        if (frame) piece.applyMatrix4(frame);

        colour.set(hex);
        const count = piece.attributes.position.count;
        const colours = new Float32Array(count * 3);
        for (let i = 0; i < count; i++) colours.set([colour.r, colour.g, colour.b], i * 3);
        piece.setAttribute('color', new THREE.BufferAttribute(colours, 3));
        parts.push(piece);
    }

    return {
        paint,
        mesh: (material) => new THREE.Mesh(mergeGeometries(parts), material),
    };
}

/** A paint() that works in a local frame: origin at (x, z) on the ground, turned and scaled. */
function frame(paint, x, z, { ry = 0, lean = 0, scale = 1 } = {}) {
    const matrix = new THREE.Matrix4().compose(
        new THREE.Vector3(x, 0, z),
        new THREE.Quaternion().setFromEuler(new THREE.Euler(0, ry, lean, 'YXZ')),
        new THREE.Vector3(scale, scale, scale),
    );
    return (shape, hex, lx = 0, ly = 0, lz = 0, turn = {}) => paint(shape, hex, lx, ly, lz, { ...turn, frame: matrix });
}

// Shape helpers. block() and pillar() stand on their base (y is the bottom), which is how
// buildings are measured; slab() is centred, for roofs that are tilted about their middle.
const block = (w, h, d) => new THREE.BoxGeometry(w, h, d).translate(0, h / 2, 0);
const slab = (w, h, d) => new THREE.BoxGeometry(w, h, d);
const pillar = (radius, h, sides = 8, topRadius = radius) => new THREE.CylinderGeometry(topRadius, radius, h, sides).translate(0, h / 2, 0);

/**
 * A triangle (the end of a pitched roof), `width` wide at the base and `rise` tall, in the
 * x-y plane, `depth` thick. Made from a three-sided cylinder (a triangular prism) stood on
 * its side and squashed to shape. (ExtrudeGeometry would do it too, but it brought 16 kB of
 * shape-cutting code into the bundle for these two triangles.)
 */
function gable(width, rise, depth) {
    // Three sides: corners at the top (0, 1) and bottom left/right (±0.866, -0.5).
    return new THREE.CylinderGeometry(1, 1, 1, 3)
        .rotateX(-Math.PI / 2)                          // corners now in x-y, thickness along z
        .translate(0, 0.5, 0)                           // base on y = 0, top at 1.5
        .scale(width / Math.sqrt(3), rise / 1.5, depth);
}

// --- LIGHTS (no shadows, by design) ---
// Colours and strengths change with the story in lighting.js; these are just the objects.
function addLights(scene) {
    const sky = new THREE.HemisphereLight(0xffffff, 0x9a9a9a, 2.2);
    scene.add(sky);

    const sun = new THREE.DirectionalLight(0xffffff, 2.0);
    sun.position.set(-20, 30, 20);
    scene.add(sun);

    return { sky, sun };
}

// --- GROUND ---
function paintGround(paint) {
    paint(new THREE.PlaneGeometry(220, 220), PAINT.grass, 0, 0, -30, { rx: -Math.PI / 2 });
}

// --- ROADS ---
// Each road is a flat strip: [centre x, centre z, width along x, length along z].
// They sit a few millimetres apart in height so crossings never flicker.
const ROADS = [
    { name: 'main road',    x: -6, z: -24.5, w: 4,  d: 43, y: 0.010 }, // table → hostel, the runner's road
    { name: 'cross road',   x: 1,  z: -12,   w: 42, d: 4,  y: 0.014 }, // past the bus stop
    { name: 'hostel drive', x: -1, z: -42,   w: 14, d: 3,  y: 0.018 }, // main road → hostel entrance
];

// Pavements beside the main road, broken where the other roads join: [x, from z, to z].
const PAVEMENTS = [
    [-8.7, -3, -10], [-8.7, -14, -46],
    [-3.3, -3, -10], [-3.3, -14, -40.5],
];

function paintRoads(paint) {
    for (const road of ROADS) {
        paint(new THREE.PlaneGeometry(road.w, road.d), PAINT.asphalt, road.x, road.y, road.z, { rx: -Math.PI / 2 });
    }

    // Dashed centre lines, left out where the roads cross.
    const dash = block(0.12, 0.004, 1.4);
    for (let z = -4.5; z > -45; z -= 3) {
        if (z < -9.5 && z > -14.5) continue;
        if (z < -40 && z > -44) continue;
        paint(dash, PAINT.roadPaint, -6, 0.010, z);
    }
    for (let x = -19; x < 22; x += 3) {
        if (x > -8.5 && x < -3.5) continue;
        paint(dash, PAINT.roadPaint, x, 0.014, -12, { ry: Math.PI / 2 });
    }

    for (const [x, fromZ, toZ] of PAVEMENTS) {
        paint(block(1.4, 0.04, fromZ - toZ), PAINT.paving, x, 0, (fromZ + toZ) / 2);
    }
}

// --- OUTDOOR TABLE ---
// A wooden picnic table with two benches, the kind students wait at between classes.
// The opening phone lies on its top (chats.js). It has its own textured planks, so it is
// not part of the merged campus.
function addTable(scene) {
    const table = new THREE.Group();
    table.name = 'table';
    const wood = new THREE.MeshLambertMaterial({ color: 0x7a5634 });
    const box = (w, h, d, x, y, z) => {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), wood);
        mesh.position.set(x, y, z);
        table.add(mesh);
    };

    // The top: planks on its upper face (BoxGeometry faces: +x, −x, +y, −y, +z, −z).
    const planks = new THREE.MeshLambertMaterial({ map: woodTexture() });
    const top = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.05, 0.8), [wood, wood, planks, wood, wood, wood]);
    top.position.set(0, TABLE_TOP - 0.025, 0);
    table.add(top);

    const legHeight = TABLE_TOP - 0.05;
    for (const x of [-0.6, 0.6]) {
        for (const z of [-0.3, 0.3]) box(0.06, legHeight, 0.06, x, legHeight / 2, z);
    }
    for (const z of [-0.62, 0.62]) {
        box(1.4, 0.05, 0.28, 0, 0.45, z); // bench seat
        for (const x of [-0.55, 0.55]) box(0.06, 0.425, 0.06, x, 0.2125, z);
    }

    table.position.copy(PLACES.table);
    scene.add(table);
}

// --- CAFETERIA: an open-sided kafe under a pitched zinc roof ---
// 8 m × 6 m, open to the south (the camera) and the east (the road, where Aina waits).
// Ridge along x at 4 m, eaves at 3.1 m. Three bulbs hang inside and light up at night.
function paintCafeteria(paint, nightLights) {
    const { x: cx, z: cz } = PLACES.cafeteria;
    const p = frame(paint, cx, cz);

    p(block(8.6, 0.2, 6.6), PAINT.concrete);                          // floor
    for (const x of [-4, -1.33, 1.33, 4]) {
        for (const z of [-3, 3]) p(block(0.26, 2.9, 0.26), PAINT.wall, x, 0.2, z);
    }
    p(block(8.2, 2.9, 0.2), PAINT.wallShade, 0, 0.2, -3);             // back wall (kitchen)
    p(block(0.2, 1.0, 5.8), PAINT.wall, -4, 0.2, 0);                  // low wall, west side
    p(block(5, 1.0, 0.7), PAINT.trim, 0, 0.2, -2.4);                  // serving counter
    p(block(5.2, 0.06, 0.8), PAINT.concrete, 0, 1.2, -2.4);
    for (const z of [-3, 3]) p(block(8.6, 0.2, 0.2), PAINT.trim, 0, 2.9, z); // eave beams

    // Roof: two zinc slopes meeting at the ridge, green triangles closing each end.
    const rise = 0.9;
    const run = 3.5;
    const slope = Math.atan2(rise, run);
    const length = Math.hypot(rise, run);
    p(slab(9.2, 0.08, length), PAINT.zinc, 0, 3.1 + rise / 2, run / 2, { rx: slope });
    p(slab(9.2, 0.08, length), PAINT.zinc, 0, 3.1 + rise / 2, -run / 2, { rx: -slope });
    p(slab(9.3, 0.12, 0.3), PAINT.steel, 0, 4.0, 0);                  // ridge cap
    for (const x of [-4.3, 4.3]) p(gable(run * 2, rise, 0.08), PAINT.trim, x, 3.1, 0, { ry: Math.PI / 2 });

    // Six tables, each with four plastic stools.
    const random = seededRandom(19);
    for (const x of [-2.6, 0, 2.6]) {
        for (const z of [-0.6, 1.5]) {
            p(block(0.1, 0.72, 0.1), PAINT.steel, x, 0.2, z);
            p(block(1.2, 0.05, 0.75), PAINT.tableTop, x, 0.92, z);
            for (const [sx, sz] of [[-0.42, -0.55], [0.42, -0.55], [-0.42, 0.55], [0.42, 0.55]]) {
                const stool = PAINT.stools[random() < 0.5 ? 0 : 1];
                p(pillar(0.17, 0.45, 8, 0.15), stool, x + sx, 0.2, z + sz);
            }
        }
    }

    for (const x of [-2.6, 0, 2.6]) {
        p(block(0.015, 0.25, 0.015), PAINT.dark, x, 2.9, 0.4);         // cord from the roof
        nightLights.push(new THREE.Vector3(cx + x, 2.8, cz + 0.4));
    }
}

// --- LIBRARY: a podium, a cream hall with tall windows, a tiled hip roof ---
// 8 m × 8 m; the tiled roof peaks at 8 m. The entrance faces south, toward the camera.
function paintLibrary(paint) {
    const p = frame(paint, PLACES.library.x, PLACES.library.z);

    p(block(9.4, 0.6, 9.4), PAINT.concrete);                          // podium
    p(block(4, 0.4, 0.4), PAINT.concrete, 0, 0, 4.9);                 // two steps up to it
    p(block(4, 0.2, 0.4), PAINT.concrete, 0, 0, 5.3);
    p(block(8, 5.6, 8), PAINT.wall, 0, 0.6, 0);                       // the hall

    // Front: tall windows either side of the door, a glass panel above the door.
    for (const x of [-3, -1.6, 1.6, 3]) p(block(0.9, 4.2, 0.06), PAINT.glass, x, 1.0, 4.02);
    p(block(1.6, 2.4, 0.06), PAINT.dark, 0, 0.6, 4.02);
    p(block(1.6, 1.4, 0.06), PAINT.glass, 0, 3.4, 4.02);
    // Sides: two long bands of windows.
    for (const x of [-4.02, 4.02]) {
        for (const y of [1.9, 4.0]) p(block(0.06, 1.0, 6.4), PAINT.glass, x, y, 0);
    }

    // Portico: four round columns under a flat green canopy.
    for (const x of [-2.7, -0.9, 0.9, 2.7]) p(pillar(0.2, 4.6, 10, 0.18), PAINT.wall, x, 0.6, 4.45);
    p(block(6.6, 0.3, 1.4), PAINT.trim, 0, 5.2, 4.6);

    // Roof: a green eave, then four tiled slopes up to a small crown.
    p(block(9.2, 0.3, 9.2), PAINT.trim, 0, 6.2, 0);
    p(new THREE.CylinderGeometry(1.0, 6.2, 1.3, 4, 1).translate(0, 0.65, 0), PAINT.tile, 0, 6.5, 0, { ry: Math.PI / 4 });
    p(block(1.5, 0.2, 1.5), PAINT.tileDark, 0, 7.8, 0);
}

// --- HOSTEL: Blok B, four floors of rooms, a stair tower and water tanks on the roof ---
// 14 m wide, 12 m tall, 6 m deep; the front face is at world z -45 (urgent.js puts the
// 24 window panes there and lights one of them). Pane centres, in this frame:
const HOSTEL_PANE_X = [-6, -3.6, -1.2, 1.2, 3.6, 6];
const HOSTEL_PANE_Y = [2.2, 5.0, 7.8, 10.6];

function paintHostel(paint) {
    const p = frame(paint, PLACES.hostel.x, PLACES.hostel.z);
    const front = 3; // local z of the front face

    p(block(14, 12, 6), PAINT.wall);
    p(block(2.4, 13.6, 3.2), PAINT.wallShade, -8.2, 0, 0);            // stair tower, west end
    p(block(0.5, 11, 0.06), PAINT.glass, -8.2, 1.2, 1.62);            // its tall slit window

    // Front: corner pilasters, a green band at each floor, a sill under and a concrete
    // hood over every window (the rain hood every Malaysian block has).
    for (const x of [-7, 7]) p(block(0.45, 12.2, 0.3), PAINT.trim, x, 0, front);
    for (const y of [3.45, 6.25, 9.05]) p(block(14, 0.22, 0.24), PAINT.trim, 0, y, front + 0.12);
    for (const y of HOSTEL_PANE_Y) {
        for (const x of HOSTEL_PANE_X) {
            p(block(1.3, 0.08, 0.16), PAINT.concrete, x, y - 0.78, front + 0.08);
            p(block(1.45, 0.07, 0.42), PAINT.concrete, x, y + 0.76, front + 0.21);
        }
    }

    // Parapet round the flat roof, two water tanks on steel stands.
    p(block(14.2, 0.7, 0.2), PAINT.trim, 0, 12, front);
    p(block(14.2, 0.7, 0.2), PAINT.trim, 0, 12, -front);
    for (const x of [-7, 7]) p(block(0.2, 0.7, 6), PAINT.trim, x, 12, 0);
    for (const x of [-3, 4]) {
        p(block(1.6, 0.8, 1.6), PAINT.steel, x, 12, -1);
        p(pillar(0.75, 1.3, 12), PAINT.tank, x, 12.8, -1);
    }

    // Entrance (world x 2): a door, a green canopy over it, paving out to the drive.
    p(block(1.2, 2.35, 0.04), PAINT.dark, 0, 0, front + 0.02);
    p(block(1.45, 0.12, 0.06), PAINT.trim, 0, 2.35, front + 0.03);
    p(block(3.0, 0.14, 1.8), PAINT.trim, 0, 2.95, front + 0.9);
    p(block(15, 0.025, 1.5), PAINT.paving, 0, 0, front + 0.75);
}

// --- BUS STOP: a shelter facing the cross road, with a bench and a round sign ---
// The roof is at 2.6 m (chats.js drops the transport card's tether to it).
function paintBusStop(paint) {
    const p = frame(paint, PLACES.busStop.x, PLACES.busStop.z);

    p(block(4, 0.06, 2.2), PAINT.paving);
    for (const x of [-1.45, 1.45]) {
        for (const z of [-0.6, 0.6]) p(block(0.1, 2.5, 0.1), PAINT.steel, x, 0, z);
    }
    p(block(3.3, 0.12, 1.7), PAINT.trim, 0, 2.5, 0);                  // roof
    p(block(3.0, 1.3, 0.05), PAINT.frosted, 0, 0.75, 0.6);            // back panel (faces the table)
    p(block(2.6, 0.07, 0.42), PAINT.wood, 0, 0.45, 0.3);              // bench
    for (const x of [-1.1, 1.1]) p(block(0.06, 0.45, 0.35), PAINT.steel, x, 0, 0.3);

    // Sign on a pole at the kerb, facing the road.
    p(pillar(0.05, 2.7, 6), PAINT.steel, 1.9, 0, -0.75);
    p(new THREE.CylinderGeometry(0.36, 0.36, 0.03, 18), PAINT.dark, 1.9, 2.4, -0.74, { rx: Math.PI / 2 });
    p(new THREE.CylinderGeometry(0.3, 0.3, 0.04, 18), PAINT.amber, 1.9, 2.4, -0.77, { rx: Math.PI / 2 });
}

// --- STREET LAMPS along the main road and the cross road ---
// [x, z, which way the arm reaches: radians about y, 0 = toward +x, π/2 = toward -z, π = -x].
// Only on the far side of each road from the camera: the camera follows Aina down the east
// side of the main road, and lamps there stood in the middle of the 0.70–0.84 shots. None
// stands between z -14 and -22 either, where Aina waits beside the kafe.
const STREET_LAMPS = [
    [-9.0, -6, 0], [-9.0, -25, 0], [-9.0, -33.5, 0], [-9.0, -42, 0],
    [-23, -14.4, -Math.PI / 2], [5, -14.4, -Math.PI / 2], [18, -14.4, -Math.PI / 2],
];
const LAMP_HEIGHT = 4.4;
const LAMP_REACH = 0.95;

function paintStreetLamps(paint, nightLights) {
    for (const [x, z, reach] of STREET_LAMPS) {
        const p = frame(paint, x, z, { ry: reach }); // +x in this frame is where the arm points
        p(pillar(0.09, LAMP_HEIGHT, 6, 0.06), PAINT.steel);
        p(block(LAMP_REACH, 0.07, 0.07), PAINT.steel, LAMP_REACH / 2, LAMP_HEIGHT - 0.1, 0);
        p(block(0.5, 0.1, 0.22), PAINT.dark, LAMP_REACH, LAMP_HEIGHT - 0.14, 0);
        nightLights.push(new THREE.Vector3(x + Math.cos(reach) * LAMP_REACH, LAMP_HEIGHT - 0.22, z - Math.sin(reach) * LAMP_REACH));
    }
}

// --- TREES: rain trees with wide flat crowns, and a few coconut palms ---
const TREE_COUNT = 70;
const PALM_SHARE = 0.3;

// Areas trees must not grow in: [minX, maxX, minZ, maxZ], with a margin added.
const NO_TREES = [
    [-4, 7, -3, 14],      // the opening shot around the table
    [-20, -10, -22, -14], // cafeteria
    [10, 20, -30, -18],   // library and its steps
    [-8, 10, -52, -39],   // hostel, its stair tower and forecourt
    [6, 12, -11, -7],     // bus stop
    ...ROADS.map((r) => [r.x - r.w / 2, r.x + r.w / 2, r.z - r.d / 2, r.z + r.d / 2]),
];

function paintTrees(paint) {
    const random = seededRandom(650); // same trees on every load
    const crown = new THREE.IcosahedronGeometry(1, 1);
    const leafColour = new THREE.Color();

    let placed = 0;
    for (let tries = 0; placed < TREE_COUNT && tries < 5000; tries++) {
        const x = -38 + random() * 76;
        const z = -62 + random() * 70;
        if (NO_TREES.some(([x1, x2, z1, z2]) => x > x1 - 1.5 && x < x2 + 1.5 && z > z1 - 1.5 && z < z2 + 1.5)) {
            continue;
        }
        placed++;

        const size = 0.75 + random() * 0.6;
        const spin = random() * Math.PI * 2;
        // Each tree a slightly different green, so the canopy is not one flat colour.
        leafColour.set(PAINT.leaves[Math.floor(random() * PAINT.leaves.length)]).offsetHSL(0, 0, (random() - 0.5) * 0.06);
        const leaves = `#${leafColour.getHexString()}`;

        if (random() < PALM_SHARE) {
            // Coconut palm: a thin leaning trunk and seven drooping fronds.
            const p = frame(paint, x, z, { ry: spin, lean: 0.06 + random() * 0.1, scale: size });
            p(pillar(0.16, 4.4, 6, 0.1), PAINT.palmTrunk);
            p(new THREE.IcosahedronGeometry(0.28, 0), PAINT.trunk, 0, 4.4, 0);
            for (let i = 0; i < 7; i++) {
                const frond = new THREE.ConeGeometry(0.32, 2.3, 3).translate(0, 1.15, 0).scale(1, 1, 0.35);
                p(frond, PAINT.fronds, 0, 4.4, 0, { ry: (i / 7) * Math.PI * 2, rz: -(Math.PI / 2 + 0.35 + random() * 0.25) });
            }
        } else {
            // Rain tree: a short trunk and a wide, flat crown made of two leafy blobs.
            const p = frame(paint, x, z, { ry: spin, scale: size });
            p(pillar(0.2, 2.0, 6, 0.13), PAINT.trunk);
            p(crown.clone().scale(1.8, 0.85, 1.6), leaves, 0, 2.6, 0);
            p(crown.clone().scale(1.1, 0.7, 1.0), leaves, 0.9, 3.1, 0.3);
        }
    }
}

// --- SIGNBOARDS (each needs its own painted picture, so they are separate meshes) ---
// size: [width, height] in metres; the picture is painted at the same shape, so the
// letters are never stretched.
const SIGNS = [
    // Hung from the kafe's front eave beam.
    { title: 'KAFE SISWA', subtitle: 'BUKA 7 PAGI – 11 MALAM', size: [3.4, 0.85], at: [-15, 2.47, -14.86] },
    // Standing on the front edge of the library's portico canopy (under the eave it was hidden).
    { title: 'PERPUSTAKAAN', subtitle: '', size: [4.4, 0.55], at: [15, 5.775, -18.68] },
    // Standing on the front edge of the hostel's entrance canopy.
    { title: 'BLOK B', subtitle: 'KOLEJ KEDIAMAN SISWA', size: [2.4, 0.6], at: [2, 3.38, -43.18] },
];

function addSigns(scene) {
    for (const sign of SIGNS) {
        const [width, height] = sign.size;
        const texture = signTexture({ title: sign.title, subtitle: sign.subtitle, height: Math.round(1024 * height / width) });
        const board = new THREE.Mesh(
            new THREE.PlaneGeometry(width, height),
            new THREE.MeshLambertMaterial({ map: texture }),
        );
        board.name = `sign ${sign.title}`;
        board.position.set(...sign.at);
        scene.add(board);
    }
}

// --- NIGHT LIGHTS: the street lamps and the kafe's bulbs ---
// The bulbs are grey by day and warm at night; a soft glow (one Points object, so all of
// them cost one draw call) fades in with the night.
const BULB_DAY = new THREE.Color('#8b877d');
const BULB_NIGHT = new THREE.Color('#ffe2a6');

function addNightLights(scene, positions) {
    const bulbMaterial = new THREE.MeshBasicMaterial({ color: BULB_DAY.clone() });
    const bulbs = new THREE.InstancedMesh(new THREE.SphereGeometry(0.11, 8, 6), bulbMaterial, positions.length);
    const matrix = new THREE.Matrix4();
    positions.forEach((at, i) => bulbs.setMatrixAt(i, matrix.makeTranslation(at.x, at.y, at.z)));
    bulbs.name = 'lamp bulbs';
    scene.add(bulbs);

    const glowGeometry = new THREE.BufferGeometry().setFromPoints(positions);
    const glow = new THREE.Points(glowGeometry, new THREE.PointsMaterial({
        map: glowTexture(), color: 0xffd394, size: 2.6, sizeAttenuation: true,
        transparent: true, opacity: 0, depthWrite: false, blending: THREE.AdditiveBlending, fog: false,
    }));
    glow.name = 'lamp glow';
    scene.add(glow);

    return {
        /** night: 0 by day, 1 at night (lighting.js nightAmount). */
        update(night) {
            bulbMaterial.color.lerpColors(BULB_DAY, BULB_NIGHT, night);
            glow.material.opacity = 0.65 * night;
            glow.visible = night > 0;
        },
    };
}
