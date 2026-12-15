/*
 | SoSmart - stall-sign.js
 | Register only. The sign on the stall's roof greets the student by name
 | while they type it: "Welcome" becomes "Welcome, Aina".
 |
 | Only the first word of the name is used, so "Aina Sofea" reads
 | "Welcome, Aina". The text is set with textContent, never as HTML, so
 | whatever is typed is shown as plain letters. The sign swings a little
 | each time the name changes (.is-swinging in stall.css).
 */
(function () {
    var input = document.getElementById('userName');
    var sign = document.querySelector('[data-stall-sign]');

    if (!input || !sign) {
        return;
    }

    var board = sign.parentElement;
    var shown = '';

    function update() {
        var first = input.value.trim().split(/\s+/)[0] || '';

        if (first === shown) {
            return;
        }
        shown = first;

        sign.textContent = first ? 'Welcome, ' + first : 'Welcome';

        // Restart the swing: remove the class, let the browser notice, add it.
        board.classList.remove('is-swinging');
        void board.offsetWidth;
        board.classList.add('is-swinging');
    }

    input.addEventListener('input', update);

    // A form sent back with an error keeps the typed name: greet it at once.
    if (input.value.trim() !== '') {
        update();
    }
})();
