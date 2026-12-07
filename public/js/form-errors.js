/* ==========================================================================
   SoSmart - form-errors.js
   After a form fails validation, take the student to the problem.

   The server redirects back and the browser starts at the TOP of the page.
   A form lower down (the QR upload on the profile, the receipt on an order)
   then shows its red message off screen and the page looks as if nothing
   happened. On load this file brings the error summary, or the first field
   with an error, into view and puts the keyboard focus on it.

   It also makes the links in an error summary (partials/error-summary) land
   on the field itself rather than just jumping the page.
   ========================================================================== */

// --- MOVE ONE FIELD INTO VIEW AND FOCUS IT ---
// The whole group is centred so its label and message stay visible, not
// just the box. A radio card group focuses its first radio.
function showField(target) {
    var group = target.closest('.form-group, fieldset') || target;
    var field = target;

    if (!target.matches('input, select, textarea')) {
        field = target.querySelector('input:not([type="hidden"]):not([disabled]), select, textarea');
    }

    group.scrollIntoView({ block: 'center' });

    if (field) {
        field.focus({ preventScroll: true });
    }
}

document.addEventListener('DOMContentLoaded', function () {

    // --- SUMMARY LINKS ---
    var links = document.querySelectorAll('[data-error-summary] a[href^="#"]');

    for (var i = 0; i < links.length; i++) {
        links[i].addEventListener('click', function (event) {
            var target = document.getElementById(this.getAttribute('href').slice(1));

            if (target) {
                event.preventDefault();
                showField(target);
            }
        });
    }

    // --- ON LOAD ---
    // The password dialog reopens itself with its own errors (modal.js), so
    // the page behind it is left alone.
    if (document.querySelector('dialog[data-open]')) {
        return;
    }

    var summary = document.querySelector('[data-error-summary]');

    if (summary) {
        summary.scrollIntoView({ block: 'center' });
        summary.focus({ preventScroll: true });
        return;
    }

    // No summary: a short form. Go to the first message the server printed.
    var message = document.querySelector('.error-msg.show');

    if (message === null) {
        // No error at all: a fresh form. Put the cursor in its first field
        // (data-autofocus), but only with a mouse. On a phone that would open
        // the keyboard over half the page before the student has read it.
        var first = document.querySelector('[data-autofocus]');

        if (first && window.matchMedia('(pointer: fine)').matches) {
            first.focus();
        }
        return;
    }

    var group = message.closest('.form-group, fieldset');
    var invalid = group ? group.querySelector('.input-error') : null;

    if (invalid) {
        showField(invalid);
    } else if (group) {
        showField(group);
    } else {
        message.scrollIntoView({ block: 'center' });
    }
});
