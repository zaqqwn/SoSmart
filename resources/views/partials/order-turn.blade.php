{{--
    One line on an order-list row saying whose move it is.

    Expects:
        $order  - with payment and the other party's user loaded
        $viewer - 'buyer' or 'seller'

    Your move  -> amber, starts with "Your move:", and the row gets the amber
                  edge (needsSellerAction / needsBuyerAction).
    Their move -> grey "Waiting for ..." so the row stays quiet.

    The wording follows the "next step" panel on each side's order page, so
    the list and the detail never disagree. Completed and cancelled orders
    print nothing: nobody has a move left. A buyer's pending order prints
    nothing either, because its badge already says "Waiting for seller".
--}}
@php
    $yours = false;
    $text = null;

    if ($viewer === 'seller') {
        $buyerName = $order->buyer->user->name;
        $yours = $order->needsSellerAction();

        $text = match (true) {
            $order->status === 'pending' => 'accept or decline this order.',
            $order->status === 'accepted' && $order->payment?->isPending() => 'check the payment receipt.',
            $order->status === 'accepted' && $order->payment?->isRejected() => 'Waiting for '.$buyerName.' to upload a new receipt.',
            $order->status === 'accepted' && $order->payment === null => 'Waiting for '.$buyerName.' to pay.',
            $order->status === 'in_progress' => 'do the job, then mark it delivered.',
            $order->status === 'delivered' => 'Waiting for '.$buyerName.' to confirm they received it.',
            default => null,
        };
    } else {
        $sellerName = $order->seller->user->name;
        $yours = $order->needsBuyerAction();

        $text = match (true) {
            $order->status === 'accepted' && $order->payment?->isPending() => 'Waiting for '.$sellerName.' to check your receipt.',
            $order->status === 'accepted' && $order->payment?->isRejected() => 'upload a new receipt.',
            $order->status === 'accepted' && $order->payment === null => 'pay '.$order->displayTotal().' and upload the receipt.',
            $order->status === 'in_progress' => $sellerName.' is working on it.',
            $order->status === 'delivered' => 'confirm you received it.',
            default => null,
        };
    }
@endphp

@if ($text !== null)
    <p class="order-turn @if ($yours) is-yours @endif">
        @if ($yours)<strong>Your move:</strong> @endif{{ $text }}
    </p>
@endif
