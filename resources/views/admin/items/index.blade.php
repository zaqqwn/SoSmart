@extends('layouts.admin')

@section('title', 'Moderate products and services')

@section('content')

<div class="admin-page-head">
    <div>
        <h1>Products and services</h1>
        <p class="page-intro">Review marketplace content and remove an item without erasing its order history.</p>
    </div>
    <div class="admin-total"><strong>{{ $counts['all'] }}</strong><span>Total items</span></div>
</div>

<form method="GET" action="{{ route('admin.items.index') }}" class="admin-search admin-search-with-filter">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="itemSearch" class="visually-hidden">Search items</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="itemSearch" name="q" class="input-field" value="{{ $term }}"
           maxlength="100" placeholder="Search title, description or seller">
    <label for="categoryFilter" class="visually-hidden">Category</label>
    <select id="categoryFilter" name="category" class="input-field admin-select">
        <option value="all">All categories</option>
        @foreach ($categories as $category)
            <option value="{{ $category->categoryID }}" @selected($categoryFilter === $category->categoryID)>{{ $category->categoryName }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    @if ($term !== '' || $categoryFilter !== null)
        <a href="{{ route('admin.items.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

<nav class="category-tabs filter-tabs admin-filter-tabs" aria-label="Filter items by status">
    @foreach (['all' => 'All', 'available' => 'Live', 'unavailable' => 'Paused', 'removed' => 'Removed'] as $value => $label)
        <a href="{{ route('admin.items.index', array_filter(['status' => $value, 'category' => $categoryFilter, 'q' => $term])) }}"
           class="category-tab @if ($statusFilter === $value) is-active @endif">
            {{ $label }} <span class="tab-count">{{ $counts[$value] }}</span>
        </a>
    @endforeach
</nav>

@if ($items->isEmpty())
    <div class="empty-state">
        <h2>No items found</h2>
        <p>Try another keyword, category or moderation status.</p>
        <a href="{{ route('admin.items.index') }}" class="btn btn-secondary">Show all items</a>
    </div>
@else
    <div class="admin-table-wrap">
        <table class="admin-table admin-item-table">
            <thead><tr><th>Item</th><th>Seller</th><th>Category</th><th>Price</th><th>Orders</th><th>Status</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>
                        <div class="admin-item-cell">
                            <span class="admin-item-thumb">
                                @if ($item->itemImage)
                                    <img src="{{ asset('storage/'.$item->itemImage) }}" alt="">
                                @else
                                    @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
                                @endif
                            </span>
                            <span><strong>{{ $item->itemTitle }}</strong><small>#{{ $item->itemID }}</small></span>
                        </div>
                    </td>
                    <td>{{ $item->seller->user->userName }}</td>
                    <td><span class="role-pill">{{ $item->category->categoryName }}</span></td>
                    <td><strong>@if ($item->hasOptions())From @endif RM{{ $item->itemPrice }}</strong></td>
                    <td>{{ $item->orders_count }}</td>
                    <td>
                        @if ($item->isRemovedByAdmin())
                            <span class="content-status content-status-removed">Removed</span>
                        @elseif ($item->isAvailable())
                            <span class="content-status content-status-live">Live</span>
                        @else
                            <span class="content-status content-status-paused">Paused</span>
                        @endif
                    </td>
                    <td class="admin-table-action"><a href="{{ route('admin.items.show', $item) }}" class="btn btn-secondary btn-small">Review</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $items])
@endif

@endsection
