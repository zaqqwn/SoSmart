/* ==========================================================================
   SMEB - broadcast-offer.js
   The RM3 / RM5 / RM10 / Other chips on the Create Broadcast form.

   The chips are a shortcut for the one optional `compensation` field: a
   quick pick writes its amount into the (hidden) number box, and "Other"
   reveals the box so the student can type their own. Without JavaScript the
   box is simply shown and typed into, so nothing is lost.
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

            // Tapping the chip that is already on clears the offer.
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
