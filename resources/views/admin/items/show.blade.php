@extends('layouts.admin')

@section('title', $item->itemTitle)

@section('content')

<div class="admin-back-link"><a href="{{ route('admin.items.index') }}">&larr; Back to items</a></div>

<section class="admin-content-hero @if ($item->isRemovedByAdmin()) is-removed @endif">
    <div class="admin-content-media">
        @if ($item->itemImage)
            <img src="{{ asset('storage/'.$item->itemImage) }}" alt="{{ $item->itemTitle }}">
        @else
            @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
        @endif
    </div>
    <div class="admin-content-title">
        <span class="eyebrow-label">{{ ucfirst($item->category->categoryType) }} &middot; {{ $item->category->categoryName }}</span>
        <h1>{{ $item->itemTitle }}</h1>
        <p>Sold by <strong>{{ $item->seller->user->userName }}</strong></p>
        <div class="admin-content-badges">
            @if ($item->isRemovedByAdmin())
                <span class="content-status content-status-removed">Removed by admin</span>
            @elseif ($item->isAvailable())
                <span class="content-status content-status-live">Visible and available</span>
            @else
                <span class="content-status content-status-paused">Paused by seller</span>
            @endif
            <span class="role-pill">{{ $item->orders_count }} order{{ $item->orders_count === 1 ? '' : 's' }}</span>
        </div>
    </div>
    <div class="admin-profile-action">
        @if ($item->isRemovedByAdmin())
            <button type="button" class="btn btn-primary" data-dialog="restoreItemDialog">@include('partials.ui-icon', ['name' => 'check']) Restore item</button>
        @elseif ($removalBlock)
            @include('admin.partials.action-on-hold', ['action' => 'Remove item', 'reason' => $removalBlock])
        @else
            <button type="button" class="btn btn-danger" data-dialog="removeItemDialog">@include('partials.ui-icon', ['name' => 'warning']) Remove item</button>
        @endif
    </div>
</section>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'store'])<h2>Item details</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Item ID</dt><dd>#{{ $item->itemID }}</dd></div>
            <div><dt>Price</dt><dd>{{ $item->displayPrice() }}</dd></div>
            <div><dt>Pricing type</dt><dd>{{ $item->hasOptions() ? $item->options->count().' buyer choices' : 'One price' }}</dd></div>
            <div><dt>Seller setting</dt><dd>{{ $item->isAvailable() ? 'Available' : 'Unavailable' }}</dd></div>
            <div><dt>Admin setting</dt><dd>{{ $item->isRemovedByAdmin() ? 'Removed' : 'Visible' }}</dd></div>
        </dl>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'user'])<h2>Seller</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $item->seller->user->userName }}</dd></div>
            <div><dt>Email</dt><dd>{{ $item->seller->user->userEmail }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($item->seller->user->accountStatus) }}</dd></div>
            <div><dt>Urgent requests</dt><dd>{{ $item->seller->isAvailable ? 'Accepting' : 'Opted out' }}</dd></div>
        </dl>
    </section>
</div>

@if ($item->hasOptions())
    <section class="admin-panel admin-description-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'orders'])<h2>Buyer choices</h2></div>
        <dl class="admin-detail-list">
            @foreach ($item->options as $option)
                <div><dt>{{ $option->optionName }}</dt><dd>RM{{ $option->optionPrice }}</dd></div>
            @endforeach
        </dl>
    </section>
@endif

<section class="admin-panel admin-description-panel">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'orders'])<h2>Description</h2></div>
    <p>{{ $item->itemDesc }}</p>
</section>

@if ($item->isRemovedByAdmin())
    <dialog id="restoreItemDialog" class="modal confirm-modal" aria-labelledby="restore-item-title">
        <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'check'])</span><div><span class="eyebrow-label">Undo moderation</span><h2 id="restore-item-title">Restore this item?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
        <div class="modal-body confirm-modal-body"><p>The item can appear publicly again. Its seller-controlled availability remains <strong>{{ $item->availabilityStatus }}</strong>.</p><form method="POST" action="{{ route('admin.items.restore', $item) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Cancel</button><button type="submit" class="btn btn-primary">Restore item</button></form></div>
    </dialog>
@elseif (! $removalBlock)
    <dialog id="removeItemDialog" class="modal confirm-modal confirm-modal-danger" aria-labelledby="remove-item-title">
        <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span><div><span class="eyebrow-label">Marketplace moderation</span><h2 id="remove-item-title">Remove this item?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
        <div class="modal-body confirm-modal-body"><p><strong>{{ $item->itemTitle }}</strong> will disappear from Marketplace and cannot receive new orders. Existing orders remain intact.</p><div class="confirm-modal-note">@include('partials.ui-icon', ['name' => 'shield']) The seller cannot republish an admin-removed item.</div><form method="POST" action="{{ route('admin.items.remove', $item) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Keep item</button><button type="submit" class="btn btn-danger">Remove item</button></form></div>
    </dialog>
@endif

@endsection

@section('scripts')
<script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
