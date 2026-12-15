@if ($payment === null)
    <span class="transaction-status transaction-payment-none">Not submitted</span>
@else
    @php
        $labels = [
            'pending' => 'Pending check',
            'verified' => 'Verified',
            'rejected' => 'Rejected',
        ];
    @endphp
    <span class="transaction-status transaction-payment-{{ $payment->paymentStatus }}">
        {{ $labels[$payment->paymentStatus] ?? ucfirst($payment->paymentStatus) }}
    </span>
@endif
