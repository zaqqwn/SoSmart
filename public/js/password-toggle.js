/* ==========================================================================
   SoSmart - password-toggle.js
   Eye button that reveals what is typed in a password box.
   Used on the register and login pages.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // Every button marked data-toggle-password points at an input by id.
    var buttons = document.querySelectorAll('.password-toggle');

    for (var i = 0; i < buttons.length; i++) {
        buttons[i].addEventListener('click', function () {
            var input = document.getElementById(this.dataset.target);

            if (input.type === 'password') {
                input.type = 'text';
                this.classList.add('is-showing');
                this.setAttribute('aria-label', 'Hide password');
                this.setAttribute('aria-pressed', 'true');
            } else {
                input.type = 'password';
                this.classList.remove('is-showing');
                this.setAttribute('aria-label', 'Show password');
                this.setAttribute('aria-pressed', 'false');
            }
        });
    }

});
