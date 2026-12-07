import * as THREE from 'three';

// One phone model, used twice: lying on the table in the opening (a group chat full of
// noise) and in the buyer's hand at the end (SoSmart). The same object at both ends of
// the film is the point: the problem and the answer both live on a student's phone.

export const PHONE = { width: 0.075, height: 0.15, depth: 0.009 }; // metres
export const SCREEN = { width: 0.067, height: 0.138, z: 0.0047 };   // z: in front of the body's centre

/** A dark phone body with its screen facing +z (screens are added with addScreen). */
export function createPhone(name) {
    const phone = new THREE.Group();
    phone.name = name;
    phone.add(new THREE.Mesh(
        new THREE.BoxGeometry(PHONE.width, PHONE.height, PHONE.depth),
        new THREE.MeshLambertMaterial({ color: 0x2f3237 }),
    ));
    return phone;
}

/**
 * Adds a lit-from-inside piece of screen, from `from` to `to` of the screen's height
 * (0 = top edge, 1 = bottom edge). Returns the mesh.
 */
export function addScreen(phone, map, from = 0, to = 1) {
    const mesh = new THREE.Mesh(
        new THREE.PlaneGeometry(SCREEN.width, SCREEN.height * (to - from)),
        new THREE.MeshBasicMaterial({ map, fog: false, toneMapped: false }),
    );
    mesh.position.set(0, SCREEN.height * (0.5 - (from + to) / 2), SCREEN.z);
    phone.add(mesh);
    return mesh;
}
