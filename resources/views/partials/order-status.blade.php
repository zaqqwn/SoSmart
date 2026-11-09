{{--
    The coloured badge for an order's status.

    Expects: $status - the orders.status column.
             $viewer - optional, 'buyer' (default) or 'seller'.

    One file decides how every status is worded and coloured, so the list, the
    detail page and the seller's screens can never drift apart. The database
    stores 'in_progress'; only this file knows it is shown as "In progress".

    The badge names the stage. Whose move it is comes from the amber row
    marker (partials/order-turn), which is why no badge here is amber.
    'pending' is the one stage worded differently per side: "Waiting for
    seller" is true for the buyer, but to the seller it is a new order.
--}}
@switch($status)

    @case('pending')
        <span class="status-badge status-pending">{{ ($viewer ?? 'buyer') === 'seller' ? 'New order' : 'Waiting for seller' }}</span>
        @break

    @case('accepted')
        <span class="status-badge status-accepted">Accepted</span>
        @break

    @case('in_progress')
        <span class="status-badge status-progress">In progress</span>
        @break

    @case('delivered')
        <span class="status-badge status-delivered">Delivered</span>
        @break

    @case('completed')
        <span class="status-badge status-completed">Completed</span>
        @break

    @case('cancelled')
        <span class="status-badge status-cancelled">Cancelled</span>
        @break

    {{-- Unreachable while the enum holds, but better than printing nothing. --}}
    @default
        <span class="status-badge">{{ $status }}</span>

@endswitch
