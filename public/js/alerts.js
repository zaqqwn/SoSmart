/* ==========================================================================
   SoSmart - alerts.js
   Lets the reader close a flash message once they have read it.

   partials/alert prints the close button with the `hidden` attribute, so a
   browser without JavaScript never shows a button that does nothing. This
   file reveals it and removes the message when it is clicked.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    var buttons = document.querySelectorAll('[data-alert-close]');

    for (var i = 0; i < buttons.length; i++) {
        buttons[i].hidden = false;

        buttons[i].addEventListener('click', function () {
            var box = this.closest('.alert');

            if (box) {
                box.remove();
            }
        });
    }
});
