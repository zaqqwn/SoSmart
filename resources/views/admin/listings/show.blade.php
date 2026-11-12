@extends('layouts.admin')

@section('title', $listing->title)

@section('content')

<div class="admin-back-link"><a href="{{ route('admin.listings.index') }}">&larr; Back to listings</a></div>

<section class="admin-content-hero @if ($listing->isRemovedByAdmin()) is-removed @endif">
    <div class="admin-content-media">
        @if ($listing->image_path)
            <img src="{{ asset('storage/'.$listing->image_path) }}" alt="{{ $listing->title }}">
        @else
            @include('partials.category-icon', ['icon' => $listing->category->icon])
        @endif
    </div>
    <div class="admin-content-title">
        <span class="eyebrow-label">{{ ucfirst($listing->category->type) }} &middot; {{ $listing->category->name }}</span>
        <h1>{{ $listing->title }}</h1>
        <p>Sold by <strong>{{ $listing->seller->user->name }}</strong></p>
        <div class="admin-content-badges">
            @if ($listing->isRemovedByAdmin())
                <span class="content-status content-status-removed">Removed by admin</span>
            @elseif ($listing->isAvailable())
                <span class="content-status content-status-live">Visible and available</span>
            @else
                <span class="content-status content-status-paused">Paused by seller</span>
            @endif
            <span class="role-pill">{{ $listing->orders_count }} order{{ $listing->orders_count === 1 ? '' : 's' }}</span>
        </div>
    </div>
    <div class="admin-profile-action">
        @if ($listing->isRemovedByAdmin())
            <button type="button" class="btn btn-primary" data-dialog="restoreListingDialog">@include('partials.ui-icon', ['name' => 'check']) Restore listing</button>
        @else
            <button type="button" class="btn btn-danger" data-dialog="removeListingDialog">@include('partials.ui-icon', ['name' => 'warning']) Remove listing</button>
        @endif
    </div>
</section>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'store'])<h2>Listing details</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Listing ID</dt><dd>#{{ $listing->id }}</dd></div>
            <div><dt>Price</dt><dd>{{ $listing->displayPrice() }}</dd></div>
            <div><dt>Pricing type</dt><dd>{{ $listing->hasOptions() ? $listing->options->count().' buyer choices' : 'One price' }}</dd></div>
            <div><dt>Seller setting</dt><dd>{{ $listing->isAvailable() ? 'Available' : 'Unavailable' }}</dd></div>
            <div><dt>Admin setting</dt><dd>{{ $listing->isRemovedByAdmin() ? 'Removed' : 'Visible' }}</dd></div>
        </dl>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'user'])<h2>Seller</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $listing->seller->user->name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $listing->seller->user->email }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($listing->seller->user->account_status) }}</dd></div>
            <div><dt>Urgent requests</dt><dd>{{ $listing->seller->is_available ? 'Accepting' : 'Opted out' }}</dd></div>
        </dl>
    </section>
</div>

@if ($listing->hasOptions())
    <section class="admin-panel admin-description-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'orders'])<h2>Buyer choices</h2></div>
        <dl class="admin-detail-list">
            @foreach ($listing->options as $option)
                <div><dt>{{ $option->name }}</dt><dd>RM{{ $option->price }}</dd></div>
            @endforeach
        </dl>
    </section>
@endif

<section class="admin-panel admin-description-panel">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'orders'])<h2>Description</h2></div>
    <p>{{ $listing->description }}</p>
</section>

@if ($listing->isRemovedByAdmin())
    <dialog id="restoreListingDialog" class="modal confirm-modal" aria-labelledby="restore-listing-title">
        <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'check'])</span><div><span class="eyebrow-label">Undo moderation</span><h2 id="restore-listing-title">Restore this listing?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
        <div class="modal-body confirm-modal-body"><p>The listing can appear publicly again. Its seller-controlled availability remains <strong>{{ $listing->availability_status }}</strong>.</p><form method="POST" action="{{ route('admin.listings.restore', $listing) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Cancel</button><button type="submit" class="btn btn-primary">Restore listing</button></form></div>
    </dialog>
@else
    <dialog id="removeListingDialog" class="modal confirm-modal confirm-modal-danger" aria-labelledby="remove-listing-title">
        <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span><div><span class="eyebrow-label">Marketplace moderation</span><h2 id="remove-listing-title">Remove this listing?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
        <div class="modal-body confirm-modal-body"><p><strong>{{ $listing->title }}</strong> will disappear from Marketplace and cannot receive new orders. Existing orders remain intact.</p><div class="confirm-modal-note">@include('partials.ui-icon', ['name' => 'shield']) The seller cannot republish an admin-removed listing.</div><form method="POST" action="{{ route('admin.listings.remove', $listing) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Keep listing</button><button type="submit" class="btn btn-danger">Remove listing</button></form></div>
    </dialog>
@endif

@endsection

@section('scripts')
<script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
