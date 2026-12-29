@php($status = $urgentRequest->effectiveStatus())
<span class="transaction-status transaction-urgent-request-{{ $status->value }}">
    {{ $status->label() }}
</span>
