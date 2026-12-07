import * as THREE from 'three';
import { PLACES } from './scene.js';
import { addScreen, createPhone } from './phone.js';
import { seededRandom } from './random.js';
import {
    CARD_ASPECT, PHONE_HEADER_PX, PHONE_SCREEN_PX,
    cardTexture, chatAtlas, glowTexture, phoneChatTexture, phoneHeaderTexture,
} from './textures.js';
import { CHAT_FLOW, POST_FLIGHT, bump, local, smooth } from './timeline.js';

// Acts 1–2, problem (a) of the problem statement: services are buried in group chats.
//
//   Opening   a phone lies on a table; its group chat floods with noise until the buyer's
//             own question ("Ada food runner tak sekarang?") is pushed off the screen,
//             unanswered.
//   Pull back four group chats float over the campus, each streaming its own chatter.
//             The useful posts are in there, but scattered and moving.
//   Solution  the four useful posts light up, lift out, turn into SoSmart cards, gather in
//             one row ("Now in one place.") and settle over their buildings, while the
//             chatter fades away.
//
// Everything is worked out from story progress alone in update(), never from a timer,
// so scrolling backwards rebuilds exactly the earlier picture.

// --- THE PHONE ON THE TABLE ---
// Malay, as these groups really are. Names are made up; outsiders' numbers are masked.
const PHONE_GROUP = { name: 'UiTM Jual Beli', members: '2,314 members, 148 online', clock: '16:41' };
const QUESTION = 'question'; // the buyer's own message, the one that gets buried

const PHONE_CHAT = [
    { system: true, text: 'Today' },
    { from: 'Hakim', text: 'Up! Bundle murah, RM5 je', time: '16:30' },
    { from: 'Nadia', text: 'Bilik sewa Seksyen 7, RM250 sebulan', time: '16:32' },
    { from: 'Iqbal', text: 'Kelas tambahan Kalkulus Sabtu ni', time: '16:34' },
    { from: 'Liyana', text: 'Selamat petang semua!', time: '16:36' },
    { from: 'Amirul', text: 'Sesiapa jumpa kad matrik dekat library?', time: '16:38' },
    { from: 'Zul', text: 'Admin, boleh pin post saya?', time: '16:40' },
    { id: QUESTION, mine: true, text: 'Ada food runner tak sekarang? Urgent', time: '16:41' },
    { from: 'Syaz', text: 'Jom futsal Khamis, 2 slot lagi', time: '16:41' },
    { from: '+60 11-•••• 0192', outsider: true, text: 'Pinjaman segera! Tanpa dokumen, terus lulus', time: '16:42' },
    { from: 'Wani', text: 'Ada sesiapa ada charger type C?', time: '16:42' },
    { from: 'Haziq', text: 'Up', time: '16:42' },
    { from: 'Aiman', text: 'Jual kipas meja RM20, nego', time: '16:43' },
    { system: true, text: '+60 13-•••• 7781 joined the group' },
    { from: '+60 13-•••• 7781', outsider: true, text: 'Kerja part time RM300 sehari! Klik link', time: '16:44' },
    { from: 'Qistina', text: 'Tudung bawal RM10, 3 warna', time: '16:45' },
    { from: 'Hakim', text: 'Up!!', time: '16:45' },
    { from: 'Danial', text: 'Nak share Grab ke Shah Alam?', time: '16:46' },
    { from: 'Hana', text: 'Siapa ada nota CSP650?', time: '16:47' },
    { from: 'Irfan', text: 'PM', time: '16:48' },
    { from: 'Syaz', text: 'Futsal 1 slot lagi!', time: '16:48' },
    { from: 'Nadia', text: 'Up', time: '16:49' },
    { from: 'Wani', text: 'Dah jumpa, terima kasih', time: '16:49' },
    { from: 'Aiman', text: 'Kipas dah sold', time: '16:50' },
    { from: 'Qistina', text: 'Restock esok!', time: '16:50' },
];
const HEADER_SHARE = PHONE_HEADER_PX / PHONE_SCREEN_PX.height; // the top of the screen the header takes
const CHAT_WINDOW_PX = PHONE_SCREEN_PX.height - PHONE_HEADER_PX;

// --- THE FLOATING GROUP CHATS ---
// x / z = where each chat floats (centre of its column); popY = how high its useful post
// stands when the chats stop. Listed far to near, so the nearer ones are drawn on top.
const GROUPS = [
    { name: 'UiTM Jual Beli',     members: '2,314 members', x: -2.1, z: -9.0, popY: 4.6 },
    { name: 'Print & Services',   members: '947 members',   x: 2.1,  z: -8.0, popY: 6.0 },
    { name: 'Food Runner Kampus', members: '1,862 members', x: -6.2, z: -7.0, popY: 5.4 },
    { name: 'Tumpang UiTM',       members: '1,205 members', x: 6.2,  z: -6.5, popY: 5.0 },
];
const COLUMN_WIDTH = 2.9;  // metres; bubbles line up on its left edge, like a chat
const COLUMN_BOTTOM = 1.0; // a chat is seen between these heights, fading out at both ends
const COLUMN_TOP = 8.8;
const FADE = 1.1;
const PX_PER_METRE = 155;  // atlas pixels per metre of floating chat
const GAP = 0.2;           // metres between bubbles
const NOISE_PER_CHAT = 11;

// The chatter, shared by the four chats in a different order each.
const NOISE = [
    { from: 'Hakim', text: 'Up! Bundle murah, RM5 je', time: '16:30' },
    { from: 'Syaz', text: 'Jom futsal Khamis, 2 slot lagi', time: '16:41' },
    { from: '+60 11-•••• 0192', outsider: true, text: 'Pinjaman segera! Tanpa dokumen', time: '16:42' },
    { from: 'Amirul', text: 'Sesiapa jumpa kad matrik dekat library?', time: '16:38' },
    { from: 'Nadia', text: 'Bilik sewa Seksyen 7, RM250', time: '16:32' },
    { from: 'Iqbal', text: 'Kelas tambahan Kalkulus Sabtu ni', time: '16:34' },
    { from: 'Wani', text: 'Ada sesiapa ada charger type C?', time: '16:42' },
    { from: 'Haziq', text: 'Up', time: '16:42' },
    { from: 'Aiman', text: 'Jual kipas meja RM20, nego', time: '16:43' },
    { from: 'Liyana', text: 'Selamat petang semua!', time: '16:36' },
    { from: 'Danial', text: 'Nak share Grab ke Shah Alam?', time: '16:46' },
    { from: '+60 13-•••• 7781', outsider: true, text: 'Kerja part time RM300 sehari!', time: '16:44' },
    { from: 'Qistina', text: 'Tudung bawal RM10, 3 warna', time: '16:45' },
    { from: 'Zul', text: 'Admin, boleh pin post saya?', time: '16:40' },
    { from: 'Hana', text: 'Siapa ada nota CSP650?', time: '16:47' },
    { from: 'Irfan', text: 'PM', time: '16:48' },
];

// --- THE FOUR USEFUL POSTS AND THE CARDS THEY BECOME ---
// group = which chat it is buried in; order = when it lights up (0 first);
// slot = its place in the row of cards, left to right.
const STORIES = [
    {
        order: 0, group: 'Food Runner Kampus', slot: 0, place: 'cafeteria',
        post: { from: 'Aina', text: 'Food runner ke cafe, RM2 sekali jalan. PM!', time: '16:12' },
        card: { category: 'Food', title: 'Food runner', seller: 'Aina', rating: '4.9', price: 'RM2 / trip' },
    },
    {
        order: 1, group: 'Print & Services', slot: 2, place: 'library',
        post: { from: 'Mei Ling', text: 'Print & bind murah, dekat library', time: '15:47' },
        card: { category: 'Printing', title: 'Print & bind', seller: 'Mei Ling', rating: '4.8', price: 'RM0.10 / page' },
    },
    {
        order: 2, group: 'UiTM Jual Beli', slot: 1, place: 'hostel',
        post: { from: 'Danish', text: 'Jual buku terpakai CSP & MAT, murah', time: '14:05' },
        card: { category: 'Goods', title: 'Used textbooks', seller: 'Danish', rating: '4.7', price: 'from RM15' },
    },
    {
        order: 3, group: 'Tumpang UiTM', slot: 3, place: 'busStop',
        post: { from: 'Farah', text: 'Tumpang ke KL Jumaat, RM25 seorang', time: '13:30' },
        card: { category: 'Transport', title: 'Ride to KL', seller: 'Farah', rating: '4.6', price: 'RM25 / seat' },
    },
];

// --- WHERE THE CARDS GO ---
// The row where the cards gather ("Now in one place."), left to right.
const GATHER_X = [-4.2, -1.4, 1.4, 4.2];
const GATHER_Y = 7.4;
const GATHER_Z = -1.5;

// Card centre height above each place, and the roof the tether line drops to.
const LANDING = {
    cafeteria: { y: 7.4,  roof: 4 },
    busStop:   { y: 5.9,  roof: 2.72 },
    library:   { y: 11.4, roof: 8 },
    hostel:    { y: 15.6, roof: 12 },
};

// Card width in metres: in the row, and once landed (bigger so it reads from far away).
const GATHER_WIDTH = 2.6;
const LANDED_WIDTH = 4.2;

// Bobbing follows the scroll: this many up-and-downs over the whole story.
const BOB_WAVES = 18;

/** How far (metres) the floating chats have scrolled: steady, then easing to a stop. */
function chatTravel(story) {
    const { speed, slowFrom: a, stopAt: b } = CHAT_FLOW;
    if (story <= a) return speed * story;
    const t = Math.min(story, b) - a;
    return speed * (a + t - (t * t) / (2 * (b - a)));
}

// The glow behind a post when it is picked out of the noise, and behind a finished card.
const FOUND_GLOW = new THREE.Color(0x5fd08a);
const CARD_GLOW = new THREE.Color(0xfff1c9);

/**
 * A card flip, 0 → 1: the front narrows to an edge, then the back opens out.
 * Returns how wide each side is drawn [front, back], each 0–1 (same as in urgent.js).
 */
function flipSides(t) {
    return t < 0.5 ? [Math.cos(Math.PI * t), 0] : [0, -Math.cos(Math.PI * t)];
}

/** 0 … count−1 in a random order (Fisher–Yates), the same order on every load. */
function shuffled(count, random) {
    const list = [...Array(count).keys()];
    for (let i = count - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [list[i], list[j]] = [list[j], list[i]];
    }
    return list;
}

/** 0–1: how visible a bubble is at this height (it fades in at the bottom, out at the top). */
function inColumn(bottom, height) {
    return smooth(local(bottom, COLUMN_BOTTOM, COLUMN_BOTTOM + FADE))
        * (1 - smooth(local(bottom + height, COLUMN_TOP - FADE, COLUMN_TOP)));
}

export function createChats(scene) {
    const phoneChat = createOpeningPhone(scene);
    const atlas = chatAtlas([
        ...NOISE.map((message, i) => ({ id: `noise-${i}`, message })),
        ...STORIES.map((story) => ({ id: `post-${story.order}`, message: story.post })),
        ...GROUPS.map((group) => ({ id: `group-${group.name}`, group })),
    ]);
    const chatter = createChatter(scene, atlas);
    const glowMap = glowTexture();
    const stories = STORIES
        .map((spec) => createStory(scene, spec, atlas, glowMap))
        .sort((a, b) => a.order - b.order);

    return {
        /** The four story cards, in pop order, for later acts (urgent.js turns one amber). */
        cards: stories,

        /** night (0–1) dims the daytime cards so the amber Urgent Request stands out. */
        update(story, night = 0) {
            phoneChat.update(story);
            chatter.update(story);
            for (const item of stories) updateStory(item, story, night);
        },
    };
}

// --- THE OPENING PHONE ---
function createOpeningPhone(scene) {
    const chat = phoneChatTexture(PHONE_CHAT);
    const phone = createPhone('opening phone');
    addScreen(phone, phoneHeaderTexture(PHONE_GROUP), 0, HEADER_SHARE);
    addScreen(phone, chat.texture, HEADER_SHARE, 1);
    phone.rotation.x = -Math.PI / 2; // flat on its back, top end pointing away from the camera

    const lying = new THREE.Group();
    lying.position.copy(PLACES.openingPhone);
    lying.rotation.y = 0.1; // put down casually, not squared up
    lying.add(phone);
    scene.add(lying);

    // The screen shows a window CHAT_WINDOW_PX tall into the tall chat picture. At the
    // start the buyer's question is just above the bottom of the screen; the window then
    // slides down the chat, so newer messages push it up and off the top.
    const texture = chat.texture;
    texture.repeat.y = CHAT_WINDOW_PX / chat.height;
    const firstTop = chat.marks[QUESTION].bottom + 28 - CHAT_WINDOW_PX;
    const lastTop = chat.height - CHAT_WINDOW_PX;

    return {
        update(story) {
            const slid = CHAT_FLOW.phonePxPerStory * Math.min(story, CHAT_FLOW.phoneUntil);
            const top = THREE.MathUtils.clamp(firstTop + slid, 0, lastTop);
            texture.offset.y = 1 - texture.repeat.y - top / chat.height; // texture v runs up
        },
    };
}

// --- THE CHATTER: every noise bubble and group name as one mesh ---
function createChatter(scene, atlas) {
    const quads = [];
    GROUPS.forEach((group, g) => {
        const left = group.x - COLUMN_WIDTH / 2;
        const story = STORIES.find((s) => s.group === group.name);
        const storyCell = atlas.cells.get(`post-${story.order}`);

        // This chat's noise, newest last, stacked downwards from its useful post.
        const pool = shuffled(NOISE.length, seededRandom(30 + g)).slice(0, NOISE_PER_CHAT);
        let below = 0; // distance from the post's bottom edge down to this bubble's bottom edge
        const noise = pool.map((index) => {
            const cell = atlas.cells.get(`noise-${index}`);
            const w = cell.w / PX_PER_METRE;
            const h = cell.h / PX_PER_METRE;
            below += GAP + h;
            return quads.push({ cell, w, h, x: left + w / 2, z: group.z, group: g, offset: -below, popY: group.popY }) - 1;
        });

        // The loop: when a bubble leaves the top it comes back in at the bottom, unseen.
        const tallest = Math.max(...noise.map((i) => quads[i].h));
        const loop = Math.max(below + GAP + storyCell.h / PX_PER_METRE, COLUMN_TOP - COLUMN_BOTTOM + tallest + 0.2);
        for (const i of noise) Object.assign(quads[i], { loop, lowest: COLUMN_BOTTOM - tallest });

        // The group's name pill, fixed above its column.
        const header = atlas.cells.get(`group-${group.name}`);
        const hw = header.w / PX_PER_METRE;
        const hh = header.h / PX_PER_METRE;
        quads.push({ cell: header, w: hw, h: hh, x: left + hw / 2, z: group.z, group: g, header: true, fixedBottom: COLUMN_TOP + 0.3 });
    });

    const geometry = new THREE.BufferGeometry();
    const positions = new Float32Array(quads.length * 12);
    const uvs = new Float32Array(quads.length * 8);
    const colours = new Float32Array(quads.length * 16).fill(1);
    const indices = [];
    quads.forEach(({ cell }, q) => {
        uvs.set([cell.u0, cell.v1, cell.u1, cell.v1, cell.u0, cell.v0, cell.u1, cell.v0], q * 8); // TL TR BL BR
        const v = q * 4;
        indices.push(v + 2, v + 3, v, v + 3, v + 1, v);
    });
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.BufferAttribute(uvs, 2));
    geometry.setAttribute('color', new THREE.BufferAttribute(colours, 4)); // 4 = with alpha, for fading
    geometry.setIndex(indices);

    const mesh = new THREE.Mesh(geometry, new THREE.MeshBasicMaterial({
        map: atlas.texture,
        vertexColors: true,
        transparent: true,
        depthWrite: false,
        side: THREE.DoubleSide,
        fog: false, // "digital": crisp through the haze, like the cards
    }));
    mesh.name = 'group chats';
    mesh.frustumCulled = false; // the bubbles move every frame, so saved bounds would go stale
    scene.add(mesh);

    const travelAtStop = chatTravel(CHAT_FLOW.stopAt);

    return {
        update(story) {
            const { fadeOut, fadeStagger } = CHAT_FLOW;
            const fades = GROUPS.map((_, g) => 1 - smooth(local(story, fadeOut[0] + g * fadeStagger, fadeOut[1] + g * fadeStagger)));
            mesh.visible = fades.some((fade) => fade > 0);
            if (!mesh.visible) return;

            const climbed = travelAtStop - chatTravel(story); // how far below its stop the content still is
            quads.forEach((quad, q) => {
                let bottom;
                let alpha = fades[quad.group];
                if (quad.header) {
                    bottom = quad.fixedBottom;
                } else {
                    const unwrapped = quad.popY - climbed + quad.offset;
                    bottom = quad.lowest + THREE.MathUtils.euclideanModulo(unwrapped - quad.lowest, quad.loop);
                    alpha *= inColumn(bottom, quad.h);
                }
                const x0 = quad.x - quad.w / 2;
                const x1 = quad.x + quad.w / 2;
                positions.set([
                    x0, bottom + quad.h, quad.z, x1, bottom + quad.h, quad.z,
                    x0, bottom, quad.z, x1, bottom, quad.z,
                ], q * 12);
                for (let corner = 0; corner < 4; corner++) colours[q * 16 + corner * 4 + 3] = alpha;
            });
            geometry.attributes.position.needsUpdate = true;
            geometry.attributes.color.needsUpdate = true;
        },
    };
}

// --- ONE USEFUL POST: PATHS AND PIECES ---
function createStory(scene, spec, atlas, glowMap) {
    const { card } = spec;
    const group = GROUPS.find((g) => g.name === spec.group);
    const cell = atlas.cells.get(`post-${spec.order}`);
    const w = cell.w / PX_PER_METRE;
    const h = cell.h / PX_PER_METRE;
    const place = PLACES[spec.place];
    const landing = LANDING[spec.place];

    // The post's own picture: the same atlas, showing only its cell.
    const map = atlas.texture.clone();
    map.offset.set(cell.u0, cell.v0);
    map.repeat.set(cell.u1 - cell.u0, cell.v1 - cell.v0);
    map.needsUpdate = true;
    const postMaterial = new THREE.MeshBasicMaterial({ map, transparent: true, depthWrite: false, side: THREE.DoubleSide, fog: false });
    const post = new THREE.Mesh(new THREE.PlaneGeometry(w, h), postMaterial);
    post.name = `${card.title} post`;
    post.renderOrder = 1.5; // over its glow and over the chatter
    scene.add(post);

    const inChat = new THREE.Vector3(group.x - COLUMN_WIDTH / 2 + w / 2, group.popY + h / 2, group.z + 0.02);
    const popped = inChat.clone().add(new THREE.Vector3(0, 0.1, 0.9));
    const gather = new THREE.Vector3(GATHER_X[spec.slot], GATHER_Y + (spec.slot % 2) * 0.35, GATHER_Z);
    const middle = popped.clone().lerp(gather, 0.5).add(new THREE.Vector3(0, 0.8, 0.6));
    const land = new THREE.Vector3(place.x, landing.y, place.z);
    const arc = gather.clone().lerp(land, 0.45).add(new THREE.Vector3(0, 3.5, 0));

    const cardSprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: cardTexture(card), transparent: true, depthWrite: false, fog: false }));
    cardSprite.name = `${card.title} card`;
    cardSprite.renderOrder = 2;
    scene.add(cardSprite);

    const glow = new THREE.Sprite(new THREE.SpriteMaterial({
        map: glowMap,
        color: CARD_GLOW,
        transparent: true,
        depthWrite: false,
        fog: false, // cards are "digital": they stay crisp through the haze
    }));
    glow.renderOrder = 1;
    scene.add(glow);

    // A thin line from the landed card down to its roof, like a map pin.
    const tetherGeometry = new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(), new THREE.Vector3()]);
    const tether = new THREE.Line(tetherGeometry, new THREE.LineBasicMaterial({ color: 0x1f5a3a, transparent: true }));
    tether.frustumCulled = false; // its ends move every frame, so its saved bounds go stale
    scene.add(tether);

    return {
        order: spec.order,
        place: spec.place,
        post,
        postMaterial,
        postWidth: w,
        postHeight: h,
        inChat,
        popped,
        roof: new THREE.Vector3(place.x, landing.roof, place.z),
        rise: new THREE.CatmullRomCurve3([popped, middle, gather], false, 'centripetal'),
        drift: new THREE.CatmullRomCurve3([gather, arc, land], false, 'centripetal'),
        card: cardSprite,
        glow,
        tether,
        position: new THREE.Vector3(),
    };
}

// --- ONE USEFUL POST: THE PICTURE AT A GIVEN STORY PROGRESS ---
function updateStory(item, story, night) {
    const F = POST_FLIGHT;
    const popStart = F.popStart + item.order * F.stagger;
    const popEnd = popStart + F.popLength;
    const riseStart = popEnd - 0.01;
    const driftStart = F.driftStart + item.order * F.driftStagger;

    const pop = smooth(local(story, popStart, popEnd));                          // 0 in the chat → 1 lifted out
    const riseRaw = local(story, riseStart, riseStart + F.riseLength);
    const rise = smooth(riseRaw);                                                // lifted out → row
    const drift = smooth(local(story, driftStart, driftStart + F.driftLength)); // row → building

    // Where the post/card centre is. Before it pops it rides up its chat with the others.
    if (drift > 0) {
        item.drift.getPoint(drift, item.position);
    } else if (rise > 0) {
        item.rise.getPoint(rise, item.position);
    } else {
        item.position.copy(item.inChat).lerp(item.popped, pop);
        item.position.y -= chatTravel(CHAT_FLOW.stopAt) - chatTravel(story);
    }

    // --- POST → CARD: a flip in mid-air ---
    // The post turns edge-on (a real turn, it is a flat 3D panel), then the card opens out
    // from that edge. A flip never shows the post's and the card's text on top of each other,
    // which a crossfade between two same-sized pictures does.
    const flip = local(riseRaw, 0.2, 0.7);
    const [postSide, cardSide] = flipSides(flip);
    const morph = smooth(local(riseRaw, 0.2, 0.85)); // 0 = chat post, 1 = card (for the glow and bob)
    const { post } = item;
    post.position.copy(item.position);
    post.rotation.set(0, (Math.PI / 2) * Math.min(flip * 2, 1), Math.sin(riseRaw * Math.PI * 3) * 0.08 * Math.sin(riseRaw * Math.PI));
    post.scale.setScalar(1 + 0.12 * pop);
    const bottom = item.position.y - item.postHeight / 2;
    const seen = pop > 0 ? 1 : inColumn(bottom, item.postHeight);
    item.postMaterial.opacity = seen;
    post.visible = seen > 0.001 && postSide > 0;

    // --- CARD: opens out where the post was, grows, then flies out and bobs ---
    const grow = smooth(local(riseRaw, 0.45, 1));
    const width = THREE.MathUtils.lerp(THREE.MathUtils.lerp(item.postWidth, GATHER_WIDTH, grow), LANDED_WIDTH, drift);
    const height = width / CARD_ASPECT;
    const bob = Math.sin(story * Math.PI * 2 * BOB_WAVES + item.order * 1.9) * (0.1 + 0.15 * drift) * morph;

    item.card.position.copy(item.position);
    item.card.position.y += bob;
    item.card.scale.set(width * Math.max(cardSide, 0.001), height, 1);
    item.card.material.opacity = 1 - 0.35 * night;
    item.card.visible = cardSide > 0;

    // Glow: green when the post is found among the noise, a flash at the flip, then a soft
    // cream halo around the card.
    const flash = bump(riseRaw, 0.45, 0.25);
    const found = pop * (1 - morph);
    item.glow.position.copy(item.card.position);
    item.glow.scale.set(Math.max(width, item.postWidth) * 1.9, Math.max(height, item.postHeight) * 2.4, 1);
    item.glow.material.color.copy(FOUND_GLOW).lerp(CARD_GLOW, morph);
    item.glow.material.opacity = (found * 0.85 + morph * 0.35 + flash * 0.5) * (1 - 0.6 * night);
    item.glow.visible = item.glow.material.opacity > 0.001;

    // Tether: appears as the card settles.
    const landed = smooth(local(drift, 0.75, 1));
    const ends = item.tether.geometry.attributes.position;
    ends.setXYZ(0, item.card.position.x, item.card.position.y - height / 2, item.card.position.z);
    ends.setXYZ(1, item.roof.x, item.roof.y, item.roof.z);
    ends.needsUpdate = true;
    item.tether.material.opacity = 0.7 * landed;
    item.tether.visible = landed > 0;
}
