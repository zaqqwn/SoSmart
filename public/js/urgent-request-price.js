/* ==========================================================================
   SoSmart - urgent-request-price.js
   The RM3 / RM5 / RM10 / Other chips on the Create Urgent Request form.

   The chips are a shortcut for the required `urgentReqCompensation` (price) field: a
   quick pick writes its amount into the (hidden) number box, and "Other"
   reveals the box so the student can type their own. Without JavaScript the
   box is simply shown and typed into, so nothing is lost. The box has no
   `required` attribute because a hidden required field blocks the submit
   silently; the server's "Choose how much you will pay" message covers it.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    var picker = document.querySelector('[data-offer-picker]');

    if (picker === null) {
        return;
    }

    var chips = picker.querySelectorAll('[data-offer]');
    var box = picker.querySelector('[data-offer-amount]');
    var input = box.querySelector('input');

    function select(chip) {
        for (var i = 0; i < chips.length; i++) {
            chips[i].classList.toggle('is-on', chips[i] === chip);
        }
    }

    for (var i = 0; i < chips.length; i++) {
        chips[i].addEventListener('click', function () {
            var amount = this.getAttribute('data-offer');

            // Tapping the chip that is already on clears the price.
            if (this.classList.contains('is-on')) {
                select(null);
                input.value = '';
                box.classList.add('is-hidden');
                return;
            }

            select(this);

            if (amount === 'other') {
                input.value = '';
                box.classList.remove('is-hidden');
                input.focus();
            } else {
                input.value = amount;
                box.classList.add('is-hidden');
            }
        });
    }

    // Typing a value by hand unmarks the quick picks unless it matches one.
    input.addEventListener('input', function () {
        var match = null;

        for (var i = 0; i < chips.length; i++) {
            if (chips[i].getAttribute('data-offer') === input.value) {
                match = chips[i];
            }
        }

        select(match || picker.querySelector('[data-offer="other"]'));
    });
});
