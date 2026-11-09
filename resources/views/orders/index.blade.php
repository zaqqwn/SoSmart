@extends('layouts.app')

@section('title', 'My orders')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}?v={{ filemtime(public_path('css/orders.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <div class="browse-header">
        <h1>My orders</h1>
        <p class="page-intro">Everything you have ordered, and where each one has got to.</p>
    </div>

    {{-- ================= FILTER TABS ================= --}}
    {{-- Links rather than a dropdown, so each view is its own bookmarkable url. --}}
    <nav class="category-tabs" aria-label="Filter orders">
        <a href="{{ route('orders.index', ['filter' => 'open']) }}"
           class="category-tab @if ($filter === 'open') is-active @endif">
            Open orders <span class="tab-count">{{ $counts['open'] }}</span>
        </a>
        <a href="{{ route('orders.index', ['filter' => 'completed']) }}"
           class="category-tab @if ($filter === 'completed') is-active @endif">
            Completed <span class="tab-count">{{ $counts['completed'] }}</span>
        </a>
        <a href="{{ route('orders.index', ['filter' => 'cancelled']) }}"
           class="category-tab @if ($filter === 'cancelled') is-active @endif">
            Cancelled <span class="tab-count">{{ $counts['cancelled'] }}</span>
        </a>
        <a href="{{ route('orders.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">
            All
        </a>
    </nav>

    {{-- ================= THE LIST ================= --}}
    @if ($orders->isEmpty())

        <div class="empty-state">
            <h2>Nothing here yet</h2>
            <p>
                @if ($filter === 'open')
                    You have no orders in progress.
                @elseif ($filter === 'all')
                    You have not ordered anything yet.
                @else
                    No {{ $filter }} orders.
                @endif
            </p>
            <a href="{{ route('browse') }}" class="btn btn-primary">Browse the marketplace</a>
        </div>

    @else

        <div class="order-list">
            @foreach ($orders as $order)
                <article class="order-row @if ($order->needsBuyerAction()) needs-action @endif">

                    {{-- Listing photo where one exists; broadcasts and
                         photo-less listings use their category symbol. --}}
                    @php
                        $sourceCategory = $order->listing?->category ?? $order->broadcast?->category;
                    @endphp
                    <div class="order-thumb @if (! $order->listing?->image_path) order-thumb-fallback order-thumb-{{ $sourceCategory?->type ?? 'service' }} @endif">
                        @if ($order->listing?->image_path)
                            <img src="{{ asset('storage/'.$order->listing->image_path) }}"
                                 alt="{{ $order->sourceLabel() }}">
                        @else
                            @include('partials.category-icon', ['icon' => $sourceCategory?->icon])
                        @endif
                    </div>

                    <div class="order-main">
                        <h2 class="order-title">
                            <a href="{{ route('orders.show', $order) }}">{{ $order->sourceLabel() }}</a>
                        </h2>
                        <p class="order-meta">
                            Order #{{ $order->id }}
                            &middot; {{ $order->seller->user->name }}
                            &middot; {{ $order->order_date?->format('j M Y, g:ia') }}
                        </p>
                        @include('partials.order-turn', ['order' => $order, 'viewer' => 'buyer'])
                    </div>

                    <div class="order-side">
                        @include('partials.order-status', ['status' => $order->status])
                        <p class="order-amount">
                            {{ $order->displayTotal() }}
                            @if ($order->quantity > 1)
                                <span class="order-qty">&times;{{ $order->quantity }}</span>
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
