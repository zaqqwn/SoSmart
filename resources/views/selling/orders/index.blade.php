@extends('layouts.app')

@section('title', 'Incoming orders')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}?v={{ filemtime(public_path('css/orders.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}?v={{ filemtime(public_path('css/payments.css')) }}">
@endsection

@section('subnav')
    @include('partials.selling-nav')
@endsection

@section('content')

<div class="wrapper">

    <div class="browse-header">
        <h1>Incoming orders</h1>
        <p class="page-intro">
            @if ($actionCount > 0)
                {{ $actionCount }} {{ $actionCount === 1 ? 'order needs' : 'orders need' }} something from you.
            @else
                Nothing is waiting on you right now.
            @endif
        </p>
    </div>

    {{-- ================= FILTERS ================= --}}
    <nav class="category-tabs filter-tabs" aria-label="Filter orders">
        <a href="{{ route('selling.orders.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">
            All
        </a>
        <a href="{{ route('selling.orders.index', ['filter' => 'action']) }}"
           class="category-tab @if ($filter === 'action') is-active @endif">
            Your move <span class="tab-count">{{ $actionCount }}</span>
        </a>
        <a href="{{ route('selling.orders.index', ['filter' => 'open']) }}"
           class="category-tab @if ($filter === 'open') is-active @endif">
            Open <span class="tab-count">{{ $counts['open'] }}</span>
        </a>
        <a href="{{ route('selling.orders.index', ['filter' => 'completed']) }}"
           class="category-tab @if ($filter === 'completed') is-active @endif">
            Completed <span class="tab-count">{{ $counts['completed'] }}</span>
        </a>
        <a href="{{ route('selling.orders.index', ['filter' => 'cancelled']) }}"
           class="category-tab @if ($filter === 'cancelled') is-active @endif">
            Cancelled <span class="tab-count">{{ $counts['cancelled'] }}</span>
        </a>
    </nav>

    {{-- ================= THE LIST ================= --}}
    @if ($orders->isEmpty())

        <div class="empty-state">
            @include('partials.empty-scene', ['scene' => 'bell'])
            <h2>No orders here</h2>
            <p>
                @if ($filter === 'action')
                    You are all caught up. We will show new requests and receipts here.
                @elseif ($filter === 'open')
                    Nobody has an order open with you at the moment.
                @elseif ($filter === 'all')
                    Nobody has ordered from you yet.
                @else
                    No {{ $filter }} orders.
                @endif
            </p>
            <a href="{{ route('selling.index') }}" class="btn btn-secondary">Back to my items</a>
        </div>

    @else

        <div class="order-list">
            @foreach ($orders as $order)
                <article class="order-row @if ($order->needsSellerAction()) needs-action @endif">

                    <div class="order-main">
                        <h2 class="order-title">
                            <a href="{{ route('selling.orders.show', $order) }}">{{ $order->sourceLabel() }}</a>
                        </h2>
                        {{-- The buyer's name stays: a seller needs to know who
                             is asking. The order number is on the order page. --}}
                        <p class="order-meta">{{ $order->buyer->user->userName }} &middot; {{ $order->orderDate?->format('j M, g:ia') }}</p>
                        @include('partials.order-turn', ['order' => $order, 'viewer' => 'seller'])
                    </div>

                    <div class="order-side">
                        @include('partials.order-status', ['status' => $order->orderStatus, 'viewer' => 'seller'])
                        @include('partials.order-lights', ['order' => $order, 'mini' => true, 'yours' => $order->needsSellerAction()])
                        <p class="order-amount">
                            {{ $order->displayTotal() }}
                            @if ($order->orderQuantity > 1)
                                <span class="order-qty">&times;{{ $order->orderQuantity }}</span>
                            @endif
                        </p>
                    </div>

                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $orders])

    @endif

</div>

@endsection
