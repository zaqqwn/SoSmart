import * as THREE from 'three';
import { seededRandom } from './random.js';

// Pictures drawn on a <canvas> and used as textures: the group chats, the digital cards,
// the order tracker, the phone screens and the glow. Drawing them in code means no image
// files to download and the text stays sharp and easy to change.

// --- CAMPUS BLOOM COLOURS ---
export const BLOOM = {
    forest:     '#1f5a3a',
    forestDeep: '#173f2a',
    leaf:       '#e3efe5',
    cream:      '#fff6e3',
    amber:      '#e8a33d',
    muted:      '#5b6b60',
};

const FONT = 'Inter, system-ui, sans-serif';
const URGENT_INK = '#3a2205';
const VERIFIED = '#2fa35a';

function canvasTexture(width, height, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    draw(canvas.getContext('2d'), width, height);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4; // stays sharp when seen at an angle
    return texture;
}

function roundedRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.roundRect(x, y, w, h, r);
}

/** Splits text into lines that fit maxWidth with the context's current font. */
function wrap(ctx, text, maxWidth) {
    const lines = [];
    let line = '';
    for (const word of text.split(' ')) {
        const tryLine = line ? `${line} ${word}` : word;
        if (ctx.measureText(tryLine).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = tryLine;
        }
    }
    lines.push(line);
    return lines;
}

function initials(name) {
    return name.split(' ').map((word) => word[0]).join('').slice(0, 2).toUpperCase();
}

// --- TABLE TOP: five wooden planks with grain ---
export function woodTexture() {
    return canvasTexture(1024, 512, (ctx, w, h) => {
        const random = seededRandom(11);
        const planks = 5;
        const plank = h / planks;
        for (let i = 0; i < planks; i++) {
            const y = i * plank;
            ctx.fillStyle = ['#9a6a3f', '#8f5f36', '#a2724a', '#946540', '#8b5c35'][i];
            ctx.fillRect(0, y, w, plank);
            // Grain: long, slightly wavy darker lines along the plank.
            for (let line = 0; line < 14; line++) {
                const gy = y + 6 + random() * (plank - 12);
                ctx.strokeStyle = `rgba(70, 40, 18, ${0.12 + random() * 0.18})`;
                ctx.lineWidth = 1 + random() * 2;
                ctx.beginPath();
                ctx.moveTo(0, gy);
                for (let x = 0; x <= w; x += 64) ctx.lineTo(x, gy + Math.sin(x / 90 + line) * 2.5);
                ctx.stroke();
            }
            // The gap between planks.
            ctx.fillStyle = 'rgba(45, 25, 10, 0.75)';
            ctx.fillRect(0, y, w, 4);
        }
    });
}

// --- CHAT BUBBLES ---
// One look for every chat in the film: the phone in the opening and the floating group
// chats. Generic on purpose (Campus Bloom colours, no other app's logo or colours): it
// should read as "a group chat", not as one particular app.
const CHAT = {
    wallpaper: '#efe6d2',
    bubble:    '#ffffff',
    mine:      '#d6ecd6',
    ink:       '#1f2a24',
    time:      '#7d877f',
    outsider:  '#c0392b',
};
const SENDER_COLOURS = ['#2f7d4f', '#b5651d', '#3d6fd6', '#a33f7a', '#7a5ad6', '#1f8a8a', '#9a7a12'];

function senderColour(name) {
    let hash = 0;
    for (const char of name) hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    return SENDER_COLOURS[hash % SENDER_COLOURS.length];
}

/**
 * Works out one chat bubble's size in canvas pixels (30 px text) and returns it with a
 * function that draws it with its top-left corner at (x, y).
 * message: { from, text, time, mine (the phone owner's own), outsider (not a student), system }
 */
function layoutBubble(ctx, message, maxWidth) {
    if (message.system) {
        ctx.font = `600 21px ${FONT}`;
        const w = ctx.measureText(message.text).width + 36;
        return {
            w,
            h: 42,
            draw(c, x, y) {
                roundedRect(c, x, y, w, 42, 21);
                c.fillStyle = 'rgba(31, 42, 36, 0.14)';
                c.fill();
                c.fillStyle = 'rgba(31, 42, 36, 0.7)';
                c.font = `600 21px ${FONT}`;
                c.textBaseline = 'middle';
                c.fillText(message.text, x + 18, y + 22);
            },
        };
    }

    const pad = 20;
    const lineHeight = 38;
    const nameHeight = message.mine ? 0 : 32;
    const time = message.mine ? `${message.time} ✓✓` : message.time;

    ctx.font = `500 30px ${FONT}`;
    const lines = wrap(ctx, message.text, maxWidth - pad * 2);
    const widest = Math.max(...lines.map((line) => ctx.measureText(line).width));
    const lastWidth = ctx.measureText(lines[lines.length - 1]).width;
    ctx.font = `700 23px ${FONT}`;
    const nameWidth = message.mine ? 0 : ctx.measureText(message.from).width;
    ctx.font = `500 19px ${FONT}`;
    const timeWidth = ctx.measureText(time).width;

    // The time sits at the end of the last line when it fits, otherwise on a row of its own.
    const timeOnLastLine = lastWidth + 16 + timeWidth <= maxWidth - pad * 2;
    const w = Math.max(widest, nameWidth, timeOnLastLine ? lastWidth + 16 + timeWidth : timeWidth) + pad * 2;
    const h = 14 + nameHeight + lines.length * lineHeight + (timeOnLastLine ? 0 : 24) + 12;

    return {
        w,
        h,
        draw(c, x, y) {
            roundedRect(c, x, y, w, h, 22);
            c.fillStyle = message.mine ? CHAT.mine : CHAT.bubble;
            c.fill();
            c.strokeStyle = 'rgba(31, 42, 36, 0.10)';
            c.lineWidth = 2;
            c.stroke();

            c.textBaseline = 'top';
            c.letterSpacing = '0px';
            let top = y + 14;
            if (!message.mine) {
                c.font = `700 23px ${FONT}`;
                c.fillStyle = message.outsider ? CHAT.outsider : senderColour(message.from);
                c.fillText(message.from, x + pad, top);
                top += nameHeight;
            }
            c.font = `500 30px ${FONT}`;
            c.fillStyle = CHAT.ink;
            for (const line of lines) {
                c.fillText(line, x + pad, top);
                top += lineHeight;
            }
            c.font = `500 19px ${FONT}`;
            c.fillStyle = CHAT.time;
            c.textAlign = 'right';
            c.fillText(time, x + w - pad, timeOnLastLine ? top - lineHeight + 10 : top);
            c.textAlign = 'left';
        },
    };
}

/** A group chat's name pill (avatar, name, member count) that floats above its chat. */
function layoutGroupHeader(ctx, group) {
    ctx.font = `800 30px ${FONT}`;
    const nameWidth = ctx.measureText(group.name).width;
    ctx.font = `500 21px ${FONT}`;
    const membersWidth = ctx.measureText(group.members).width;
    const w = 88 + Math.max(nameWidth, membersWidth) + 30;
    const h = 84;

    return {
        w,
        h,
        draw(c, x, y) {
            roundedRect(c, x, y, w, h, h / 2);
            c.fillStyle = BLOOM.forest;
            c.fill();
            c.fillStyle = BLOOM.cream;
            c.beginPath();
            c.arc(x + 42, y + 42, 28, 0, Math.PI * 2);
            c.fill();
            c.fillStyle = BLOOM.forest;
            c.font = `800 22px ${FONT}`;
            c.textAlign = 'center';
            c.textBaseline = 'middle';
            c.fillText(initials(group.name), x + 42, y + 43);
            c.textAlign = 'left';
            c.textBaseline = 'top';
            c.fillStyle = BLOOM.cream;
            c.font = `800 30px ${FONT}`;
            c.fillText(group.name, x + 88, y + 12);
            c.fillStyle = 'rgba(255, 246, 227, 0.72)';
            c.font = `500 21px ${FONT}`;
            c.fillText(group.members, x + 88, y + 50);
        },
    };
}

// --- CHAT ATLAS (every floating bubble and header on one canvas) ---
// Packing them side by side means all four floating group chats are drawn from one
// texture as one mesh: one draw call however many bubbles there are.
const ATLAS_WIDTH = 1024;
const ATLAS_GAP = 10; // empty pixels between pictures, so small mipmaps do not bleed together
export const ATLAS_BUBBLE_MAX = 440;

/**
 * items: [{ id, message } or { id, group }].
 * Returns { texture, cells }, where cells.get(id) = { w, h (canvas px), u0, u1, v0, v1 }.
 */
export function chatAtlas(items) {
    const measure = document.createElement('canvas').getContext('2d');
    const laid = items.map((item) => ({
        item,
        layout: item.group ? layoutGroupHeader(measure, item.group) : layoutBubble(measure, item.message, ATLAS_BUBBLE_MAX),
    }));

    // Shelf packing: tallest first, rows filled left to right.
    let x = 0;
    let y = 0;
    let rowHeight = 0;
    for (const entry of [...laid].sort((a, b) => b.layout.h - a.layout.h)) {
        const w = Math.ceil(entry.layout.w) + ATLAS_GAP * 2;
        const h = Math.ceil(entry.layout.h) + ATLAS_GAP * 2;
        if (x + w > ATLAS_WIDTH) {
            x = 0;
            y += rowHeight;
            rowHeight = 0;
        }
        entry.at = { x: x + ATLAS_GAP, y: y + ATLAS_GAP };
        x += w;
        rowHeight = Math.max(rowHeight, h);
    }
    const height = y + rowHeight;

    const texture = canvasTexture(ATLAS_WIDTH, height, (ctx) => {
        for (const entry of laid) entry.layout.draw(ctx, entry.at.x, entry.at.y);
    });
    const cells = new Map(laid.map(({ item, layout, at }) => [item.id, {
        w: layout.w,
        h: layout.h,
        u0: at.x / ATLAS_WIDTH,
        u1: (at.x + layout.w) / ATLAS_WIDTH,
        v0: 1 - (at.y + layout.h) / height, // canvas y runs down, texture v runs up
        v1: 1 - at.y / height,
    }]));
    return { texture, cells };
}

// --- THE OPENING PHONE: GROUP HEADER AND CHAT ---
// Same canvas width as the SoSmart screen at the end, so text is the same size on both.
export const PHONE_SCREEN_PX = { width: 540, height: 1112 };
export const PHONE_HEADER_PX = 200;

export function phoneHeaderTexture(group) {
    return canvasTexture(PHONE_SCREEN_PX.width, PHONE_HEADER_PX, (ctx, w) => {
        ctx.fillStyle = BLOOM.forest;
        ctx.fillRect(0, 0, w, PHONE_HEADER_PX);
        drawStatusBar(ctx, w, group.clock);

        ctx.fillStyle = BLOOM.cream;
        ctx.font = `600 48px ${FONT}`;
        ctx.textBaseline = 'middle';
        ctx.fillText('‹', 22, 122);
        ctx.beginPath();
        ctx.arc(96, 124, 34, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = BLOOM.forest;
        ctx.font = `800 26px ${FONT}`;
        ctx.textAlign = 'center';
        ctx.fillText(initials(group.name), 96, 125);
        ctx.textAlign = 'left';

        ctx.fillStyle = BLOOM.cream;
        ctx.font = `800 32px ${FONT}`;
        ctx.fillText(group.name, 146, 108);
        ctx.fillStyle = 'rgba(255, 246, 227, 0.72)';
        ctx.font = `500 22px ${FONT}`;
        ctx.fillText(group.members, 146, 146);
    });
}

/**
 * The whole chat as one tall picture. The screen shows a window into it that slides down
 * as the story moves, so new messages arrive at the bottom and push old ones up.
 * Returns { texture, height, marks }, where marks[id] = { top, bottom } in canvas px.
 */
export function phoneChatTexture(messages) {
    const width = PHONE_SCREEN_PX.width;
    const measure = document.createElement('canvas').getContext('2d');
    const marks = {};
    let y = 24;
    const placed = messages.map((message) => {
        const layout = layoutBubble(measure, message, 400);
        const x = message.system ? (width - layout.w) / 2 : message.mine ? width - 20 - layout.w : 20;
        const at = { x, y, layout };
        if (message.id) marks[message.id] = { top: y, bottom: y + layout.h };
        y += layout.h + 14;
        return at;
    });
    const height = Math.min(Math.ceil(y + 10), 4096);

    const texture = canvasTexture(width, height, (ctx, w, h) => {
        ctx.fillStyle = CHAT.wallpaper;
        ctx.fillRect(0, 0, w, h);
        // A faint pattern of dots, like a chat wallpaper.
        const random = seededRandom(21);
        ctx.fillStyle = 'rgba(31, 90, 58, 0.07)';
        for (let i = 0; i < 900; i++) {
            ctx.beginPath();
            ctx.arc(random() * w, random() * h, 2 + random() * 3, 0, Math.PI * 2);
            ctx.fill();
        }
        for (const { x, y: top, layout } of placed) layout.draw(ctx, x, top);
    });
    return { texture, height, marks };
}

function drawStatusBar(ctx, w, clock) {
    ctx.fillStyle = BLOOM.cream;
    ctx.strokeStyle = BLOOM.cream;
    ctx.font = `700 26px ${FONT}`;
    ctx.textBaseline = 'middle';
    ctx.fillText(clock, 40, 44);
    roundedRect(ctx, w - 92, 32, 50, 24, 7);
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.fillRect(w - 87, 37, 34, 14);
}

// --- DIGITAL CARD ---
// card: { category, title, seller, rating, price }
export const CARD_ASPECT = 640 / 400;

export function cardTexture(card) {
    return canvasTexture(640, 400, (ctx) => {
        roundedRect(ctx, 14, 14, 612, 372, 46);
        ctx.fillStyle = BLOOM.cream;
        ctx.fill();
        ctx.lineWidth = 12;
        ctx.strokeStyle = BLOOM.forest;
        ctx.stroke();

        // Category pill.
        ctx.font = `700 24px ${FONT}`;
        ctx.letterSpacing = '3px';
        const label = card.category.toUpperCase();
        const pillWidth = ctx.measureText(label).width + 40;
        roundedRect(ctx, 52, 50, pillWidth, 46, 23);
        ctx.fillStyle = BLOOM.leaf;
        ctx.fill();
        ctx.fillStyle = BLOOM.forest;
        ctx.textBaseline = 'middle';
        ctx.fillText(label, 72, 74);
        ctx.letterSpacing = '0px';

        // "Available now" with a green dot, top right.
        ctx.font = `600 24px ${FONT}`;
        ctx.textAlign = 'right';
        ctx.fillStyle = BLOOM.muted;
        ctx.fillText('Available now', 586, 74);
        const dotX = 586 - ctx.measureText('Available now').width - 18;
        ctx.textAlign = 'left';
        ctx.fillStyle = VERIFIED;
        ctx.beginPath();
        ctx.arc(dotX, 74, 8, 0, Math.PI * 2);
        ctx.fill();

        // Title.
        ctx.fillStyle = BLOOM.forestDeep;
        ctx.font = `800 60px ${FONT}`;
        ctx.letterSpacing = '-1px';
        ctx.fillText(card.title, 52, 166);
        ctx.letterSpacing = '0px';

        // Seller line: name, a verified-student badge and the rating buyers gave.
        drawSellerLine(ctx, card, 52, 228);

        // Divider and price.
        ctx.fillStyle = 'rgba(31, 90, 58, 0.15)';
        ctx.fillRect(52, 270, 536, 3);
        ctx.fillStyle = BLOOM.forest;
        ctx.font = `800 54px ${FONT}`;
        ctx.fillText(card.price, 52, 330);
    });
}

function drawSellerLine(ctx, card, left, y) {
    let x = left;
    ctx.textBaseline = 'middle';
    ctx.fillStyle = BLOOM.forestDeep;
    ctx.font = `600 30px ${FONT}`;
    ctx.fillText(card.seller, x, y);
    x += ctx.measureText(card.seller).width + 14;

    ctx.fillStyle = VERIFIED;
    ctx.beginPath();
    ctx.arc(x + 14, y, 14, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#ffffff';
    ctx.font = `800 18px ${FONT}`;
    ctx.textAlign = 'center';
    ctx.fillText('✓', x + 14, y + 1);
    ctx.textAlign = 'left';
    x += 36;
    ctx.fillStyle = BLOOM.forest;
    ctx.font = `600 25px ${FONT}`;
    ctx.fillText('Verified student', x, y + 1);
    x += ctx.measureText('Verified student').width + 20;

    ctx.fillStyle = BLOOM.amber;
    ctx.font = `700 28px ${FONT}`;
    ctx.fillText('★', x, y);
    x += ctx.measureText('★').width + 6;
    ctx.fillStyle = BLOOM.muted;
    ctx.font = `600 28px ${FONT}`;
    ctx.fillText(card.rating, x, y);
}

// --- URGENT REQUEST CARD (amber, the one loud thing in the story) ---
// Mirrors the real feature: a category, a place, the buyer's one price and a 5-minute clock.
// `accepted` swaps the clock for the seller who took it.
export function urgentCardTexture({ accepted }) {
    return canvasTexture(640, 400, (ctx) => {
        roundedRect(ctx, 14, 14, 612, 372, 46);
        ctx.fillStyle = '#f3b445';
        ctx.fill();
        ctx.lineWidth = 12;
        ctx.strokeStyle = '#fff3d6';
        ctx.stroke();

        // "URGENT REQUEST" pill.
        ctx.font = `800 24px ${FONT}`;
        ctx.letterSpacing = '3px';
        const label = 'URGENT REQUEST';
        const pillWidth = ctx.measureText(label).width + 40;
        roundedRect(ctx, 52, 50, pillWidth, 46, 23);
        ctx.fillStyle = URGENT_INK;
        ctx.fill();
        ctx.fillStyle = '#ffd98a';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, 72, 74);
        ctx.letterSpacing = '0px';

        // Top right: the countdown, or the tick once accepted.
        ctx.font = `800 28px ${FONT}`;
        ctx.textAlign = 'right';
        ctx.fillStyle = URGENT_INK;
        ctx.fillText(accepted ? '✓ Accepted' : '4:59 left', 586, 74);
        ctx.textAlign = 'left';

        ctx.font = `800 60px ${FONT}`;
        ctx.letterSpacing = '-1px';
        ctx.fillText('Food to Block B', 52, 166);
        ctx.letterSpacing = '0px';
        ctx.font = `600 30px ${FONT}`;
        ctx.fillStyle = 'rgba(58, 34, 5, 0.75)';
        ctx.fillText(accepted ? 'Aina is on the way' : 'Any food runner', 52, 226);

        ctx.fillStyle = 'rgba(58, 34, 5, 0.2)';
        ctx.fillRect(52, 270, 536, 3);
        ctx.fillStyle = URGENT_INK;
        ctx.font = `800 54px ${FONT}`;
        ctx.fillText('RM6', 52, 330);
        ctx.font = `600 26px ${FONT}`;
        ctx.textAlign = 'right';
        ctx.fillText(accepted ? 'Order created' : 'First to accept gets it', 586, 330);
        ctx.textAlign = 'left';
    });
}

// --- ORDER TRACKER (floats over Aina while she delivers) ---
// The real order steps a buyer sees, so nobody has to text "dah sampai?".
// step = how far the order has got (0 = Accepted … 3 = Delivered).
export const TRACKER_ASPECT = 640 / 236;
const TRACKER_STEPS = ['Accepted', 'Paid', 'In progress', 'Delivered'];
const TRACKER_TITLES = ['Aina accepted ✓', 'Paid by DuitNow QR', 'Aina is on the way', 'Delivered to Block B'];

export function trackerTexture(step) {
    return canvasTexture(640, 236, (ctx) => {
        roundedRect(ctx, 6, 6, 628, 224, 44);
        ctx.fillStyle = '#ffd27a';
        ctx.fill();

        ctx.fillStyle = URGENT_INK;
        ctx.font = `800 38px ${FONT}`;
        ctx.textBaseline = 'middle';
        ctx.fillText(TRACKER_TITLES[step], 44, 62);

        drawSteps(ctx, step, { left: 76, right: 564, y: 134, radius: 15, labelY: 186, labelSize: 22 });
    });
}

/** Dots joined by a line; dots up to `step` are ticked, and the line fills up to it. */
function drawSteps(ctx, step, { left, right, y, radius, labelY, labelSize, ink = URGENT_INK, paper = '#ffd27a' }) {
    const gap = (right - left) / (TRACKER_STEPS.length - 1);
    ctx.lineWidth = 6;
    ctx.strokeStyle = 'rgba(58, 34, 5, 0.22)';
    ctx.beginPath();
    ctx.moveTo(left, y);
    ctx.lineTo(right, y);
    ctx.stroke();
    ctx.strokeStyle = ink;
    ctx.beginPath();
    ctx.moveTo(left, y);
    ctx.lineTo(left + gap * step, y);
    ctx.stroke();

    TRACKER_STEPS.forEach((name, i) => {
        const x = left + gap * i;
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.fillStyle = i <= step ? ink : paper;
        ctx.fill();
        ctx.lineWidth = 4;
        ctx.strokeStyle = i <= step ? ink : 'rgba(58, 34, 5, 0.4)';
        ctx.stroke();
        if (i <= step) {
            ctx.fillStyle = paper;
            ctx.font = `800 ${Math.round(radius * 1.2)}px ${FONT}`;
            ctx.textAlign = 'center';
            ctx.fillText('✓', x, y + 1);
        }
        ctx.fillStyle = i <= step ? ink : 'rgba(58, 34, 5, 0.55)';
        ctx.font = `${i === step ? 800 : 600} ${labelSize}px ${FONT}`;
        ctx.textAlign = i === 0 ? 'left' : i === TRACKER_STEPS.length - 1 ? 'right' : 'center';
        ctx.fillText(name, i === 0 ? x - radius : i === TRACKER_STEPS.length - 1 ? x + radius : x, labelY);
        ctx.textAlign = 'left';
    });
}

// --- PHONE SCREEN AT THE HANDOFF ---
// SoSmart open on the buyer's phone. The band in the middle (PHONE_CLEAR_TOP to
// PHONE_CLEAR_BOTTOM, in canvas pixels) is deliberately empty hero-green: the camera
// ends inside it, and the HTML hero with exactly the same green takes over unseen.
export const HERO_GREEN = BLOOM.forestDeep;
export const PHONE_CLEAR_TOP = 300;
export const PHONE_CLEAR_BOTTOM = 820;

export function phoneScreenTexture() {
    const { width, height } = PHONE_SCREEN_PX;
    return canvasTexture(width, height, (ctx, w, h) => {
        ctx.fillStyle = HERO_GREEN;
        ctx.fillRect(0, 0, w, h);
        drawStatusBar(ctx, w, '21:04');

        // App name and greeting, above the clear band.
        ctx.fillStyle = BLOOM.cream;
        ctx.font = `800 56px ${FONT}`;
        ctx.letterSpacing = '-1px';
        ctx.fillText('SoSmart', 40, 150);
        ctx.letterSpacing = '0px';
        ctx.fillStyle = BLOOM.amber;
        ctx.beginPath();
        ctx.arc(40 + ctx.measureText('SoSmart').width + 16, 160, 9, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = 'rgba(255, 246, 227, 0.7)';
        ctx.font = `500 28px ${FONT}`;
        ctx.fillText('Your order, Block B', 40, 222);

        // The order, delivered, below the clear band: the same steps as the tracker.
        const top = PHONE_CLEAR_BOTTOM + 16;
        roundedRect(ctx, 32, top, w - 64, 226, 34);
        ctx.fillStyle = '#f3b445';
        ctx.fill();
        ctx.fillStyle = URGENT_INK;
        ctx.font = `800 24px ${FONT}`;
        ctx.fillText('✓ DELIVERED', 64, top + 38);
        ctx.font = `800 40px ${FONT}`;
        ctx.fillText('Aina is here', 64, top + 88);
        drawSteps(ctx, 3, { left: 76, right: w - 76, y: top + 142, radius: 11, labelY: top + 182, labelSize: 18, paper: '#f3b445' });
        ctx.font = `600 22px ${FONT}`;
        ctx.fillStyle = 'rgba(58, 34, 5, 0.75)';
        ctx.textBaseline = 'middle';
        ctx.fillText('Food to Block B · RM6', 64, top + 208);

        // Home indicator.
        ctx.fillStyle = 'rgba(255, 246, 227, 0.6)';
        roundedRect(ctx, w / 2 - 80, h - 26, 160, 10, 5);
        ctx.fill();
    });
}

// --- CAMPUS SIGNBOARDS ---
// Painted boards on the buildings (KAFE SISWA, PERPUSTAKAAN, BLOK B), in the style of a
// Malaysian campus sign: a solid board, a thin light frame, big capitals and a small line
// under them. Paint it at the board's own shape (width ÷ height) so the letters are not stretched.
export function signTexture({ title, subtitle = '', board = BLOOM.forest, ink = BLOOM.cream, width = 1024, height = 256 }) {
    return canvasTexture(width, height, (ctx, w, h) => {
        ctx.fillStyle = board;
        ctx.fillRect(0, 0, w, h);
        ctx.strokeStyle = ink;
        ctx.globalAlpha = 0.55;
        ctx.lineWidth = 6;
        ctx.strokeRect(14, 14, w - 28, h - 28);
        ctx.globalAlpha = 1;

        ctx.fillStyle = ink;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.letterSpacing = '8px';
        ctx.font = `800 ${Math.round(h * (subtitle ? 0.38 : 0.5))}px ${FONT}`;
        ctx.fillText(title, w / 2, subtitle ? h * 0.42 : h * 0.53);
        if (subtitle) {
            ctx.letterSpacing = '4px';
            ctx.font = `600 ${Math.round(h * 0.15)}px ${FONT}`;
            ctx.globalAlpha = 0.85;
            ctx.fillText(subtitle, w / 2, h * 0.76);
            ctx.globalAlpha = 1;
        }
        ctx.letterSpacing = '0px';
    });
}

// --- SOFT GLOW (white in the middle fading to nothing) ---
export function glowTexture() {
    return canvasTexture(256, 256, (ctx, w, h) => {
        const gradient = ctx.createRadialGradient(w / 2, h / 2, 0, w / 2, h / 2, w / 2);
        gradient.addColorStop(0, 'rgba(255, 255, 255, 0.95)');
        gradient.addColorStop(0.35, 'rgba(255, 255, 255, 0.45)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, w, h);
    });
}
