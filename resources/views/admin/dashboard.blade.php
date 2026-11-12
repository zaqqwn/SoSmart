@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

<div class="admin-page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-intro">An overview of marketplace activity, payments and the urgent request flow.</p>
    </div>
    <div class="admin-readonly-note">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only</div>
</div>

<section class="admin-kpi-grid" aria-label="Marketplace summary">
    <article class="admin-kpi-card"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'users'])</span><div><span>Student accounts</span><strong>{{ $stats['students'] }}</strong></div></article>
    <article class="admin-kpi-card"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'store'])</span><div><span>Available listings</span><strong>{{ $stats['available_listings'] }}</strong></div></article>
    <article class="admin-kpi-card"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'orders'])</span><div><span>Total orders</span><strong>{{ $stats['orders'] }}</strong></div></article>
    <article class="admin-kpi-card admin-kpi-money"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'money'])</span><div><span>Non-cancelled order value</span><strong>RM{{ $stats['order_value'] }}</strong><small>Not platform revenue</small></div></article>
    <article class="admin-kpi-card"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'receipt'])</span><div><span>Verified payments</span><strong>{{ $stats['verified_payments'] }}</strong></div></article>
    <article class="admin-kpi-card admin-kpi-urgent-request"><span class="admin-kpi-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span><div><span>Live urgent requests</span><strong>{{ $stats['live_urgent_requests'] }}</strong></div></article>
</section>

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
                        <span class="admin-compact-id">#{{ $order->id }}</span>
                        <span class="admin-compact-main"><strong>{{ $order->sourceLabel() }}</strong><small>{{ $order->buyer->user->name }} &rarr; {{ $order->seller->user->name }}</small></span>
                        <span class="admin-compact-total">{{ $order->displayTotal() }}</span>
                        @include('partials.admin-order-status', ['status' => $order->status])
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="admin-panel admin-dashboard-panel admin-dashboard-urgent-requests">
        <div class="admin-panel-head admin-panel-head-between">
            <span>@include('partials.ui-icon', ['name' => 'urgentRequest']) <strong>Recent urgent requests</strong></span>
            <a href="{{ route('admin.urgent-requests.index') }}">View all</a>
        </div>
        @if ($recentUrgentRequests->isEmpty())
            <p class="admin-panel-empty">No urgent requests have been posted yet.</p>
        @else
            <div class="admin-urgent-request-compact-list">
                @foreach ($recentUrgentRequests as $urgentRequest)
                    <a href="{{ route('admin.urgent-requests.show', $urgentRequest) }}" class="admin-urgent-request-compact-row">
                        <span class="admin-urgent-request-compact-icon">@include('partials.category-icon', ['icon' => $urgentRequest->category->icon])</span>
                        <span><strong>{{ $urgentRequest->category->name }} #{{ $urgentRequest->id }}</strong><small>{{ $urgentRequest->buyer->user->name }}@if ($urgentRequest->compensation !== null) &middot; RM{{ $urgentRequest->compensation }}@endif</small></span>
                        @include('partials.admin-urgent-request-status', ['urgentRequest' => $urgentRequest])
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>

@endsection
