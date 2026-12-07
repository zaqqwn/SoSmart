import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { CSS2DRenderer, CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';
import { KEYFRAMES, cameraCurve, lookCurve, sampleCamera } from './cameraPath.js';
import { PLACES } from './scene.js';
import { DWELLS, OVERLAY_BEATS, actAt, beatAt } from './timeline.js';

// ?debug=1 tools for tuning the camera path:
// - both splines drawn as lines (pink = camera, blue = look target);
// - a label on every keyframe, overlay text beat, slow-down (dwell) and place;
// - a 0–1 story slider with keyframe ticks, and Previous/Next keyframe buttons.
//   Moving the slider takes control from the scroll; scrolling the page hands it back;
// - an Overview camera you can orbit to see the whole path from outside;
// - "Copy this view" prints a keyframe line to paste into cameraPath.js.

const CAMERA_COLOUR = 0xff2d95;
const LOOK_COLOUR = 0x0a84ff;

export function createDebug({ scene, renderer, stage, panel, storyCamera, progress, scroll }) {
    const find = (name) => panel.querySelector(`[data-fd-${name}]`);
    const ui = {
        slider: find('progress'),
        value: find('value'),
        prev: find('prev'),
        next: find('next'),
        overview: find('overview'),
        paths: find('paths'),
        control: find('control'),
        scroll: find('scroll'),
        act: find('act'),
        beat: find('beat'),
        cam: find('cam'),
        look: find('look'),
        copy: find('copy'),
        snippet: find('snippet'),
        ticks: panel.querySelector('datalist'),
    };

    // --- PATH LINES, POINTS AND LABELS ---
    const helpers = new THREE.Group();
    helpers.name = 'debug helpers';
    scene.add(helpers);

    helpers.add(curveLine(cameraCurve, CAMERA_COLOUR));
    helpers.add(curveLine(lookCurve, LOOK_COLOUR));
    helpers.add(points(KEYFRAMES.map((k) => k.cam), CAMERA_COLOUR));
    helpers.add(points(KEYFRAMES.map((k) => k.look), LOOK_COLOUR));

    for (const k of KEYFRAMES) {
        // A faint line from each camera keyframe to where it looks.
        helpers.add(segment(k.cam, k.look));
        helpers.add(label(`${k.at.toFixed(2)} · ${k.label}`, toVector(k.cam), 'is-keyframe'));

        const tick = document.createElement('option');
        tick.value = k.at;
        ui.ticks.append(tick);
    }

    const beatCam = new THREE.Vector3();
    const beatLook = new THREE.Vector3();
    for (const beat of OVERLAY_BEATS) {
        sampleCamera(beat.at, beatCam, beatLook, 0);
        helpers.add(label(`${beat.at.toFixed(2)} “${beat.text}”`, beatCam.clone(), 'is-overlay'));
    }

    for (const dwell of DWELLS) {
        sampleCamera(dwell.at, beatCam, beatLook, 0);
        helpers.add(label(`slow: ${dwell.name}`, beatCam.clone(), 'is-dwell'));
    }

    for (const [name, place] of Object.entries(PLACES)) {
        helpers.add(label(name, place.clone().setY(place.y + 1), 'is-place'));
    }

    const labelRenderer = new CSS2DRenderer();
    labelRenderer.domElement.className = 'fd-labels';
    stage.append(labelRenderer.domElement);

    // --- OVERVIEW CAMERA ---
    const overviewCamera = new THREE.PerspectiveCamera(50, 1, 0.1, 600);
    overviewCamera.position.set(45, 55, 35);
    const controls = new OrbitControls(overviewCamera, renderer.domElement);
    controls.target.set(0, 0, -22);
    controls.enableDamping = true;
    controls.update();

    // A short copy of the story camera, so its frustum drawing stays small.
    const storyProxy = new THREE.PerspectiveCamera(45, 1, 0.3, 4);
    const storyFrustum = new THREE.CameraHelper(storyProxy);
    scene.add(storyFrustum);
    const lookMarker = new THREE.Mesh(new THREE.SphereGeometry(0.35, 12, 8), new THREE.MeshBasicMaterial({ color: LOOK_COLOUR }));
    scene.add(lookMarker);

    // --- WHO CONTROLS THE CAMERA: SLIDER OR SCROLL ---
    // `override` is the slider's story progress while the slider is in control, or null
    // while the scroll is. ?p=0.42 opens with the slider in control at 0.42.
    const url = new URL(location.href);
    const startAt = Number.parseFloat(url.searchParams.get('p'));
    let override = Number.isFinite(startAt) ? THREE.MathUtils.clamp(startAt, 0, 1) : null;

    ui.overview.checked = url.searchParams.get('view') === 'overview';
    ui.slider.value = override ?? 0;

    function setTarget(value) {
        override = THREE.MathUtils.clamp(value, 0, 1);
        ui.slider.value = override;
        rememberInUrl();
    }

    // Any real scroll (wheel, touch, keys, scrollbar) hands control back to the scroll.
    const handBack = () => {
        if (override === null) return;
        override = null;
        rememberInUrl();
    };
    // Without Lenis (reduced motion) the browser's own scroll event says the same.
    if (scroll.lenis) scroll.lenis.on('scroll', handBack);
    else window.addEventListener('scroll', handBack, { passive: true });

    // Keeps the place in the address bar, so a reload after editing a keyframe returns here.
    function rememberInUrl() {
        if (override === null) url.searchParams.delete('p');
        else url.searchParams.set('p', override.toFixed(3));
        if (ui.overview.checked) url.searchParams.set('view', 'overview');
        else url.searchParams.delete('view');
        history.replaceState(null, '', url);
    }

    // In the overview the wheel zooms the orbit camera instead of scrolling the page.
    function syncWheel() {
        renderer.domElement.toggleAttribute('data-lenis-prevent', ui.overview.checked);
    }
    syncWheel();

    ui.slider.addEventListener('input', () => setTarget(Number(ui.slider.value)));

    ui.prev.addEventListener('click', () => {
        const before = KEYFRAMES.filter((k) => k.at < progress.target - 0.0005);
        setTarget(before.length ? before[before.length - 1].at : 0);
    });

    ui.next.addEventListener('click', () => {
        const after = KEYFRAMES.find((k) => k.at > progress.target + 0.0005);
        setTarget(after ? after.at : 1);
    });

    ui.overview.addEventListener('change', () => {
        syncWheel();
        rememberInUrl();
    });
    ui.paths.addEventListener('change', () => {
        helpers.visible = ui.paths.checked;
    });

    ui.copy.addEventListener('click', () => {
        const cam = new THREE.Vector3();
        const look = new THREE.Vector3();
        if (ui.overview.checked) {
            cam.copy(overviewCamera.position);
            look.copy(controls.target);
        } else {
            sampleCamera(progress.target, cam, look, 0);
        }
        ui.snippet.value = `{ at: ${progress.target.toFixed(2)}, label: 'New beat', cam: [${xyz(cam)}], look: [${xyz(look)}] },`;
        ui.snippet.hidden = false;
        ui.snippet.select();
    });

    // --- PER FRAME ---
    return {
        /** The slider's story progress while it is in control, otherwise null. */
        sliderTarget() {
            return override;
        },

        resize(width, height) {
            overviewCamera.aspect = width / height;
            overviewCamera.updateProjectionMatrix();
            labelRenderer.setSize(width, height);
        },

        render(lookTarget) {
            const overview = ui.overview.checked;
            controls.enabled = overview;
            if (overview) controls.update();

            storyProxy.position.copy(storyCamera.position);
            storyProxy.quaternion.copy(storyCamera.quaternion);
            storyProxy.aspect = storyCamera.aspect;
            storyProxy.updateProjectionMatrix();
            storyProxy.updateMatrixWorld();
            storyFrustum.update();
            storyFrustum.visible = overview;
            lookMarker.position.copy(lookTarget);
            lookMarker.visible = overview;

            const viewCamera = overview ? overviewCamera : storyCamera;
            // The haze would hide most of the map from the far overview camera.
            const fog = scene.fog;
            if (overview) scene.fog = null;
            renderer.render(scene, viewCamera);
            scene.fog = fog;
            labelRenderer.render(scene, viewCamera);

            if (override === null) ui.slider.value = progress.target; // slider follows the scroll
            ui.value.textContent = `${progress.target.toFixed(3)} (shown ${progress.current.toFixed(3)})`;
            ui.control.textContent = override === null ? 'Scroll' : 'Slider (scroll the page to hand back)';
            ui.scroll.textContent = scroll.scrolled.progress.toFixed(3);
            ui.act.textContent = actAt(progress.current).name;
            ui.beat.textContent = beatAt(progress.current).name;
            ui.cam.textContent = xyz(storyCamera.position);
            ui.look.textContent = xyz(lookTarget);
        },
    };
}

// --- HELPERS ---
function toVector([x, y, z]) {
    return new THREE.Vector3(x, y, z);
}

function xyz(vector) {
    return [vector.x, vector.y, vector.z].map((n) => n.toFixed(2)).join(', ');
}

// Path helpers ignore depth so the path stays visible through buildings.
function overlayMaterial(Material, options) {
    return new Material({ ...options, depthTest: false, transparent: true, fog: false });
}

function curveLine(curve, color) {
    const geometry = new THREE.BufferGeometry().setFromPoints(curve.getPoints(600));
    const line = new THREE.Line(geometry, overlayMaterial(THREE.LineBasicMaterial, { color, opacity: 0.9 }));
    line.renderOrder = 10;
    return line;
}

function points(list, color) {
    const geometry = new THREE.BufferGeometry().setFromPoints(list.map(toVector));
    const dots = new THREE.Points(geometry, overlayMaterial(THREE.PointsMaterial, { color, size: 9, sizeAttenuation: false }));
    dots.renderOrder = 11;
    return dots;
}

function segment(from, to) {
    const geometry = new THREE.BufferGeometry().setFromPoints([toVector(from), toVector(to)]);
    const line = new THREE.Line(geometry, overlayMaterial(THREE.LineBasicMaterial, { color: 0x666666, opacity: 0.35 }));
    line.renderOrder = 9;
    return line;
}

function label(text, position, kind) {
    const element = document.createElement('div');
    element.className = `fd-label ${kind}`;
    element.textContent = text;
    const object = new CSS2DObject(element);
    object.position.copy(position);
    return object;
}
