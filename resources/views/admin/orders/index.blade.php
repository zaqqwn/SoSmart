@extends('layouts.admin')

@section('title', 'Orders & payments')

@section('content')

<div class="admin-page-head">
    <div><span class="eyebrow-label">UC19 &middot; Transaction oversight</span><h1>Orders &amp; payments</h1><p class="page-intro">Inspect both sides of an order and its payment evidence without changing the transaction.</p></div>
    <div class="admin-total"><strong>{{ $summary['orders'] }}</strong><span>Total orders</span></div>
</div>

<section class="admin-mini-stats" aria-label="Payment summary">
    <div><span>Non-cancelled order value</span><strong>RM{{ $summary['order_value'] }}</strong><small>Not platform revenue</small></div>
    <div><span>Verified payments</span><strong>{{ $summary['verified'] }}</strong></div>
    <div><span>Pending checks</span><strong>{{ $summary['pending'] }}</strong></div>
    <div><span>Rejected receipts</span><strong>{{ $summary['rejected'] }}</strong></div>
</section>

<form method="GET" action="{{ route('admin.orders.index') }}" class="admin-search admin-transaction-search">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="transactionSearch" class="visually-hidden">Search transactions</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="transactionSearch" name="q" class="input-field" value="{{ $term }}" maxlength="100" placeholder="Order ID, buyer, seller, matric or source">
    <label for="paymentFilter" class="visually-hidden">Payment status</label>
    <select id="paymentFilter" name="payment" class="input-field admin-select">
        <option value="all">All payments</option><option value="none" @selected($paymentFilter === 'none')>Not submitted</option><option value="pending" @selected($paymentFilter === 'pending')>Pending check</option><option value="verified" @selected($paymentFilter === 'verified')>Verified</option><option value="rejected" @selected($paymentFilter === 'rejected')>Rejected</option>
    </select>
    <label for="sourceFilter" class="visually-hidden">Order source</label>
    <select id="sourceFilter" name="source" class="input-field admin-select">
        <option value="all">All sources</option><option value="listing" @selected($sourceFilter === 'listing')>Listing</option><option value="broadcast" @selected($sourceFilter === 'broadcast')>Broadcast</option>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    @if ($term !== '' || $paymentFilter !== 'all' || $sourceFilter !== 'all')
        <a href="{{ route('admin.orders.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

<nav class="category-tabs admin-filter-tabs admin-order-tabs" aria-label="Filter orders by status">
    <a href="{{ route('admin.orders.index', array_filter(['status' => 'all', 'payment' => $paymentFilter === 'all' ? null : $paymentFilter, 'source' => $sourceFilter === 'all' ? null : $sourceFilter, 'q' => $term])) }}" class="category-tab @if ($statusFilter === 'all') is-active @endif">All <span class="tab-count">{{ $summary['orders'] }}</span></a>
    @foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'in_progress' => 'In progress', 'delivered' => 'Delivered', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
        <a href="{{ route('admin.orders.index', array_filter(['status' => $value, 'payment' => $paymentFilter === 'all' ? null : $paymentFilter, 'source' => $sourceFilter === 'all' ? null : $sourceFilter, 'q' => $term])) }}" class="category-tab @if ($statusFilter === $value) is-active @endif">{{ $label }} <span class="tab-count">{{ $summary['status_counts'][$value] }}</span></a>
    @endforeach
</nav>

@if ($orders->isEmpty())
    <div class="empty-state"><h2>No transactions found</h2><p>Try another person, order number, source or status.</p><a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">Show all orders</a></div>
@else
    <div class="admin-table-wrap admin-transaction-table-wrap">
        <table class="admin-table admin-transaction-table">
            <thead><tr><th>Order</th><th>Buyer</th><th>Seller</th><th>Source</th><th>Total</th><th>Payment</th><th>Order status</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td><strong>#{{ $order->id }}</strong><small class="admin-table-date">{{ $order->order_date->format('j M Y') }}</small></td>
                    <td>{{ $order->buyer->user->name }}</td><td>{{ $order->seller->user->name }}</td>
                    <td><span class="admin-source-label"><small>{{ $order->isFromListing() ? 'Listing' : 'Broadcast' }}</small>{{ $order->sourceLabel() }}</span></td>
                    <td><strong>{{ $order->displayTotal() }}</strong><small class="admin-table-date">{{ $order->quantity }} &times; RM{{ $order->agreed_price }}</small></td>
                    <td>@include('partials.admin-payment-status', ['payment' => $order->payment])</td>
                    <td>@include('partials.admin-order-status', ['status' => $order->status])</td>
                    <td class="admin-table-action"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-small">Inspect</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $orders])
@endif

@endsection
