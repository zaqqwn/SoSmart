@php
    $effectiveStatus = $broadcast->effectiveStatus();
@endphp
<span class="transaction-status transaction-broadcast-{{ $effectiveStatus }}">
    {{ ucfirst($effectiveStatus) }}
</span>
