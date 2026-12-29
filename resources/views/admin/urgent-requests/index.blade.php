@extends('layouts.admin')

@use('App\Enums\UrgentRequestStatus')

@section('title', 'Urgent request monitoring')

@section('content')

<div class="admin-page-head">
    <div><h1>Urgent requests</h1><p class="page-intro">Monitor request activity and which requests sellers accepted as ordinary orders.</p></div>
    <div class="admin-total"><strong>{{ $summary['all'] }}</strong><span>Total requests</span></div>
</div>

<section class="admin-urgent-request-summary">
    <span class="admin-urgent-request-summary-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
    <div><strong>Urgent Request</strong><p>{{ $summary['active'] }} active request{{ $summary['active'] === 1 ? '' : 's' }} &middot; {{ $summary['converted'] }} accepted as orders</p></div>
    <span class="admin-readonly-note">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only</span>
</section>

<form method="GET" action="{{ route('admin.urgent-requests.index') }}" class="admin-search">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="urgentRequestAdminSearch" class="visually-hidden">Search urgent requests</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="urgentRequestAdminSearch" name="q" class="input-field" value="{{ $term }}" maxlength="100" placeholder="Request ID, buyer, category or description">
    <button type="submit" class="btn btn-primary">Search</button>
    @if ($term !== '')
        <a href="{{ route('admin.urgent-requests.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

<nav class="category-tabs filter-tabs admin-filter-tabs" aria-label="Filter urgent requests by status">
    <a href="{{ route('admin.urgent-requests.index', array_filter(['status' => 'all', 'q' => $term])) }}" class="category-tab @if ($statusFilter === 'all') is-active @endif">All <span class="tab-count">{{ $summary['all'] }}</span></a>
    @foreach (UrgentRequestStatus::cases() as $tab)
        <a href="{{ route('admin.urgent-requests.index', array_filter(['status' => $tab->value, 'q' => $term])) }}" class="category-tab @if ($statusFilter === $tab->value) is-active @endif">{{ $tab->label() }} <span class="tab-count">{{ $summary[$tab->value] }}</span></a>
    @endforeach
</nav>

@if ($urgentRequests->isEmpty())
    <div class="empty-state"><h2>No urgent requests found</h2><p>Try another buyer, request number, category or status.</p><a href="{{ route('admin.urgent-requests.index') }}" class="btn btn-secondary">Show all urgent requests</a></div>
@else
    <div class="admin-table-wrap admin-urgent-request-table-wrap">
        <table class="admin-table admin-urgent-request-table">
            <thead><tr><th>Request</th><th>Buyer</th><th>Category</th><th>Price</th><th>Status</th><th>Accepted by</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($urgentRequests as $urgentRequest)
                <tr>
                    <td><span class="admin-request-copy"><strong>#{{ $urgentRequest->urgentReqID }}</strong><small>{{ $urgentRequest->urgentReqDesc ?: 'No description supplied.' }}</small></span></td>
                    <td>{{ $urgentRequest->buyer->user->userName }}</td><td><span class="role-pill">{{ $urgentRequest->category->categoryName }}</span></td>
                    <td>{{ $urgentRequest->urgentReqCompensation === null ? 'Not set' : 'RM'.$urgentRequest->urgentReqCompensation }}</td>
                    <td>@include('partials.admin-urgent-request-status', ['urgentRequest' => $urgentRequest])</td>
                    <td>
                        @if ($urgentRequest->order)
                            {{ $urgentRequest->order->seller->user->userName }}
                            &middot; <a href="{{ route('admin.orders.show', $urgentRequest->order) }}">Order #{{ $urgentRequest->order->orderID }}</a>
                        @else
                            &mdash;
                        @endif
                    </td>
                    <td class="admin-table-action"><a href="{{ route('admin.urgent-requests.show', $urgentRequest) }}" class="btn btn-secondary btn-small">Inspect</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $urgentRequests])
@endif

@endsection
