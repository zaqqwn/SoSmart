@extends('layouts.app')

@section('title', 'Order #'.$order->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}?v={{ filemtime(public_path('css/orders.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
    {{-- For the payment status badge colours. --}}
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}?v={{ filemtime(public_path('css/payments.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <p class="back-link"><a href="{{ route('selling.orders.index') }}">&larr; All incoming orders</a></p>

    <div class="detail-grid">

        {{-- ================= WHAT WAS ORDERED ================= --}}
        <article class="detail-main">

            <div class="order-head">
                <div>
                    <span class="eyebrow-label">Order #{{ $order->id }}</span>
                    <h1>{{ $order->sourceLabel() }}</h1>
                </div>
                @include('partials.order-status', ['status' => $order->status, 'viewer' => 'seller'])
            </div>

            {{-- --- WHOSE MOVE IT IS --- --}}
            {{--
                Written from the seller's point of view. The buyer's copy of
                this page says the opposite thing about the same status, which
                is exactly why the two controllers are separate.
            --}}
            <div class="next-step @if ($order->needsSellerAction()) is-yours @endif">
                @switch($order->status)
                    @case('pending')
                        <p>
                            <strong>Your move.</strong>
                            {{ $order->buyer->user->name }} wants this. Accept it and they can pay you
                            {{ $order->displayTotal() }}, or decline if you cannot do it.
                        </p>
                        @break
                    @case('accepted')
                        <p>
                            @if ($order->payment?->isPending())
                            <strong>Your move.</strong> A receipt is ready. Check that {{ $order->displayTotal() }}
                            reached your bank account, then verify the payment below.
                            @elseif ($order->payment?->isRejected())
                            You rejected the receipt. Waiting for {{ $order->buyer->user->name }} to upload a replacement.
                            @else
                            Waiting for {{ $order->buyer->user->name }} to pay and upload their receipt.
                            You will be asked to check it before the work starts.
                            @endif
                        </p>
                        @break
                    @case('in_progress')
                        <p>
                            <strong>Your move.</strong>
                            Payment is verified, so the money is with you. Do the job, then mark it
                            delivered.
                        </p>
                        @break
                    @case('delivered')
                        <p>
                            Waiting for {{ $order->buyer->user->name }} to confirm they received it.
                            The order is completed when the buyer confirms receipt.
                        </p>
                        @break
                    @case('completed')
                        <p>Finished and confirmed by {{ $order->buyer->user->name }}.</p>
                        @break
                    @case('cancelled')
                        <p>This order was cancelled. Nothing further will happen to it.</p>
                        @break
                @endswitch
            </div>

            {{-- --- WHAT THE BUYER ASKED FOR --- --}}
            @if ($order->notes)
                <div class="order-notes buyer-note">
                    <h2>Note from {{ $order->buyer->user->name }}</h2>
                    <p>{{ $order->notes }}</p>
                </div>
            @endif

            @if ($order->review)
                @include('partials.order-review', ['review' => $order->review, 'heading' => 'Buyer review'])
            @endif

            @if (in_array($order->status, ['accepted', 'in_progress', 'delivered'], true) && $order->buyer->default_delivery_location)
                <div class="order-notes buyer-note">
                    <h2>@include('partials.ui-icon', ['name' => 'pin']) Buyer's meeting point</h2>
                    <p>{{ $order->buyer->default_delivery_location }}</p>
                    @if ($order->buyer->delivery_notes)
                        <p>{{ $order->buyer->delivery_notes }}</p>
                    @endif
                    <p class="field-hint">Current profile preference. Check the order note for a different arrangement.</p>
                </div>
            @endif

            @if ($order->status === 'accepted' && $order->payment?->isPending())
                <section class="payment-review" aria-labelledby="review-heading">
                    <div class="review-heading">
                        <span class="attention-symbol">@include('partials.ui-icon', ['name' => 'shield'])</span>
                        <div><span class="eyebrow-label">Payment check</span><h2 id="review-heading">Verify the transfer</h2></div>
                    </div>
                    <p class="review-instructions">Check your banking app for <strong>{{ $order->displayTotal() }}</strong>
                        from this buyer. A screenshot alone does not confirm that the money arrived.</p>
                    <a class="receipt-preview" href="{{ route('payments.receipt', $order) }}" target="_blank" rel="noopener">
                        <img src="{{ route('payments.receipt', $order) }}" alt="Payment receipt uploaded by {{ $order->buyer->user->name }}">
                        <span>Open full-size receipt @include('partials.ui-icon', ['name' => 'arrow'])</span>
                    </a>
                    @error('receipt_version')<p class="error-msg show">Check the receipt above, then verify or reject it again.</p>@enderror
                    <div class="review-actions">
                        <button type="button" class="btn btn-primary" data-dialog="verifyPaymentDialog">
                            @include('partials.ui-icon', ['name' => 'check']) Verify payment
                        </button>
                        <button type="button" class="btn btn-danger" data-dialog="rejectReceiptDialog">
                            @include('partials.ui-icon', ['name' => 'warning']) Reject receipt
                        </button>
                    </div>
                    <p class="field-hint">Verify starts the work automatically. Reject lets the buyer upload another receipt.</p>
                </section>
            @endif

        </article>

        {{-- ================= BUYER, SUMMARY, ACTIONS ================= --}}
        <aside class="detail-side">

            <div class="seller-card">
                <h2>Ordered by</h2>
                <p class="seller-name">{{ $order->buyer->user->name }}</p>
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
                        <dt>You receive</dt>
                        <dd>{{ $order->displayTotal() }}</dd>
                    </div>
                </dl>
            </div>

            {{-- --- WHAT THE BUYER SENT --- --}}
            {{-- Summary remains visible after the review is complete. --}}
            @if ($order->payment)
                <div class="seller-card">
                    <h2>Payment</h2>
                    @include('partials.payment-status', ['payment' => $order->payment])
                    <a href="{{ route('payments.receipt', $order) }}" target="_blank"
                       class="receipt-link-inline">View the receipt</a>
                </div>
            @endif

            {{-- --- ACTIONS --- --}}
            {{--
                Each button appears only when the model says the move is legal.
                The controller checks again on submit: the buyer may have
                cancelled while this page sat open.
            --}}
            @if ($order->status === 'pending')
                <form method="POST" action="{{ route('selling.orders.accept', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-block">Accept this order</button>
                </form>

                <form method="POST" action="{{ route('selling.orders.decline', $order) }}"
                      onsubmit="return confirm('Decline this order? It cannot be undone.');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-block">Decline</button>
                    <p class="form-footnote">
                        You can only decline before accepting. After that the buyer may already have paid.
                    </p>
                </form>
            @endif

            @if ($order->status === 'in_progress')
                <form method="POST" action="{{ route('selling.orders.delivered', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-block">Mark as delivered</button>
                    <p class="form-footnote">
                        The buyer confirms receipt next to complete the order.
                    </p>
                </form>
            @endif

        </aside>

    </div>

</div>

@if ($order->status === 'accepted' && $order->payment?->isPending())
    {{-- Reuses the same native, keyboard-accessible dialog component as the
         profile password popup. Only the confirmation content is different. --}}
    <dialog id="verifyPaymentDialog" class="modal confirm-modal" aria-labelledby="verify-payment-title">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'shield'])</span>
            <div>
                <span class="eyebrow-label">Final bank check</span>
                <h2 id="verify-payment-title">Verify this payment?</h2>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>

        <div class="modal-body confirm-modal-body">
            <p>Only continue if <strong>{{ $order->displayTotal() }}</strong> has reached your banking account.</p>
            <div class="confirm-modal-note">
                @include('partials.ui-icon', ['name' => 'check'])
                <span>
                    The order will move to <strong>In progress</strong> immediately so you can begin the work.
                </span>
            </div>

            <form method="POST" action="{{ route('selling.payments.verify', $order) }}" class="modal-actions">
                @csrf
                <input type="hidden" name="receipt_version" value="{{ $order->payment->receiptVersion() }}">
                <button type="button" class="btn btn-secondary" data-close>Go back</button>
                <button type="submit" class="btn btn-primary">
                    @include('partials.ui-icon', ['name' => 'check']) Confirm payment
                </button>
            </form>
        </div>
    </dialog>

    <dialog id="rejectReceiptDialog" class="modal confirm-modal confirm-modal-danger"
            aria-labelledby="reject-receipt-title">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span>
            <div>
                <span class="eyebrow-label">Receipt problem</span>
                <h2 id="reject-receipt-title">Reject this receipt?</h2>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>

        <div class="modal-body confirm-modal-body">
            <p>Reject only when the transfer cannot be confirmed in your banking account.</p>
            <div class="confirm-modal-note">
                @include('partials.ui-icon', ['name' => 'warning'])
                <span>
                    The order will remain <strong>Accepted</strong> and the buyer will be asked to upload a new receipt.
                </span>
            </div>

            <form method="POST" action="{{ route('selling.payments.reject', $order) }}" class="modal-actions">
                @csrf
                <input type="hidden" name="receipt_version" value="{{ $order->payment->receiptVersion() }}">
                <button type="button" class="btn btn-secondary" data-close>Go back</button>
                <button type="submit" class="btn btn-danger">
                    @include('partials.ui-icon', ['name' => 'warning']) Reject receipt
                </button>
            </form>
        </div>
    </dialog>
@endif

@endsection

@section('scripts')
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
