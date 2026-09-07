@extends('layouts.app')

@section('title', 'Order #'.$order->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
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
            <div class="next-step">
                @switch($order->status)
                    @case('pending')
                        <p>Waiting for {{ $order->seller->user->name }} to accept. You will be able to pay once they do.</p>
                        @break
                    @case('accepted')
                        <p>
                            {{ $order->seller->user->name }} accepted your order. Pay
                            {{ $order->displayTotal() }} by DuitNow QR and upload the receipt so they can start.
                        </p>
                        @break
                    @case('in_progress')
                        <p>Your payment was verified and {{ $order->seller->user->name }} is working on it now.</p>
                        @break
                    @case('delivered')
                        <p>
                            {{ $order->seller->user->name }} marked this delivered. Confirm you received it.
                            If you do not, the system closes the order automatically after
                            {{ \App\Models\Order::AUTO_COMPLETE_AFTER_MINUTES }} minutes.
                        </p>
                        @break
                    @case('completed')
                        <p>This order is complete.</p>
                        @break
                    @case('cancelled')
                        <p>You cancelled this order before payment was verified.</p>
                        @break
                @endswitch
            </div>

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
