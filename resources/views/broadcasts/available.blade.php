@extends('layouts.app')

@section('title', 'Available emergency work')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('subnav')
    @include('partials.broadcast-nav')
@endsection

@section('content')

<div class="wrapper">

    <header class="broadcast-hero">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'send'])</span>
        <div>
            <span class="eyebrow-label">Seller opportunities</span>
            <h1>Available emergency work</h1>
            <p>Only live requests matching one of your available listing categories appear here.</p>
        </div>
    </header>

    @if (! $seller->is_available)
        <div class="empty-state broadcast-empty">
            <span class="empty-state-icon">@include('partials.ui-icon', ['name' => 'warning'])</span>
            <h2>Emergency work is turned off</h2>
            <p>Your normal listings remain available. Turn on broadcast availability from your profile when you are ready for urgent work.</p>
            <a href="{{ route('profile.edit') }}" class="btn btn-amber">Open availability settings</a>
        </div>
    @elseif ($broadcasts->isEmpty())
        <div class="empty-state broadcast-empty">
            <span class="empty-state-icon">@include('partials.ui-icon', ['name' => 'clock'])</span>
            <h2>No matching live requests</h2>
            <p>New five-minute requests will appear here when they match a category from your available listings.</p>
        </div>
    @else
        <div class="broadcast-list seller-broadcast-list">
            @foreach ($broadcasts as $broadcast)
                @php($ownResponse = $broadcast->responses->first())
                <article class="broadcast-card seller-broadcast-card">
                    <div class="broadcast-card-top">
                        <span class="broadcast-status broadcast-status-active">Live</span>
                        <span class="broadcast-category">
                            @include('partials.category-icon', ['icon' => $broadcast->category->icon])
                            {{ $broadcast->category->name }}
                        </span>
                        <time class="broadcast-countdown" data-expires-at="{{ $broadcast->expires_at->toIso8601String() }}">
                            {{ intdiv($broadcast->secondsRemaining(), 60) }}m {{ $broadcast->secondsRemaining() % 60 }}s left
                        </time>
                    </div>

                    <div class="seller-broadcast-body">
                        <div>
                            <span class="eyebrow-label">Requested by {{ $broadcast->buyer->user->name }}</span>
                            <h2>{{ $broadcast->description ?: 'Urgent '.$broadcast->category->name.' request' }}</h2>
                            <p class="sealed-offer-note">
                                @include('partials.ui-icon', ['name' => 'shield'])
                                {{ $broadcast->responses_count }} sealed offer{{ $broadcast->responses_count === 1 ? '' : 's' }} received. Other sellers' prices are private.
                            </p>
                        </div>

                        <div class="seller-broadcast-action">
                            @if ($ownResponse)
                                <span class="own-offer-label">Your offer</span>
                                <strong>RM{{ $ownResponse->proposed_price }}</strong>
                                <a href="{{ route('broadcasts.respond', $broadcast) }}" class="btn btn-secondary">View your offer</a>
                            @else
                                <span class="own-offer-label">Buyer suggestion</span>
                                <strong>{{ $broadcast->compensation !== null ? 'RM'.$broadcast->compensation : 'Open price' }}</strong>
                                <a href="{{ route('broadcasts.respond', $broadcast) }}" class="btn btn-amber">Respond</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $broadcasts])
    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/broadcast-countdown.js') }}?v={{ filemtime(public_path('js/broadcast-countdown.js')) }}"></script>
@endsection
