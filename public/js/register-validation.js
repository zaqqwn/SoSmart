/* ==========================================================================
   SoSmart - register-validation.js
   Shows an error under each field while the user is typing.

   IMPORTANT: this is for feedback only. Every rule below is also enforced in
   RegisterController::store(), because anyone can switch JavaScript off or
   post straight to the endpoint. If you change a rule here, change it there
   too.
   ========================================================================== */

var STUDENT_DOMAIN = '@student.uitm.edu.my';

// Letters, spaces, and the punctuation that appears in real Malaysian names:
// apostrophes (Nur'ain), hyphens (Siti-Aishah), full stops (Md.) and the
// slash in "a/l" and "a/p".
var NAME_PATTERN = /^[A-Za-zÀ-ɏ\s.'\/-]+$/;

// --- ONE CHECK PER FIELD ---
// Each returns an error message, or null when the value is acceptable.

function checkName(value) {
    if (value.trim() === '') {
        return 'Enter your full name.';
    }
    if (/[0-9]/.test(value)) {
        return 'A name cannot contain numbers.';
    }
    if (!NAME_PATTERN.test(value)) {
        return 'Letters, spaces, apostrophes and hyphens only.';
    }
    return null;
}

function checkMatric(value) {
    if (value === '') {
        return 'Enter your matric number.';
    }
    if (!/^[0-9]+$/.test(value)) {
        return 'Digits only.';
    }
    if (value.length !== 10) {
        return 'A matric number is exactly 10 digits - you have ' + value.length + '.';
    }
    return null;
}

function checkEmail(value) {
    var address = value.trim().toLowerCase();

    if (address === '') {
        return 'Enter your UiTM student email.';
    }
    if (address.indexOf('@') === -1) {
        return 'That does not look like an email address.';
    }
    if (address.slice(-STUDENT_DOMAIN.length) !== STUDENT_DOMAIN) {
        return 'Your address must end with ' + STUDENT_DOMAIN;
    }
    if (address.slice(0, address.length - STUDENT_DOMAIN.length) === '') {
        return 'Add the part before the @.';
    }
    return null;
}

function checkPassword(value) {
    if (value === '') {
        return 'Choose a password.';
    }
    if (value.length < 8) {
        return 'At least 8 characters - you have ' + value.length + '.';
    }
    if (!/[A-Za-z]/.test(value)) {
        return 'Include at least one letter.';
    }
    if (!/[0-9]/.test(value)) {
        return 'Include at least one number.';
    }
    return null;
}

function checkConfirmation(value) {
    if (value === '') {
        return 'Repeat your password.';
    }
    if (value !== document.getElementById('userPass').value) {
        return 'The two passwords do not match.';
    }
    return null;
}

// --- SHOW OR CLEAR THE MESSAGE UNDER ONE FIELD ---

function showResult(input, message) {
    var box = document.getElementById(input.id + 'Error');

    if (message === null) {
        input.classList.remove('input-error');
        input.classList.add('input-ok');
        box.classList.remove('show');
        box.textContent = '';
    } else {
        input.classList.add('input-error');
        input.classList.remove('input-ok');
        box.textContent = message;
        box.classList.add('show');
    }
}

// --- WIRE EVERY FIELD UP ---

document.addEventListener('DOMContentLoaded', function () {

    var fields = [
        { id: 'userName', check: checkName },
        { id: 'matricNo', check: checkMatric },
        { id: 'userEmail', check: checkEmail },
        { id: 'userPass', check: checkPassword },
        { id: 'userPass_confirmation', check: checkConfirmation }
    ];

    for (var i = 0; i < fields.length; i++) {
        wireField(fields[i].id, fields[i].check);
    }

    function wireField(id, check) {
        var input = document.getElementById(id);

        if (input === null) {
            return;
        }

        function validate() {
            showResult(input, check(input.value));
        }

        input.addEventListener('input', validate);
        input.addEventListener('blur', validate);

        // Typing a new password changes whether the confirmation still matches.
        if (id === 'userPass') {
            input.addEventListener('input', function () {
                var confirmation = document.getElementById('userPass_confirmation');

                if (confirmation.value !== '') {
                    showResult(confirmation, checkConfirmation(confirmation.value));
                }
            });
        }
    }

});
