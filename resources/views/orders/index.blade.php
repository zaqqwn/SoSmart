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
    {{-- "All" first; the default view when you arrive is still Open. --}}
    <nav class="category-tabs filter-tabs" aria-label="Filter orders">
        <a href="{{ route('orders.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">
            All
        </a>
        <a href="{{ route('orders.index', ['filter' => 'open']) }}"
           class="category-tab @if ($filter === 'open') is-active @endif">
            Open <span class="tab-count">{{ $counts['open'] }}</span>
        </a>
        <a href="{{ route('orders.index', ['filter' => 'completed']) }}"
           class="category-tab @if ($filter === 'completed') is-active @endif">
            Completed <span class="tab-count">{{ $counts['completed'] }}</span>
        </a>
        <a href="{{ route('orders.index', ['filter' => 'cancelled']) }}"
           class="category-tab @if ($filter === 'cancelled') is-active @endif">
            Cancelled <span class="tab-count">{{ $counts['cancelled'] }}</span>
        </a>
    </nav>

    {{-- ================= THE LIST ================= --}}
    @if ($orders->isEmpty())

        <div class="empty-state">
            @include('partials.empty-scene', ['scene' => 'bag'])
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

                    {{-- Item photo where one exists; urgent requests and
                         photo-less items use their category symbol. --}}
                    @php
                        $sourceCategory = $order->item?->category ?? $order->urgentRequest?->category;
                    @endphp
                    <div class="order-thumb @if (! $order->item?->itemImage) order-thumb-fallback cat-{{ $sourceCategory?->categoryIcon }} @endif">
                        @if ($order->item?->itemImage)
                            <img src="{{ asset('storage/'.$order->item->itemImage) }}"
                                 alt="{{ $order->sourceLabel() }}">
                        @else
                            @include('partials.category-icon', ['icon' => $sourceCategory?->categoryIcon])
                        @endif
                    </div>

                    <div class="order-main">
                        <h2 class="order-title">
                            <a href="{{ route('orders.show', $order) }}">{{ $order->sourceLabel() }}</a>
                        </h2>
                        {{-- Only the date here. The order number and seller are
                             on the order page, one tap away; the list stays scannable. --}}
                        <p class="order-meta">{{ $order->orderDate?->format('j M, g:ia') }}</p>
                        @include('partials.order-turn', ['order' => $order, 'viewer' => 'buyer'])
                    </div>

                    <div class="order-side">
                        @include('partials.order-status', ['status' => $order->orderStatus])
                        @include('partials.order-lights', ['order' => $order, 'mini' => true, 'yours' => $order->needsBuyerAction()])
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
