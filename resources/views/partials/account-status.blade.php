@php
    $labels = [
        'verified' => 'Verified',
        'unverified' => 'Unverified',
        'suspended' => 'Suspended',
    ];
@endphp
<span class="account-status account-status-{{ $status }}">
    <span class="account-status-dot" aria-hidden="true"></span>
    {{ $labels[$status] ?? ucfirst($status) }}
</span>
