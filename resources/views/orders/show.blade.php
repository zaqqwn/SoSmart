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

        {{-- ================= PROGRESS ================= --}}
        <article class="detail-main">
            <div class="order-head">
                <div>
                    <span class="eyebrow-label">Order #{{ $order->id }}</span>
                    <h1>{{ $order->sourceLabel() }}</h1>
                </div>
                @include('partials.order-status', ['status' => $order->status])
            </div>

            <div class="order-progress">

                @if ($order->status === 'cancelled')

                    <p class="cancelled-note">
                        This order was cancelled. Nothing further will happen to it.
                    </p>

                @else
                    @php
                        // The lifecycle as the buyer experiences it. The index
                        // of the current status decides which steps are done.
                        $steps = [
                            'pending'     => 'Order placed',
                            'accepted'    => 'Seller accepted',
                            'in_progress' => 'Payment verified, work started',
                            'delivered'   => 'Delivered by seller',
                            'completed'   => 'You confirmed receipt',
                        ];
                        $order_of = array_flip(array_keys($steps));
                        $current  = $order_of[$order->status];
                    @endphp

                    <ol class="timeline">
                        @foreach ($steps as $key => $label)
                            @php $index = $order_of[$key]; @endphp
                            <li class="timeline-step
                                @if ($index < $current) is-done
                                @elseif ($index === $current) is-current
                                @endif">
                                <span class="timeline-dot" aria-hidden="true"></span>
                                <span class="timeline-label">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

            </div>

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

            <div class="seller-card">
                <h2>Sold by</h2>
                <p class="seller-name">{{ $order->seller->user->name }}</p>
            </div>

            <div class="seller-card">
                <h2>Summary</h2>
                <dl class="summary-list">
                    <div>
                        <dt>Placed</dt>
                        <dd>{{ $order->order_date?->format('j M Y, g:ia') }}</dd>
                    </div>
                    <div>
                        <dt>Unit price</dt>
                        <dd>RM{{ $order->agreed_price }}</dd>
                    </div>
                    @if ($order->selected_option)
                        <div>
                            <dt>Selected option</dt>
                            <dd>{{ $order->selected_option }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Quantity</dt>
                        <dd>{{ $order->quantity }}</dd>
                    </div>
                    <div class="summary-total">
                        <dt>Total</dt>
                        <dd>{{ $order->displayTotal() }}</dd>
                    </div>
                </dl>

                @if ($order->notes)
                    <div class="order-notes">
                        <h2>Your note</h2>
                        <p>{{ $order->notes }}</p>
                    </div>
                @endif
            </div>

            {{-- --- ACTIONS --- --}}
            {{--
                Each button is only rendered when the model says the move is
                legal. The controller checks again on submit, because the
                seller may have changed the order since this page loaded.
            --}}
            {{-- UC09 Make Payment. Payment is only possible while the order is accepted,
                 and only until a receipt is with the seller or verified. --}}
            @if ($order->status === 'accepted' && ! $order->payment?->isPending())
                <a href="{{ route('payments.create', $order) }}" class="btn btn-primary btn-block">
                    {{ $order->payment?->isRejected() ? 'Upload a new receipt' : 'Pay '.$order->displayTotal() }}
                </a>
            @endif

            @if ($order->payment)
                <div class="seller-card">
                    <h2>Payment</h2>
                    @include('partials.payment-status', ['payment' => $order->payment])
                    <a href="{{ route('payments.receipt', $order) }}" target="_blank"
                       class="receipt-link-inline">View your receipt</a>
                </div>
            @endif

            @if ($order->status === 'delivered')
                <form method="POST" action="{{ route('orders.received', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-block">I received this</button>
                </form>
            @endif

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
