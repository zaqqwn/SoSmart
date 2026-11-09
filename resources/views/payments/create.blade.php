@extends('layouts.app')

@section('title', 'Pay order #'.$order->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}?v={{ filemtime(public_path('css/orders.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}?v={{ filemtime(public_path('css/payments.css')) }}">
@endsection

@section('content')

@php $payment = $order->payment; @endphp

<div class="wrapper">

    <p class="back-link"><a href="{{ route('orders.show', $order) }}">&larr; Back to the order</a></p>

    <div class="browse-header">
        <span class="eyebrow-label">Order #{{ $order->id }}</span>
        <h1>Pay {{ $order->seller->user->name }}</h1>
        <p class="page-intro">
            The system does not handle the money. You transfer it yourself, then upload the
            receipt so {{ $order->seller->user->name }} can confirm it arrived.
        </p>
    </div>

    <div class="detail-grid">

        {{-- ================= STEP 1: PAY ================= --}}
        <article class="detail-main pay-panel">

            <div class="pay-step">
                <span class="step-number">1</span>
                <div>
                    <h2>Transfer {{ $order->displayTotal() }}</h2>
                    <p class="field-hint">
                        Scan this with your banking app. Send exactly this amount &mdash;
                        the seller checks it against their own account.
                    </p>
                </div>
            </div>

            <div class="qr-holder">
                <img src="{{ asset('storage/'.$order->seller->qr_code_path) }}"
                     alt="DuitNow QR for {{ $order->seller->user->name }}">
                <p class="qr-caption">{{ $order->seller->user->name }} &middot; DuitNow</p>
            </div>

            <div class="amount-due">
                <span>Amount to transfer</span>
                <strong>{{ $order->displayTotal() }}</strong>
            </div>

            <p class="field-hint amount-note">
                {{ $order->quantity }} &times; RM{{ $order->agreed_price }}.
                @if ($order->selected_option)
                    Selected option: <strong>{{ $order->selected_option }}</strong>.
                @endif
                This figure comes from the order, so you never type it in &mdash; there is
                nothing to mistype and nothing to dispute.
            </p>

        </article>

        {{-- ================= STEP 2: UPLOAD ================= --}}
        <aside class="detail-side">

            {{-- A receipt the seller has not looked at yet. --}}
            @if ($payment && $payment->isPending())

                <div class="seller-card">
                    <h2>Waiting on the seller</h2>
                    <p class="field-hint">
                        Your receipt is with {{ $order->seller->user->name }}. The work starts
                        as soon as they confirm it.
                    </p>
                    <a href="{{ route('payments.receipt', $order) }}" target="_blank"
                       class="btn btn-secondary btn-block receipt-link">View what you sent</a>
                </div>

            @else

                {{-- Either nothing uploaded yet, or the seller rejected it. --}}
                @if ($payment && $payment->isRejected())
                    @include('partials.alert', [
                        'type' => 'danger',
                        'title' => 'Receipt rejected',
                        'message' => $order->seller->user->name.' could not match that receipt to a transfer. Check the amount and upload it again.',
                    ])
                @endif

                <form method="POST" action="{{ route('payments.store', $order) }}"
                      enctype="multipart/form-data" class="seller-card">
                    @csrf

                    <div class="pay-step">
                        <span class="step-number">2</span>
                        <div><h2>Upload your receipt</h2></div>
                    </div>

                    <div class="form-group">
                        <label for="receipt">
                            Transfer screenshot
                            <span class="label-hint">&mdash; JPG or PNG up to 4MB</span>
                        </label>
                        <input type="file" id="receipt" name="receipt"
                               accept="image/jpeg,image/png"
                               class="input-field @error('receipt') input-error @enderror" required>
                        <span class="error-msg @error('receipt') show @enderror">
                            @error('receipt'){{ $message }}@enderror
                        </span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        {{ $payment ? 'Upload a new receipt' : 'I have paid, upload receipt' }}
                    </button>

                    <p class="form-footnote">
                        Only you, {{ $order->seller->user->name }} and an administrator can see
                        this image.
                    </p>
                </form>

            @endif

        </aside>

    </div>

</div>

@endsection
