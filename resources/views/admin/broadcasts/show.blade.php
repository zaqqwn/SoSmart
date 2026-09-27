@extends('layouts.admin')

@section('title', 'Broadcast #'.$broadcast->id)

@section('content')

<div class="admin-back-link"><a href="{{ route('admin.broadcasts.index') }}">&larr; Back to broadcast monitoring</a></div>

<section class="admin-broadcast-detail-head">
    <span class="admin-broadcast-detail-icon">@include('partials.category-icon', ['icon' => $broadcast->category->icon])</span>
    <div class="admin-content-title">
        <span class="eyebrow-label">Emergency Broadcast &middot; {{ $broadcast->category->name }}</span>
        <h1>Request #{{ $broadcast->id }}</h1>
        <p>Posted by <strong>{{ $broadcast->buyer->user->name }}</strong></p>
        <div class="admin-content-badges">@include('partials.admin-broadcast-status', ['broadcast' => $broadcast])<span class="role-pill">{{ $broadcast->responses->count() }} response{{ $broadcast->responses->count() === 1 ? '' : 's' }}</span></div>
    </div>
    <div class="admin-transaction-total"><span>Opening price</span><strong>{{ $broadcast->compensation === null ? 'Not set' : 'RM'.$broadcast->compensation }}</strong><small>Seller offers may differ</small></div>
</section>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'user'])<h2>Buyer</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Name</dt><dd>{{ $broadcast->buyer->user->name }}</dd></div>
            <div><dt>Matric number</dt><dd>{{ $broadcast->buyer->user->student?->matric_no }}</dd></div>
            <div><dt>Email</dt><dd>{{ $broadcast->buyer->user->email }}</dd></div>
            <div><dt>Account</dt><dd>{{ ucfirst($broadcast->buyer->user->account_status) }}</dd></div>
        </dl>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'clock'])<h2>Request timing</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Posted at</dt><dd>{{ $broadcast->expires_at->copy()->subMinutes(5)->format('j M Y, g:ia') }}</dd></div>
            <div><dt>Expired at</dt><dd>{{ $broadcast->expires_at->format('j M Y, g:ia') }}</dd></div>
            <div><dt>Stored status</dt><dd>{{ ucfirst($broadcast->status) }}</dd></div>
            <div><dt>Effective status</dt><dd>{{ ucfirst($broadcast->effectiveStatus()) }}</dd></div>
        </dl>
    </section>
</div>

<section class="admin-panel admin-description-panel admin-broadcast-description">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'broadcast'])<h2>Request description</h2></div>
    <p>{{ $broadcast->description ?: 'The buyer did not add a description.' }}</p>
</section>

<section class="admin-panel admin-description-panel">
    <div class="admin-panel-head admin-panel-head-between"><span>@include('partials.ui-icon', ['name' => 'money']) <strong>Seller responses</strong></span><small>Lowest offer first</small></div>
    @if ($broadcast->responses->isEmpty())
        <div class="admin-inline-empty"><strong>No seller responses</strong><p>This request received no offers.</p></div>
    @else
        <div class="admin-response-list">
            @foreach ($broadcast->responses as $response)
                <article class="admin-response-row @if ($response->status === 'accepted') is-accepted @endif">
                    <div class="admin-response-seller"><span class="admin-avatar">{{ collect(preg_split('/\s+/', trim($response->seller->user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span><span><strong>{{ $response->seller->user->name }}</strong><small>{{ $response->seller->user->student?->matric_no }}</small></span></div>
                    <p>{{ $response->message ?: 'No message supplied.' }}</p>
                    <strong class="admin-response-price">RM{{ $response->proposed_price }}</strong>
                    <span class="transaction-status transaction-response-{{ $response->status }}">{{ ucfirst($response->status) }}</span>
                </article>
            @endforeach
        </div>
    @endif
</section>

@if ($broadcast->order)
    <section class="admin-linked-order">
        <span>@include('partials.ui-icon', ['name' => 'check'])</span>
        <div><strong>Converted to Order #{{ $broadcast->order->id }}</strong><p>The accepted seller offer entered the normal payment and delivery lifecycle.</p></div>
        @include('partials.admin-order-status', ['status' => $broadcast->order->status])
        <a href="{{ route('admin.orders.show', $broadcast->order) }}" class="btn btn-secondary btn-small">Inspect order</a>
    </section>
@endif

<p class="admin-readonly-footer">@include('partials.ui-icon', ['name' => 'eye']) Monitoring only. Admin does not close requests or select offers on the buyer's behalf.</p>

@endsection
