/* ==========================================================================
   SMEB - order-total.js
   Shows quantity x unit price while the buyer types.

   This is a convenience only. The price that ends up on the order is read
   from the listing row on the server, inside Order::fromListing(), so editing
   anything on this page cannot change what is charged.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    var quantity = document.getElementById('quantity');
    var total    = document.getElementById('orderTotal');

    // The order form is not rendered for your own or a paused listing.
    if (!quantity || !total) {
        return;
    }

    var unitPrice = parseFloat(quantity.getAttribute('data-unit-price'));

    function updateTotal() {
        var count = parseInt(quantity.value, 10);

        // While the box is empty or mid-edit, leave the last good total up
        // rather than flashing "RMNaN".
        if (isNaN(count) || count < 1) {
            return;
        }

        total.textContent = 'RM' + (unitPrice * count).toFixed(2);
    }

    quantity.addEventListener('input', updateTotal);
    quantity.addEventListener('change', updateTotal);

    updateTotal();
});
