@php
    $effectiveStatus = $urgentRequest->effectiveStatus();
@endphp
<span class="transaction-status transaction-urgent-request-{{ $effectiveStatus }}">
    {{ ucfirst($effectiveStatus) }}
</span>
