@extends('layouts.admin')

@section('title', 'Moderate listings')

@section('content')

<div class="admin-page-head">
    <div>
        <span class="eyebrow-label">UC18 &middot; Marketplace moderation</span>
        <h1>Listings</h1>
        <p class="page-intro">Review marketplace content and remove a listing without erasing its order history.</p>
    </div>
    <div class="admin-total"><strong>{{ $counts['all'] }}</strong><span>Total listings</span></div>
</div>

<form method="GET" action="{{ route('admin.listings.index') }}" class="admin-search admin-search-with-filter">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="listingSearch" class="visually-hidden">Search listings</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="listingSearch" name="q" class="input-field" value="{{ $term }}"
           maxlength="100" placeholder="Search title, description or seller">
    <label for="categoryFilter" class="visually-hidden">Category</label>
    <select id="categoryFilter" name="category" class="input-field admin-select">
        <option value="all">All categories</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected($categoryFilter === $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    @if ($term !== '' || $categoryFilter !== null)
        <a href="{{ route('admin.listings.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

<nav class="category-tabs admin-filter-tabs" aria-label="Filter listings by status">
    @foreach (['all' => 'All', 'available' => 'Live', 'unavailable' => 'Paused', 'removed' => 'Removed'] as $value => $label)
        <a href="{{ route('admin.listings.index', array_filter(['status' => $value, 'category' => $categoryFilter, 'q' => $term])) }}"
           class="category-tab @if ($statusFilter === $value) is-active @endif">
            {{ $label }} <span class="tab-count">{{ $counts[$value] }}</span>
        </a>
    @endforeach
</nav>

@if ($listings->isEmpty())
    <div class="empty-state">
        <h2>No listings found</h2>
        <p>Try another keyword, category or moderation status.</p>
        <a href="{{ route('admin.listings.index') }}" class="btn btn-secondary">Show all listings</a>
    </div>
@else
    <div class="admin-table-wrap">
        <table class="admin-table admin-listing-table">
            <thead><tr><th>Listing</th><th>Seller</th><th>Category</th><th>Price</th><th>Orders</th><th>Status</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($listings as $listing)
                <tr>
                    <td>
                        <div class="admin-listing-cell">
                            <span class="admin-listing-thumb">
                                @if ($listing->image_path)
                                    <img src="{{ asset('storage/'.$listing->image_path) }}" alt="">
                                @else
                                    @include('partials.category-icon', ['icon' => $listing->category->icon])
                                @endif
                            </span>
                            <span><strong>{{ $listing->title }}</strong><small>#{{ $listing->id }}</small></span>
                        </div>
                    </td>
                    <td>{{ $listing->seller->user->name }}</td>
                    <td><span class="role-pill">{{ $listing->category->name }}</span></td>
                    <td><strong>RM{{ $listing->price }}</strong></td>
                    <td>{{ $listing->orders_count }}</td>
                    <td>
                        @if ($listing->isRemovedByAdmin())
                            <span class="content-status content-status-removed">Removed</span>
                        @elseif ($listing->isAvailable())
                            <span class="content-status content-status-live">Live</span>
                        @else
                            <span class="content-status content-status-paused">Paused</span>
                        @endif
                    </td>
                    <td class="admin-table-action"><a href="{{ route('admin.listings.show', $listing) }}" class="btn btn-secondary btn-small">Review</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $listings])
@endif

@endsection
