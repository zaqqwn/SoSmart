{{--
    One line on an order-list row saying whose move it is.

    Expects:
        $order  - with payment and the other party's user loaded
        $viewer - 'buyer' or 'seller'

    Your move  -> amber, starts with "Your move:", and the row gets the amber
                  edge (needsSellerAction / needsBuyerAction).
    Their move -> grey "Waiting for ..." so the row stays quiet.

    The words come from Order::stepWords() (lang/en/order-steps.php), the
    same source as the "next step" panel on each side's order page, so the
    list and the detail never disagree. Completed and cancelled orders print
    nothing: nobody has a move left. A buyer's pending order prints nothing
    either, because its badge already says "Waiting for seller".
--}}
@php
    $words = $order->stepWords($viewer);
    $yours = $words['yours'];
    $text  = $words['row'];
@endphp

@if ($text !== null)
    <p class="order-turn @if ($yours) is-yours @endif">
        @if ($yours)<strong>Your move:</strong> @endif{{ $text }}
    </p>
@endif
