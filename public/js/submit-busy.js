/*
 | SoSmart - submit-busy.js
 | Loaded by all three layouts.
 |
 | When a form that changes something (method="post") is sent:
 |   1. the button that sent it shows a spinning ring (.is-busy, main.css), so
 |      the student knows the tap worked while the next page loads; and
 |   2. any second submit of the same form is refused, so a double tap on
 |      "Place order" or "Accept request" cannot send it twice.
 |
 | The server still decides everything; this only stops accidental repeats.
 |
 | The button is NOT given `disabled`: a disabled button's name and value are
 | left out of the form data, and some forms need them. aria-disabled tells a
 | screen reader instead.
 |
 | Listening on `document` means this runs after a form's own submit handler
 | (for example the confirm() on Decline order). If that handler cancelled
 | the submit, nothing is marked busy.
 */
(function () {
    document.addEventListener('submit', function (event) {
        var form = event.target;

        // GET forms (searches) change nothing, and a new tab never leaves
        // this page, so neither needs guarding.
        if (form.method !== 'post' || form.target === '_blank') {
            return;
        }

        // Already sent once: refuse the repeat.
        if (form.hasAttribute('data-busy')) {
            event.preventDefault();
            return;
        }

        // Another handler cancelled this submit (e.g. "Cancel" on confirm).
        if (event.defaultPrevented) {
            return;
        }

        form.setAttribute('data-busy', '');

        // The button that was pressed; pressing Enter in a field gives the
        // form's first submit button, or none in an older browser.
        var button = event.submitter || form.querySelector('[type="submit"], button:not([type])');

        if (button) {
            button.classList.add('is-busy');
            button.setAttribute('aria-disabled', 'true');
        }
    });

    // --- BACK BUTTON ---
    // Going Back can show this page again from the browser's memory, exactly
    // as it was left: busy. Undo that so the form can be used again.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('form[data-busy]').forEach(function (form) {
            form.removeAttribute('data-busy');
        });

        document.querySelectorAll('.is-busy').forEach(function (button) {
            button.classList.remove('is-busy');
            button.removeAttribute('aria-disabled');
        });
    });
})();
