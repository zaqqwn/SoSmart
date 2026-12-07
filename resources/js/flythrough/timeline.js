// Maps scroll progress (0 → 1) to the story: which act and beat we are in,
// and where each text overlay belongs.
//
// Every animation (chats, cards, pulse, markers, trail, lighting) is driven from
// local() on these ranges, so scrolling backwards reverses everything without timers.
//
// The story follows the three problems in the CSP650 problem statement:
//   (a) services are buried in many Telegram-style group chats → Acts 1–3;
//   (b) no way to tell real students or good sellers → verified badge and rating on the cards;
//   (c) buyers keep texting to ask about their order → the order tracker over Aina.

// --- ACTS ---
export const ACTS = [
    { name: 'Act 1 · The problem',   start: 0.00, end: 0.25 },
    { name: 'Act 2 · The solution',  start: 0.25, end: 0.50 },
    { name: 'Act 3 · The flagship',  start: 0.50, end: 0.85 },
    { name: 'Finale · The handoff',  start: 0.85, end: 1.00 },
];

// --- BEATS (the finer steps inside each act) ---
export const BEATS = [
    { name: 'Phone close-up, chat floods',    start: 0.00, end: 0.12 },
    { name: 'Pull back to the group chats',   start: 0.12, end: 0.25 },
    { name: 'Posts pop out, become cards',    start: 0.25, end: 0.40 },
    { name: 'Cards settle over campus',       start: 0.40, end: 0.50 },
    { name: 'Night, beacon launches',         start: 0.50, end: 0.60 },
    { name: 'Pulse reaches runners',          start: 0.60, end: 0.68 },
    { name: 'Follow the runner',              start: 0.68, end: 0.85 },
    { name: 'Into the phone',                 start: 0.85, end: 1.00 },
];

// --- THE GROUP CHATS (Act 1, used by chats.js) ---
// The opening phone's chat and the four floating group chats scroll with the story.
export const CHAT_FLOW = {
    phonePxPerStory: 9000,  // canvas pixels the phone's chat moves per unit of story
    phoneUntil:      0.20,  // after this the phone is a speck far below; its chat stops
    speed:           55,    // metres of floating chat that pass per unit of story
    slowFrom:        0.215, // the floating chats start to slow down here…
    stopAt:          0.255, // …and stand still here, as the first useful post lights up
    fadeOut:         [0.285, 0.340], // the leftover chatter fades away (each chat a little later)
    fadeStagger:     0.006,
};

// --- POSTS BECOME CARDS (Act 2, used by chats.js) ---
// Story post i (0–3) runs these phases, each one STAGGER later than the one before:
//   pop    lights up and lifts out of its group chat;
//   rise   glides to its place in the row, turning into a card on the way;
//   drift  (later) glides out over campus and settles above its building.
export const POST_FLIGHT = {
    popStart:     0.255, // first post lights up
    stagger:      0.014, // gap between one post and the next
    popLength:    0.030,
    riseLength:   0.060, // starts 0.01 before the pop ends, so there is no pause; all four are in the row by 0.377
    driftStart:   0.395, // first card leaves the row
    driftStagger: 0.012,
    driftLength:  0.055, // last card lands at about 0.486, inside the "Cards landed" dwell
};

// --- THE URGENT REQUEST (Act 3, used by urgent.js) ---
// Each pair is [start, end] in story progress.
export const URGENT = {
    markersIn: [0.540, 0.580], // students appear around campus as night falls
    windowOn:  [0.530, 0.555], // one hostel window lights up
    turnAmber: [0.555, 0.575], // the hostel card becomes the amber Urgent Request card
    launch:    [0.570, 0.605], // it shoots up as a beacon on a beam of light
    ring:      [0.595, 0.665], // the first pulse ring spreads across campus
    ringGap:   0.022,          // the second, fainter ring follows this much later
    accept:    [0.660, 0.680], // Aina, by the cafeteria, accepts; the card says so
    othersDim: [0.680, 0.700], // everyone else dims: the first seller wins
    run:       [0.690, 0.860], // Aina walks the road to the hostel, drawing the trail
    // The order tracker over Aina: when each step is reached. It comes in after the
    // "Send an Urgent Request." line has gone (the beacon card says "Accepted" first).
    trackerIn:  [0.685, 0.700],
    steps:      [0.685, 0.715, 0.735, 0.855], // Accepted, Paid, In progress, Delivered
    trackerOut: [0.880, 0.900],               // it leaves before the camera turns to the phone
};

// --- TEXT OVERLAY BEATS (overlays.js) ---
// Each line fades and slides in over the 0.03 before `at`, stays for `hold`, then leaves over 0.03.
// place: 'bottom-right' moves a line off the top left, where it would cover what it talks about.
export const OVERLAY_BEATS = [
    { at: 0.05, hold: 0.05, text: 'Buried in group chats.' },
    { at: 0.35, hold: 0.04, text: 'Now in one place.' },
    { at: 0.45, hold: 0.05, text: 'Food, transport, printing, and more, from verified UiTM students.' },
    { at: 0.55, hold: 0.035, text: 'Need it now?' },
    { at: 0.65, hold: 0.02, text: 'Send an Urgent Request.' }, // gone before "Aina accepted" shows
    { at: 0.78, hold: 0.05, text: 'On the way. Track every step.', place: 'bottom-right' }, // the tracker is up top
    { at: 1.00, text: 'The homepage hero (ending.js and the Blade hero, not an overlay line)' },
];

// --- ACCOUNT BAR (accountBar.js) ---
// Register glows once while the "verified UiTM students" line (0.45) is up; it can glow
// again only after the story goes back before `rearm`.
export const REGISTER_GLOW = { from: 0.45, until: 0.50, rearm: 0.42 };

// --- PACING: WHERE THE CAMERA SLOWS DOWN ---
// Two kinds of progress:
//   scroll progress = how far down the pinned section the visitor has scrolled (0 → 1);
//   story progress  = where the story is (0 → 1). Keyframes, beats and overlays use this one.
// Away from a dwell, both move at the same pace. Around a dwell, one turn of the wheel
// moves the story less, so the camera lingers on that moment.
//   at    = story progress of the moment
//   width = how far either side of `at` the slowing reaches (story progress)
//   hold  = extra slowness at the centre: 1.5 means 2.5 × slower than normal
export const DWELLS = [
    { name: 'Group chat',     at: 0.05, width: 0.07, hold: 1.5 },
    { name: 'Posts become cards', at: 0.315, width: 0.06, hold: 1.4 },
    { name: 'Cards landed',   at: 0.48, width: 0.05, hold: 1.2 },
    { name: 'Beacon launch',  at: 0.59, width: 0.04, hold: 1.2 },
    { name: 'Handoff',        at: 0.94, width: 0.07, hold: 1.5 },
];

// scrollAtStory[i] = scroll progress at which the story reaches i / SAMPLES.
// Built once by adding up "how much scroll each tiny bit of story costs".
const SAMPLES = 1000;
const scrollAtStory = buildPacingTable();

function scrollCost(story) {
    let cost = 1;
    for (const dwell of DWELLS) {
        const distance = Math.abs(story - dwell.at) / dwell.width;
        if (distance < 1) {
            cost += dwell.hold * (1 + Math.cos(Math.PI * distance)) / 2; // smooth bump, no corners
        }
    }
    return cost;
}

function buildPacingTable() {
    const table = new Float64Array(SAMPLES + 1);
    for (let i = 1; i <= SAMPLES; i++) {
        const mid = (i - 0.5) / SAMPLES;
        table[i] = table[i - 1] + scrollCost(mid) / SAMPLES;
    }
    const total = table[SAMPLES];
    for (let i = 0; i <= SAMPLES; i++) table[i] /= total;
    return table;
}

// The last share of the scroll keeps the story at 1: the finished hero stays pinned and
// still while the camera's damping settles, before the page carries on scrolling.
export const END_HOLD = 0.08;

// --- STILLS: the film for visitors who ask for less motion ---
// With "reduce motion" switched on in the device settings (prefers-reduced-motion), there is
// no camera flight. The scroll is cut into equal shares, and each share shows one still
// moment, chosen so its story line is on screen. The picture changes with a short fade
// (main.js, flythrough.css) instead of a glide. The first is the opening with "Scroll to
// explore"; the last is the hero.
export const STILLS = [
    0.00, // phone on the table, "Scroll to explore"
    0.07, // "Buried in group chats."
    0.37, // "Now in one place." — the four cards in a row
    0.48, // "Food, transport, printing, and more…" — cards over their buildings
    0.58, // "Need it now?" — the hostel window lit, the amber card rising
    0.66, // "Send an Urgent Request." — the pulse reaching the runners
    0.80, // "On the way. Track every step." — Aina on the road, tracker at In progress
    1.00, // the hero
];

/** Scroll progress → the story progress of the still shown there. */
export function stillAt(scroll) {
    const share = clamp01(scroll / (1 - END_HOLD));
    return STILLS[Math.min(STILLS.length - 1, Math.floor(share * STILLS.length))];
}

/** Story progress → scroll progress. */
export function storyToScroll(story) {
    const exact = clamp01(story) * SAMPLES;
    const i = Math.min(Math.floor(exact), SAMPLES - 1);
    return (scrollAtStory[i] + (scrollAtStory[i + 1] - scrollAtStory[i]) * (exact - i)) * (1 - END_HOLD);
}

/** Scroll progress → story progress (the pacing curve, read backwards). */
export function scrollToStory(scroll) {
    const s = clamp01(scroll / (1 - END_HOLD));
    let low = 0;
    let high = SAMPLES;
    while (high - low > 1) {
        const mid = (low + high) >> 1;
        if (scrollAtStory[mid] <= s) low = mid;
        else high = mid;
    }
    const span = scrollAtStory[high] - scrollAtStory[low];
    return (low + (span > 0 ? (s - scrollAtStory[low]) / span : 0)) / SAMPLES;
}

// --- HELPERS ---
export function clamp01(value) {
    return Math.min(1, Math.max(0, value));
}

/** 0 before a range, 1 after it, and a straight 0 → 1 inside it. */
export function local(progress, start, end) {
    return clamp01((progress - start) / (end - start));
}

/** Eases a 0 → 1 value so it starts and stops gently (smoothstep). */
export function smooth(t) {
    const x = clamp01(t);
    return x * x * (3 - 2 * x);
}

/** 0 → 1 → 0: peaks at `centre`, reaches 0 at `centre ± width`. */
export function bump(t, centre, width) {
    const d = Math.abs(t - centre) / width;
    return d >= 1 ? 0 : (1 + Math.cos(Math.PI * d)) / 2;
}

function findRange(list, progress) {
    return list.find((item) => progress < item.end) ?? list[list.length - 1];
}

export function actAt(progress) {
    return findRange(ACTS, progress);
}

export function beatAt(progress) {
    return findRange(BEATS, progress);
}
