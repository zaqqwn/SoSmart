@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

<div class="admin-page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-intro">An overview of who is on SoSmart, what is for sale, and how orders are moving.</p>
    </div>
    <div class="admin-readonly-note">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only</div>
</div>

{{-- --- HEADLINE NUMBERS --- --}}
{{-- Four tiles, one per question the admin asked for. Each small line under
     the number splits it, so a big total is never read without context. --}}
<section class="dash-kpis" aria-label="Marketplace summary">
    <article class="dash-kpi dash-kpi-users">
        <span class="dash-kpi-icon">@include('partials.ui-icon', ['name' => 'users'])</span>
        <span class="dash-kpi-label">Total users</span>
        <strong>{{ $stats['users'] }}</strong>
        <small>{{ $stats['students'] }} students &middot; {{ $stats['admins'] }} {{ Str::plural('admin', $stats['admins']) }}</small>
    </article>
    <article class="dash-kpi dash-kpi-items">
        <span class="dash-kpi-icon">@include('partials.ui-icon', ['name' => 'store'])</span>
        <span class="dash-kpi-label">Total products and services</span>
        <strong>{{ $stats['items'] }}</strong>
        <small>{{ $stats['available_items'] }} available to order now</small>
    </article>
    <article class="dash-kpi dash-kpi-orders">
        <span class="dash-kpi-icon">@include('partials.ui-icon', ['name' => 'orders'])</span>
        <span class="dash-kpi-label">Total orders</span>
        <strong>{{ $stats['orders'] }}</strong>
        <small>{{ $stats['open_orders'] }} still in progress</small>
    </article>
    <article class="dash-kpi dash-kpi-money">
        <span class="dash-kpi-icon">@include('partials.ui-icon', ['name' => 'money'])</span>
        <span class="dash-kpi-label">Total transactions</span>
        <strong>{{ $stats['transactions'] }}</strong>
        <small>Completed orders worth RM{{ $stats['transaction_value'] }}</small>
    </article>
</section>

{{-- --- TOP SELLERS AND TOP PRODUCTS --- --}}
<div class="dash-row dash-row-tops">
    <section class="admin-panel dash-card">
        <header class="dash-card-head">
            <h2>Top 3 sellers</h2>
            <small>By average rating from visible reviews</small>
        </header>
        @if ($topSellers->isEmpty())
            <p class="admin-panel-empty">No seller has a review yet.</p>
        @else
            {{-- A pasar malam prize stand: first place sits in the middle and
                 stands tallest, second on the left, third on the right. --}}
            @php
                $places = [1 => $topSellers[1] ?? null, 0 => $topSellers[0], 2 => $topSellers[2] ?? null];
            @endphp
            <ol class="dash-podium">
                @foreach ($places as $rank => $seller)
                    @if ($seller)
                        <li class="dash-podium-step dash-podium-{{ $rank + 1 }}" style="order: {{ $rank === 0 ? 2 : ($rank === 1 ? 1 : 3) }}">
                            <span class="dash-podium-avatar" aria-hidden="true">{{ Str::upper(Str::substr($seller->name, 0, 1)) }}</span>
                            <strong class="dash-podium-name">{{ $seller->name }}</strong>
                            <span class="dash-stars" style="--rating: {{ $seller->rating }}" role="img" aria-label="{{ $seller->rating }} out of 5 stars"></span>
                            <span class="dash-podium-score">{{ number_format($seller->rating, 1) }} <small>({{ $seller->reviews }} {{ Str::plural('review', $seller->reviews) }})</small></span>
                            <span class="dash-podium-block"><b>{{ $rank + 1 }}</b></span>
                        </li>
                    @endif
                @endforeach
            </ol>
        @endif
    </section>

    <section class="admin-panel dash-card">
        <header class="dash-card-head">
            <h2>Top 3 products and services</h2>
            <small>By completed purchases</small>
        </header>
        @if ($topItems->isEmpty())
            <p class="admin-panel-empty">No item has a completed purchase yet.</p>
        @else
            @php $mostBought = max(1, $topItems->max('purchases')); @endphp
            <ol class="dash-top-items">
                @foreach ($topItems as $row)
                    <li>
                        <span class="dash-top-rank">{{ $loop->iteration }}</span>
                        <span class="dash-top-thumb cat-{{ $row->item->category->categoryIcon }}">
                            @if ($row->item->itemImage)
                                <img src="{{ asset('storage/'.$row->item->itemImage) }}" alt="">
                            @else
                                @include('partials.category-icon', ['icon' => $row->item->category->categoryIcon])
                            @endif
                        </span>
                        <span class="dash-top-main">
                            <strong>{{ $row->item->itemTitle }}</strong>
                            <small>Sold by {{ $row->item->seller->user->userName }}</small>
                            <span class="dash-meter" aria-hidden="true"><span style="width: {{ round($row->purchases / $mostBought * 100) }}%"></span></span>
                        </span>
                        <span class="dash-top-count"><strong>{{ $row->purchases }}</strong><small>{{ Str::plural('purchase', $row->purchases) }}</small></span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</div>

{{-- --- CHARTS --- --}}
{{-- Plain CSS charts: bar heights and the donut's conic-gradient come from the
     controller, so there is no chart library or JavaScript to load. --}}
<div class="dash-row dash-row-charts">
    <section class="admin-panel dash-card dash-card-wide">
        <header class="dash-card-head">
            <h2>Orders in the last 14 days</h2>
            <small>{{ $ordersByDay['total'] }} {{ Str::plural('order', $ordersByDay['total']) }} placed</small>
        </header>
        <div class="dash-bars" role="img" aria-label="Orders per day for the last 14 days">
            @foreach ($ordersByDay['days'] as $day)
                <div class="dash-bar" title="{{ $day['label'] }}: {{ $day['count'] }} {{ Str::plural('order', $day['count']) }}">
                    <span class="dash-bar-value">{{ $day['count'] ?: '' }}</span>
                    <span class="dash-bar-fill" style="height: {{ $day['count'] / $ordersByDay['max'] * 100 }}%"></span>
                    <span class="dash-bar-label">{{ $day['short'] }}</span>
                </div>
            @endforeach
        </div>
        <p class="dash-chart-foot">{{ $ordersByDay['days'][0]['label'] }} &ndash; {{ end($ordersByDay['days'])['label'] }}</p>
    </section>

    <section class="admin-panel dash-card">
        <header class="dash-card-head">
            <h2>Orders by status</h2>
            <small>All {{ $ordersByStatus['total'] }} {{ Str::plural('order', $ordersByStatus['total']) }}</small>
        </header>
        <div class="dash-donut-wrap">
            <div class="dash-donut" style="background: conic-gradient({{ $ordersByStatus['gradient'] }})" role="img" aria-label="Orders by status">
                <span><strong>{{ $ordersByStatus['total'] }}</strong><small>orders</small></span>
            </div>
            <ul class="dash-legend">
                @foreach ($ordersByStatus['slices'] as $slice)
                    <li class="{{ $slice['count'] ? '' : 'is-empty' }}"><i style="background: {{ $slice['colour'] }}"></i>{{ $slice['label'] }}<b>{{ $slice['count'] }}</b></li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="admin-panel dash-card">
        <header class="dash-card-head">
            <h2>Products and services by category</h2>
            <small>Not deleted</small>
        </header>
        <ul class="dash-hbars">
            @foreach ($itemsByCategory['rows'] as $row)
                <li class="cat-{{ $row->icon }}">
                    <span class="dash-hbar-icon">@include('partials.category-icon', ['icon' => $row->icon])</span>
                    <span class="dash-hbar-main">
                        <span class="dash-hbar-name">{{ $row->name }}<b>{{ $row->count }}</b></span>
                        <span class="dash-meter"><span style="width: {{ round($row->count / $itemsByCategory['max'] * 100) }}%"></span></span>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
</div>

{{-- --- RECENT ACTIVITY --- --}}
<div class="admin-dashboard-grid">
    <section class="admin-panel admin-dashboard-panel">
        <div class="admin-panel-head admin-panel-head-between">
            <span>@include('partials.ui-icon', ['name' => 'orders']) <strong>Recent orders</strong></span>
            <a href="{{ route('admin.orders.index') }}">View all</a>
        </div>
        @if ($recentOrders->isEmpty())
            <p class="admin-panel-empty">No transactions have been created yet.</p>
        @else
            <div class="admin-compact-list">
                @foreach ($recentOrders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="admin-compact-row">
                        <span class="admin-compact-id">#{{ $order->orderID }}</span>
                        <span class="admin-compact-main"><strong>{{ $order->sourceLabel() }}</strong><small>{{ $order->buyer->user->userName }} &rarr; {{ $order->seller->user->userName }}</small></span>
                        <span class="admin-compact-total">{{ $order->displayTotal() }}</span>
                        @include('partials.admin-order-status', ['status' => $order->orderStatus])
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="admin-panel admin-dashboard-panel admin-dashboard-urgent-requests">
        <div class="admin-panel-head admin-panel-head-between">
            <span>@include('partials.ui-icon', ['name' => 'urgentRequest']) <strong>Recent urgent requests</strong> <span class="dash-live-pill">{{ $stats['active_urgent_requests'] }} active</span></span>
            <a href="{{ route('admin.urgent-requests.index') }}">View all</a>
        </div>
        @if ($recentUrgentRequests->isEmpty())
            <p class="admin-panel-empty">No urgent requests have been posted yet.</p>
        @else
            <div class="admin-urgent-request-compact-list">
                @foreach ($recentUrgentRequests as $urgentRequest)
                    <a href="{{ route('admin.urgent-requests.show', $urgentRequest) }}" class="admin-urgent-request-compact-row">
                        <span class="admin-urgent-request-compact-icon">@include('partials.category-icon', ['icon' => $urgentRequest->category->categoryIcon])</span>
                        <span><strong>{{ $urgentRequest->category->categoryName }} #{{ $urgentRequest->urgentReqID }}</strong><small>{{ $urgentRequest->buyer->user->userName }}@if ($urgentRequest->urgentReqCompensation !== null) &middot; RM{{ $urgentRequest->urgentReqCompensation }}@endif</small></span>
                        @include('partials.admin-urgent-request-status', ['urgentRequest' => $urgentRequest])
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>

@endsection
