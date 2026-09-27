@php
    $labels = [
        'pending' => 'Waiting for seller',
        'accepted' => 'Accepted',
        'in_progress' => 'In progress',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
@endphp
<span class="transaction-status transaction-order-{{ $status }}">
    {{ $labels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}
</span>
