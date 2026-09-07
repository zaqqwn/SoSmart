{{--
    The coloured badge for an order's status.

    Expects: $status - the orders.status column.

    One file decides how every status is worded and coloured, so the list, the
    detail page and later the seller's screens can never drift apart. The
    database stores 'in_progress'; only this file knows it is shown as
    "In progress".
--}}
@switch($status)

    @case('pending')
        <span class="status-badge status-pending">Waiting for seller</span>
        @break

    @case('accepted')
        <span class="status-badge status-accepted">Payment needed</span>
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
