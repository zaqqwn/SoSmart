{{--
    The badge for a payment's state.

    Expects: $payment

    Separate from partials/order-status because these are different things: an
    order has six lifecycle states, a payment has three, and only the seller's
    verification connects them.
--}}
@switch($payment->paymentStatus)

    @case('pending')
        <span class="status-badge status-pay-pending">Waiting to be checked</span>
        @break

    @case('verified')
        <span class="status-badge status-pay-verified">Payment confirmed</span>
        @break

    @case('rejected')
        <span class="status-badge status-pay-rejected">Receipt rejected</span>
        @break

@endswitch
