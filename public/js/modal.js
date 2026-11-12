/* ==========================================================================
   SoSmart - modal.js
   Opens and closes <dialog> boxes.

   <dialog> is a browser built-in. showModal() draws the dimmed backdrop,
   keeps keyboard focus inside the box and closes on Esc without any help
   from us, so this file only wires up the buttons.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // --- ANYTHING THAT OPENS A DIALOG ---
    // <button data-dialog="passwordDialog">
    var openers = document.querySelectorAll('[data-dialog]');

    for (var i = 0; i < openers.length; i++) {
        openers[i].addEventListener('click', function () {
            var dialog = document.getElementById(this.getAttribute('data-dialog'));

            if (dialog) {
                dialog.showModal();
            }
        });
    }

    // --- ANYTHING THAT CLOSES ONE ---
    // <button data-close> anywhere inside the dialog.
    var closers = document.querySelectorAll('[data-close]');

    for (var j = 0; j < closers.length; j++) {
        closers[j].addEventListener('click', function () {
            var dialog = this.closest('dialog');

            if (dialog) {
                dialog.close();
            }
        });
    }

    // --- CLICKING THE DIMMED AREA CLOSES --- 
    // The backdrop is not a separate element, so a click that lands on the
    // <dialog> itself rather than on anything inside it was a click outside
    // the visible box.
    var dialogs = document.querySelectorAll('dialog');

    for (var k = 0; k < dialogs.length; k++) {
        dialogs[k].addEventListener('click', function (event) {
            if (event.target === this) {
                this.close();
            }
        });

        // --- REOPEN AFTER A FAILED SUBMIT ---
        // Blade adds data-open when validation failed, so the student sees
        // the error messages instead of a page that looks like nothing
        // happened.
        if (dialogs[k].hasAttribute('data-open')) {
            dialogs[k].showModal();
        }
    }
});
