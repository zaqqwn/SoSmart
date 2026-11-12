@extends('layouts.admin')

@section('title', 'Order #'.$order->id)

@section('content')

<div class="admin-back-link"><a href="{{ route('admin.orders.index') }}">&larr; Back to orders &amp; payments</a></div>

<section class="admin-transaction-hero">
    <div class="admin-transaction-hero-icon">@include('partials.ui-icon', ['name' => 'orders'])</div>
    <div class="admin-content-title">
        <span class="eyebrow-label">{{ $order->isFromListing() ? 'Listing order' : 'Urgent request order' }} &middot; {{ $order->order_date->format('j M Y, g:ia') }}</span>
        <h1>Order #{{ $order->id }}</h1>
        <p>{{ $order->sourceLabel() }}</p>
        <div class="admin-content-badges">
            @include('partials.admin-order-status', ['status' => $order->status])
            @include('partials.admin-payment-status', ['payment' => $order->payment])
        </div>
    </div>
    <div class="admin-transaction-total"><span>Expected total</span><strong>{{ $order->displayTotal() }}</strong><small>{{ $order->quantity }} &times; RM{{ $order->agreed_price }}</small></div>
</section>

<p class="admin-evidence-note">
    @include('partials.ui-icon', ['name' => 'shield'])
    This page is read-only. Administrators can inspect this evidence but cannot change the order, payment or review.
</p>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'user'])<h2>Buyer</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $order->buyer->user->name }}</dd></div>
            <div><dt>Matric number</dt><dd>{{ $order->buyer->user->student?->matric_no }}</dd></div>
            <div><dt>Email</dt><dd>{{ $order->buyer->user->email }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($order->buyer->user->account_status) }}</dd></div>
        </dl>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'store'])<h2>Seller</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $order->seller->user->name }}</dd></div>
            <div><dt>Matric number</dt><dd>{{ $order->seller->user->student?->matric_no }}</dd></div>
            <div><dt>Email</dt><dd>{{ $order->seller->user->email }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($order->seller->user->account_status) }}</dd></div>
        </dl>
    </section>
</div>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'receipt'])<h2>Payment evidence</h2></div>
        @if ($order->payment)
            <dl class="admin-detail-list">
                <div><dt>Status</dt><dd>@include('partials.admin-payment-status', ['payment' => $order->payment])</dd></div>
                <div><dt>Expected amount</dt><dd>{{ $order->displayTotal() }}</dd></div>
                <div><dt>Verified at</dt><dd>{{ $order->payment->verified_at?->format('j M Y, g:ia') ?? 'Not verified' }}</dd></div>
                <div><dt>Receipt file</dt><dd><a href="{{ route('payments.receipt', $order) }}" target="_blank" rel="noopener">Open private receipt</a></dd></div>
            </dl>
            <p class="admin-evidence-note">@include('partials.ui-icon', ['name' => 'shield']) The receipt is evidence only. The seller's banking account remains the source of truth.</p>
        @else
            <div class="admin-inline-empty"><strong>No receipt submitted</strong><p>The buyer has not uploaded payment evidence for this order.</p></div>
        @endif
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'eye'])<h2>Source and history</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Source</dt><dd>{{ $order->isFromListing() ? 'Marketplace listing' : 'Urgent request' }}</dd></div>
            @if ($order->listing)
                @if ($order->listing->trashed())
                    <div><dt>Listing</dt><dd>{{ $order->listing->title }} <span class="field-hint">(deleted by seller)</span></dd></div>
                @else
                    <div><dt>Listing</dt><dd><a href="{{ route('admin.listings.show', $order->listing) }}">{{ $order->listing->title }}</a></dd></div>
                @endif
                <div><dt>Category</dt><dd>{{ $order->listing->category->name }}</dd></div>
                @if ($order->selected_option)
                    <div><dt>Selected option</dt><dd>{{ $order->selected_option }}</dd></div>
                @endif
            @else
                <div><dt>Urgent request</dt><dd><a href="{{ route('admin.urgent-requests.show', $order->urgentRequest) }}">Request #{{ $order->urgentRequest->id }}</a></dd></div>
                <div><dt>Category</dt><dd>{{ $order->urgentRequest->category->name }}</dd></div>
            @endif
            <div><dt>Ordered at</dt><dd>{{ $order->order_date->format('j M Y, g:ia') }}</dd></div>
            <div><dt>Delivered at</dt><dd>{{ $order->delivered_at?->format('j M Y, g:ia') ?? 'Not delivered' }}</dd></div>
        </dl>
    </section>
</div>

<section class="admin-panel admin-description-panel">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'orders'])<h2>Buyer notes</h2></div>
    <p>{{ $order->notes ?: 'No order notes were added.' }}</p>
</section>

@if ($order->review)
    <section class="admin-panel admin-description-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'star'])<h2>Review record</h2></div>
        <div class="admin-order-review-summary">
            <span class="admin-review-rating"><strong>{{ $order->review->rating }}.0</strong><span>{{ $order->review->stars() }}</span></span>
            <div><p>{{ $order->review->review_text ?: 'No written comment.' }}</p><small>{{ $order->review->review_date->format('j M Y, g:ia') }} &middot; {{ $order->review->isRemovedByAdmin() ? 'Removed from student view' : 'Visible to students' }}</small></div>
            <a href="{{ route('admin.reviews.index', ['q' => $order->id, 'status' => 'all']) }}" class="btn btn-secondary btn-small">Open moderation</a>
        </div>
    </section>
@endif

@endsection
