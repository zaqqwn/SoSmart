import { REGISTER_GLOW } from './timeline.js';

// The fixed Log in / Register bar over the film (the Blade page draws it; it never moves).
// The story adds one thing: when the "verified UiTM students" line arrives, Register glows
// once, because registering with a UiTM email is what makes a student verified.
// The glow itself is a CSS animation (.is-glowing in flythrough.css), so it lasts the same
// time however fast the visitor scrolls.

export function createAccountBar(bar) {
    const register = bar?.querySelector('[data-fly-register]'); // missing when signed in
    if (!register) return { update() {} };

    register.addEventListener('animationend', () => register.classList.remove('is-glowing'));
    let armed = true;

    return {
        update(story) {
            if (story < REGISTER_GLOW.rearm) {
                armed = true;
            } else if (armed && story >= REGISTER_GLOW.from && story < REGISTER_GLOW.until) {
                armed = false;
                register.classList.add('is-glowing');
            }
        },
    };
}
