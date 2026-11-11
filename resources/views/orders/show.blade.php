@extends('layouts.app')

@section('title', 'Order #'.$order->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}?v={{ filemtime(public_path('css/orders.css')) }}">
    {{-- For the payment status badge colours. --}}
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}?v={{ filemtime(public_path('css/payments.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <p class="back-link"><a href="{{ route('orders.index') }}">&larr; All my orders</a></p>

    <div class="detail-grid">

        {{-- ================= WHERE THE ORDER IS ================= --}}
        <article class="detail-main">
            @include('partials.order-head', ['order' => $order, 'viewer' => 'buyer'])

            {{-- The badge keeps the status in words for screen readers and tests. --}}
            <p class="visually-hidden">Status: @include('partials.order-status', ['status' => $order->status])</p>

            {{-- --- WHAT THE BUYER SHOULD DO NOW --- --}}
            {{-- Amber with "Your move." when the buyer is holding the order up,
                 the same treatment the seller's page uses. --}}
            <div class="next-step @if ($order->needsBuyerAction()) is-yours @endif">
                @switch($order->status)
                    @case('pending')
                        <p>Waiting for {{ $order->seller->user->name }} to accept. You will be able to pay once they do.</p>
                        @break
                    @case('accepted')
                        @if ($order->payment?->isPending())
                            <p>
                                Your receipt is with {{ $order->seller->user->name }}. The work starts
                                as soon as they confirm the transfer arrived.
                            </p>
                        @elseif ($order->payment?->isRejected())
                            <p>
                                <strong>Your move.</strong>
                                {{ $order->seller->user->name }} could not match your receipt to a
                                transfer. Check the amount and upload it again.
                            </p>
                        @else
                            <p>
                                <strong>Your move.</strong>
                                {{ $order->seller->user->name }} accepted your order. Pay
                                {{ $order->displayTotal() }} by DuitNow QR and upload the receipt so they can start.
                            </p>
                        @endif
                        @break
                    @case('in_progress')
                        <p>Your payment was verified and {{ $order->seller->user->name }} is working on it now.</p>
                        @break
                    @case('delivered')
                        <p>
                            <strong>Your move.</strong>
                            {{ $order->seller->user->name }} marked this delivered. Confirm you received it.
                            The order is completed when you confirm receipt.
                        </p>
                        @break
                    @case('completed')
                        <p>
                            This order is complete.
                            {{ $order->review ? 'Your review has been submitted.' : 'Share your experience to help other students choose.' }}
                        </p>
                        @break
                    @case('cancelled')
                        <p>This order was cancelled before payment was verified.</p>
                        @break
                @endswitch
            </div>

            {{-- --- UC11 LEAVE REVIEW --- --}}
            @if ($order->canBeReviewed())
                <section class="review-panel" aria-labelledby="review-form-heading">
                    <div class="review-panel-heading">
                        <span class="order-review-icon">@include('partials.ui-icon', ['name' => 'star'])</span>
                        <div>
                            <span class="eyebrow-label">One review per completed order</span>
                            <h2 id="review-form-heading">How was {{ $order->seller->user->name }}?</h2>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('reviews.store', $order) }}">
                        @csrf

                        <fieldset class="review-rating-group @error('rating') has-error @enderror">
                            <legend>Your rating <span aria-hidden="true">*</span></legend>
                            <div class="review-rating-options">
                                @foreach ([1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'] as $value => $label)
                                    <label class="review-rating-choice">
                                        <input type="radio" name="rating" value="{{ $value }}"
                                               @if ($loop->first) id="rating" @endif
                                               @checked((string) old('rating') === (string) $value)>
                                        <span>
                                            <b aria-hidden="true">&#9733;</b>
                                            <strong>{{ $value }}</strong>
                                            <small>{{ $label }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('rating')<span class="error-msg show">{{ $message }}</span>@enderror
                        </fieldset>

                        <div class="form-group">
                            <label for="review_text">Written review <span class="label-hint">(optional)</span></label>
                            <textarea id="review_text" name="review_text"
                                      class="input-field @error('review_text') input-error @enderror"
                                      rows="4" maxlength="1000"
                                      placeholder="What went well? What should another student know?">{{ old('review_text') }}</textarea>
                            @error('review_text')<span class="error-msg show">{{ $message }}</span>@enderror
                            <span class="field-hint">Keep it honest and relevant to this order. Your review is final after submission.</span>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            @include('partials.ui-icon', ['name' => 'star']) Submit review
                        </button>
                    </form>
                </section>
            @elseif ($order->review)
                @include('partials.order-review', ['review' => $order->review, 'heading' => 'Your review'])
            @endif

        </article>

        {{-- ================= SUMMARY AND ACTIONS ================= --}}
        <aside class="detail-side">

            {{-- --- ACTIONS --- --}}
            {{--
                First, so a thumb finds them. Each button is only rendered
                when the model says the move is legal. The controller checks
                again on submit, because the seller may have changed the order
                since this page loaded.
            --}}
            {{-- UC09 Make Payment. Payment is only possible while the order is accepted,
                 and only until a receipt is with the seller or verified. --}}
            @if ($order->status === 'accepted' && ! $order->payment?->isPending())
                <a href="{{ route('payments.create', $order) }}" class="btn btn-primary btn-block">
                    @if ($order->payment?->isRejected())
                        Upload a new receipt
                    @else
                        Pay now <span class="btn-value">{{ $order->displayTotal() }}</span>
                    @endif
                </a>
            @endif

            @if ($order->status === 'delivered')
                <form method="POST" action="{{ route('orders.received', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-block">I received this</button>
                </form>
            @endif

            @if ($order->payment)
                <div class="seller-card">
                    <h2>Payment</h2>
                    @include('partials.payment-status', ['payment' => $order->payment])
                    <a href="{{ route('payments.receipt', $order) }}" target="_blank"
                       class="receipt-link-inline">View your receipt</a>
                </div>
            @endif

            <div class="seller-card">
                <h2>Details</h2>
                <dl class="summary-list">
                    <div>
                        <dt>Seller</dt>
                        <dd>{{ $order->seller->user->name }}</dd>
                    </div>
                    <div>
                        <dt>Placed</dt>
                        <dd>{{ $order->order_date?->format('j M, g:ia') }}</dd>
                    </div>
                    @if ($order->notes)
                        <div class="summary-note">
                            <dt>Your note</dt>
                            <dd>{{ $order->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ($order->canBeCancelled())
                <form method="POST" action="{{ route('orders.cancel', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-block">Cancel this order</button>
                    <p class="form-footnote">
                        You can cancel free of charge until your payment is verified.
                    </p>
                </form>
            @endif

        </aside>

    </div>

</div>

@endsection
