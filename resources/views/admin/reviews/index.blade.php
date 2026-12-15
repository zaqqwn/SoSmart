@extends('layouts.admin')

@section('title', 'Moderate reviews')

@section('content')

<div class="admin-page-head">
    <div><h1>Reviews</h1><p class="page-intro">Remove abusive feedback while retaining the one-review-per-order audit trail.</p></div>
    <div class="admin-total"><strong>{{ $summary['average'] === null ? '—' : number_format((float) $summary['average'], 1) }}</strong><span>Visible average</span></div>
</div>

<form method="GET" action="{{ route('admin.reviews.index') }}" class="admin-search admin-search-with-filter">
    <input type="hidden" name="status" value="{{ $statusFilter }}">
    <label for="reviewSearch" class="visually-hidden">Search reviews</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="reviewSearch" name="q" class="input-field" value="{{ $term }}" maxlength="100" placeholder="Search comment, buyer, seller or order ID">
    <label for="ratingFilter" class="visually-hidden">Rating</label>
    <select id="ratingFilter" name="rating" class="input-field admin-select">
        <option value="all">All ratings</option>
        @foreach ([5, 4, 3, 2, 1] as $value)<option value="{{ $value }}" @selected($ratingFilter === $value)>{{ $value }} stars</option>@endforeach
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    @if ($term !== '' || $ratingFilter !== null)<a href="{{ route('admin.reviews.index', ['status' => $statusFilter]) }}" class="btn btn-secondary">Clear</a>@endif
</form>

<nav class="category-tabs filter-tabs admin-filter-tabs" aria-label="Filter reviews by status">
    @foreach (['all' => 'All', 'visible' => 'Visible', 'removed' => 'Removed'] as $value => $label)
        @php
            $count = $value === 'all'
                ? $summary['visible'] + $summary['removed']
                : $summary[$value];
        @endphp
        <a href="{{ route('admin.reviews.index', array_filter(['status' => $value, 'rating' => $ratingFilter, 'q' => $term])) }}" class="category-tab @if ($statusFilter === $value) is-active @endif">{{ $label }} <span class="tab-count">{{ $count }}</span></a>
    @endforeach
</nav>

@if ($reviews->isEmpty())
    <div class="empty-state"><h2>No reviews found</h2><p>Try another keyword, rating or moderation status.</p><a href="{{ route('admin.reviews.index') }}" class="btn btn-secondary">Show visible reviews</a></div>
@else
    <div class="admin-review-list">
        @foreach ($reviews as $review)
            @php
                $order = $review->order;
                $source = $order->item?->itemTitle ?? $order->urgentRequest?->category?->categoryName.' urgentRequest';
            @endphp
            <article class="admin-review-card @if ($review->isRemovedByAdmin()) is-removed @endif">
                <div class="admin-review-rating" aria-label="{{ $review->reviewRating }} out of 5 stars"><strong>{{ $review->reviewRating }}.0</strong><span>{{ $review->stars() }}</span></div>
                <div class="admin-review-body">
                    <div class="admin-review-meta"><strong>{{ $order->buyer->user->userName }}</strong> reviewed <strong>{{ $order->seller->user->userName }}</strong><span>&middot; Order #{{ $order->orderID }}</span><span>&middot; {{ $source }}</span></div>
                    <p>{{ $review->reviewDesc ?: 'No written comment.' }}</p>
                    <small>{{ $review->reviewDate->format('j M Y, g:ia') }}</small>
                </div>
                <div class="admin-review-action">
                    @if ($review->isRemovedByAdmin())
                        <span class="content-status content-status-removed">Removed</span>
                        <button type="button" class="btn btn-secondary btn-small" data-dialog="restoreReview{{ $review->reviewID }}">Restore</button>
                    @else
                        <span class="content-status content-status-live">Visible</span>
                        <button type="button" class="btn btn-danger btn-small" data-dialog="removeReview{{ $review->reviewID }}">Remove</button>
                    @endif
                </div>
            </article>

            <dialog id="{{ $review->isRemovedByAdmin() ? 'restoreReview' : 'removeReview' }}{{ $review->reviewID }}" class="modal confirm-modal @if (! $review->isRemovedByAdmin()) confirm-modal-danger @endif" aria-labelledby="review-dialog-title-{{ $review->reviewID }}">
                <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => $review->isRemovedByAdmin() ? 'check' : 'warning'])</span><div><span class="eyebrow-label">Review moderation</span><h2 id="review-dialog-title-{{ $review->reviewID }}">{{ $review->isRemovedByAdmin() ? 'Restore this review?' : 'Remove this review?' }}</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
                <div class="modal-body confirm-modal-body"><p>{{ $review->isRemovedByAdmin() ? 'The review will count toward the seller rating and appear on the order again.' : 'The review text and stars will be hidden from students and excluded from the seller rating.' }}</p><form method="POST" action="{{ $review->isRemovedByAdmin() ? route('admin.reviews.restore', $review) : route('admin.reviews.remove', $review) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Cancel</button><button type="submit" class="btn {{ $review->isRemovedByAdmin() ? 'btn-primary' : 'btn-danger' }}">{{ $review->isRemovedByAdmin() ? 'Restore review' : 'Remove review' }}</button></form></div>
            </dialog>
        @endforeach
    </div>
    @include('partials.pagination', ['paginator' => $reviews])
@endif

@endsection

@section('scripts')
<script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
