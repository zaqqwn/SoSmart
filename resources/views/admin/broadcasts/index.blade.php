@extends('layouts.admin')

@section('title', 'Broadcast monitoring')

@section('content')

<div class="admin-page-head">
    <div><span class="eyebrow-label">UC19 &middot; Flagship feature oversight</span><h1>Emergency broadcasts</h1><p class="page-intro">Monitor request activity, response volume and conversion into ordinary orders.</p></div>
    <div class="admin-total"><strong>{{ $summary['all'] }}</strong><span>Total requests</span></div>
</div>

<section class="admin-broadcast-summary">
    <span class="admin-broadcast-summary-icon">@include('partials.ui-icon', ['name' => 'broadcast'])</span>
    <div><strong>Emergency Broadcast</strong><p>{{ $summary['active'] }} live request{{ $summary['active'] === 1 ? '' : 's' }} &middot; {{ $summary['responses'] }} total responses &middot; {{ $summary['converted'] }} converted to orders</p></div>
    <span class="admin-readonly-note">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only</span>
</section>

<form method="GET" action="{{ route('admin.broadcasts.index') }}" class="admin-search">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="broadcastAdminSearch" class="visually-hidden">Search broadcasts</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="broadcastAdminSearch" name="q" class="input-field" value="{{ $term }}" maxlength="100" placeholder="Request ID, buyer, category or description">
    <button type="submit" class="btn btn-primary">Search</button>
    @if ($term !== '')
        <a href="{{ route('admin.broadcasts.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

<nav class="category-tabs admin-filter-tabs" aria-label="Filter broadcasts by status">
    @foreach (['all' => 'All', 'active' => 'Live', 'closed' => 'Closed', 'expired' => 'Expired'] as $value => $label)
        <a href="{{ route('admin.broadcasts.index', array_filter(['status' => $value, 'q' => $term])) }}" class="category-tab @if ($statusFilter === $value) is-active @endif">{{ $label }} <span class="tab-count">{{ $summary[$value] }}</span></a>
    @endforeach
</nav>

@if ($broadcasts->isEmpty())
    <div class="empty-state"><h2>No broadcasts found</h2><p>Try another buyer, request number, category or status.</p><a href="{{ route('admin.broadcasts.index') }}" class="btn btn-secondary">Show all broadcasts</a></div>
@else
    <div class="admin-table-wrap admin-broadcast-table-wrap">
        <table class="admin-table admin-broadcast-table">
            <thead><tr><th>Request</th><th>Buyer</th><th>Category</th><th>Opening price</th><th>Responses</th><th>Status</th><th>Outcome</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($broadcasts as $broadcast)
                <tr>
                    <td><span class="admin-request-copy"><strong>#{{ $broadcast->id }}</strong><small>{{ $broadcast->description ?: 'No description supplied.' }}</small></span></td>
                    <td>{{ $broadcast->buyer->user->name }}</td><td><span class="role-pill">{{ $broadcast->category->name }}</span></td>
                    <td>{{ $broadcast->compensation === null ? 'Open offer' : 'RM'.$broadcast->compensation }}</td>
                    <td>{{ $broadcast->responses_count }}</td><td>@include('partials.admin-broadcast-status', ['broadcast' => $broadcast])</td>
                    <td>
                        @if ($broadcast->order)
                            <a href="{{ route('admin.orders.show', $broadcast->order) }}">Order #{{ $broadcast->order->id }}</a>
                        @elseif ($broadcast->acceptedResponse)
                            {{ $broadcast->acceptedResponse->seller->user->name }}
                        @else
                            &mdash;
                        @endif
                    </td>
                    <td class="admin-table-action"><a href="{{ route('admin.broadcasts.show', $broadcast) }}" class="btn btn-secondary btn-small">Inspect</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $broadcasts])
@endif

@endsection
