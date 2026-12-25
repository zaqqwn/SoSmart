@extends('layouts.admin')

@section('title', 'Urgent request #'.$urgentRequest->urgentReqID)

@section('content')

<div class="admin-back-link"><a href="{{ route('admin.urgent-requests.index') }}">&larr; Back to urgent request monitoring</a></div>

<section class="admin-urgent-request-detail-head">
    <span class="admin-urgent-request-detail-icon">@include('partials.category-icon', ['icon' => $urgentRequest->category->categoryIcon])</span>
    <div class="admin-content-title">
        <span class="eyebrow-label">Urgent Request &middot; {{ $urgentRequest->category->categoryName }}</span>
        <h1>Request #{{ $urgentRequest->urgentReqID }}</h1>
        <p>Posted by <strong>{{ $urgentRequest->buyer->user->userName }}</strong></p>
        <div class="admin-content-badges">@include('partials.admin-urgent-request-status', ['urgentRequest' => $urgentRequest])</div>
    </div>
    <div class="admin-transaction-total"><span>Buyer's price</span><strong>{{ $urgentRequest->urgentReqCompensation === null ? 'Not set' : 'RM'.$urgentRequest->urgentReqCompensation }}</strong><small>Accepted as it is</small></div>
</section>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'user'])<h2>Buyer</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $urgentRequest->buyer->user->userName }}</dd></div>
            <div><dt>Matric number</dt><dd>{{ $urgentRequest->buyer->user->student?->matricNo }}</dd></div>
            <div><dt>Email</dt><dd>{{ $urgentRequest->buyer->user->userEmail }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($urgentRequest->buyer->user->accountStatus) }}</dd></div>
        </dl>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'clock'])<h2>Request timing</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Posted at</dt><dd>{{ $urgentRequest->urgentReqExpiresAt->copy()->subMinutes(5)->format('j M Y, g:ia') }}</dd></div>
            <div><dt>Expired at</dt><dd>{{ $urgentRequest->urgentReqExpiresAt->format('j M Y, g:ia') }}</dd></div>
            <div><dt>Stored status</dt><dd>{{ ucfirst($urgentRequest->urgentReqStatus) }}</dd></div>
            <div><dt>Effective status</dt><dd>{{ ucfirst($urgentRequest->effectiveStatus()) }}</dd></div>
        </dl>
    </section>
</div>

<section class="admin-panel admin-description-panel admin-urgent-request-description">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'urgentRequest'])<h2>Request description</h2></div>
    <p>{{ $urgentRequest->urgentReqDesc ?: 'The buyer did not add a description.' }}</p>
</section>

@if ($urgentRequest->order)
    @php($seller = $urgentRequest->order->seller->user)
    <section class="admin-linked-order">
        <span>@include('partials.ui-icon', ['name' => 'check'])</span>
        <div><strong>Accepted by {{ $seller->userName }} ({{ $seller->student?->matricNo }}) as Order #{{ $urgentRequest->order->orderID }}</strong><p>{{ $urgentRequest->effectiveStatus() === 'cancelled' ? 'The order was later cancelled. The agreed price was' : 'The request entered the normal payment and delivery lifecycle at' }} RM{{ $urgentRequest->order->agreedPrice }}.</p></div>
        @include('partials.admin-order-status', ['status' => $urgentRequest->order->orderStatus])
        <a href="{{ route('admin.orders.show', $urgentRequest->order) }}" class="btn btn-secondary btn-small">Inspect order</a>
    </section>
@else
    <section class="admin-panel admin-description-panel">
        <div class="admin-inline-empty"><strong>No seller accepted</strong><p>{{ $urgentRequest->effectiveStatus() === 'active' ? 'The request is still open to matching sellers.' : 'The five minutes ended without a seller accepting.' }}</p></div>
    </section>
@endif

<p class="admin-readonly-footer">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only. Admin does not close requests or accept them on a seller's behalf.</p>

@endsection
