@extends('layouts.app')

@section('title', 'Order #'.$order->orderID)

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
            <p class="visually-hidden">Status: @include('partials.order-status', ['status' => $order->orderStatus])</p>

            {{-- --- WHAT THE BUYER SHOULD DO NOW --- --}}
            {{-- Amber with "Your move." when the buyer is holding the order up,
                 the same treatment the seller's page uses. --}}
            {{-- Words from Order::stepWords() (lang/en/order-steps.php). --}}
            @php($stepWords = $order->stepWords('buyer'))
            <div class="next-step @if ($stepWords['yours']) is-yours @endif">
                <p>@if ($stepWords['yours'])<strong>Your move.</strong> @endif{{ $stepWords['panel'] }}</p>
            </div>

            {{-- --- UC15 LEAVE REVIEW --- --}}
            @if ($order->canBeReviewed())
                <section class="review-panel" aria-labelledby="review-form-heading">
                    <div class="review-panel-heading">
                        <span class="order-review-icon">@include('partials.ui-icon', ['name' => 'star'])</span>
                        <div>
                            <span class="eyebrow-label">One review per completed order</span>
                            <h2 id="review-form-heading">How was {{ $order->seller->user->userName }}?</h2>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('reviews.store', $order) }}">
                        @csrf

                        <fieldset class="review-rating-group @error('reviewRating') has-error @enderror">
                            <legend>Your rating <span aria-hidden="true">*</span></legend>
                            <div class="review-rating-options">
                                @foreach ([1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'] as $value => $label)
                                    <label class="review-rating-choice">
                                        <input type="radio" name="reviewRating" value="{{ $value }}"
                                               @if ($loop->first) id="reviewRating" @endif
                                               @checked((string) old('reviewRating') === (string) $value)>
                                        <span>
                                            <b aria-hidden="true">&#9733;</b>
                                            <strong>{{ $value }}</strong>
                                            <small>{{ $label }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('reviewRating')<span class="error-msg show">{{ $message }}</span>@enderror
                        </fieldset>

                        <div class="form-group">
                            <label for="reviewDesc">Written review <span class="label-hint">(optional)</span></label>
                            <textarea id="reviewDesc" name="reviewDesc"
                                      class="input-field @error('reviewDesc') input-error @enderror"
                                      rows="4" maxlength="1000"
                                      placeholder="What went well? What should another student know?">{{ old('reviewDesc') }}</textarea>
                            @error('reviewDesc')<span class="error-msg show">{{ $message }}</span>@enderror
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
            {{-- UC13 Make Payment. Payment is only possible while the order is accepted,
                 and only until a receipt is with the seller or verified. --}}
            @if (in_array($order->step(), [\App\Enums\OrderStep::AwaitingPayment, \App\Enums\OrderStep::ReceiptRejected], true))
                <a href="{{ route('payments.create', $order) }}" class="btn btn-primary btn-block">
                    @if ($order->step() === \App\Enums\OrderStep::ReceiptRejected)
                        Upload a new receipt
                    @else
                        Pay now <span class="btn-value">{{ $order->displayTotal() }}</span>
                    @endif
                </a>
            @endif

            @if ($order->step() === \App\Enums\OrderStep::Delivered)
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
                        <dd>{{ $order->seller->user->userName }}</dd>
                    </div>
                    <div>
                        <dt>Placed</dt>
                        <dd>{{ $order->orderDate?->format('j M, g:ia') }}</dd>
                    </div>
                    @if ($order->orderNotes)
                        <div class="summary-note">
                            <dt>Your note</dt>
                            <dd>{{ $order->orderNotes }}</dd>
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
