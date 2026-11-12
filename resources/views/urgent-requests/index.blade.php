@extends('layouts.app')

@section('title', 'Urgent requests')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/urgent-requests.css') }}?v={{ filemtime(public_path('css/urgent-requests.css')) }}">
@endsection

@section('subnav')
    @include('partials.urgent-request-nav')
@endsection

@section('content')

<div class="wrapper">

    <header class="urgent-request-hero">
        <span class="urgent-request-hero-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
        <div>
            <span class="eyebrow-label">Five-minute network</span>
            <h1>Urgent requests</h1>
            <p>Ask matching available sellers for urgent help when an ordinary listing does not fit.</p>
        </div>
        <a href="{{ route('urgent-requests.create') }}" class="btn btn-amber">
            @include('partials.ui-icon', ['name' => 'plus']) New request
        </a>
    </header>

    <nav class="category-tabs filter-tabs urgent-request-tabs" aria-label="Filter your urgent requests">
        <a href="{{ route('urgent-requests.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">All</a>
        <a href="{{ route('urgent-requests.index', ['filter' => 'active']) }}"
           class="category-tab @if ($filter === 'active') is-active @endif">
            Active <span class="tab-count">{{ $counts['active'] }}</span>
        </a>
        <a href="{{ route('urgent-requests.index', ['filter' => 'closed']) }}"
           class="category-tab @if ($filter === 'closed') is-active @endif">
            Accepted <span class="tab-count">{{ $counts['closed'] }}</span>
        </a>
        <a href="{{ route('urgent-requests.index', ['filter' => 'expired']) }}"
           class="category-tab @if ($filter === 'expired') is-active @endif">
            Expired <span class="tab-count">{{ $counts['expired'] }}</span>
        </a>
    </nav>

    @if ($urgentRequests->isEmpty())
        <div class="empty-state urgent-request-empty">
            <span class="empty-state-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
            <h2>{{ $filter === 'all' ? 'No requests here' : 'No '.($filter === 'closed' ? 'accepted' : $filter).' requests here' }}</h2>
            <p>Your urgent requests and their five-minute status will appear here.</p>
            <a href="{{ route('urgent-requests.create') }}" class="btn btn-amber">Post an urgent request</a>
        </div>
    @else
        <div class="urgent-request-list">
            @foreach ($urgentRequests as $urgentRequest)
                @php($effectiveStatus = $urgentRequest->effectiveStatus())
                <article class="urgent-request-card urgent-request-card-{{ $effectiveStatus }}">
                    <div class="urgent-request-card-top">
                        <span class="urgent-request-status urgent-request-status-{{ $effectiveStatus }}">
                            {{-- Stored as "closed"; to the buyer that means a seller accepted. --}}
                            {{ $effectiveStatus === 'closed' ? 'Accepted' : ucfirst($effectiveStatus) }}
                        </span>
                        <span class="urgent-request-category">
                            @include('partials.category-icon', ['icon' => $urgentRequest->category->icon])
                            {{ $urgentRequest->category->name }}
                        </span>
                        @if ($effectiveStatus === 'active')
                            <time class="urgent-request-countdown" data-expires-at="{{ $urgentRequest->expires_at->toIso8601String() }}">
                                {{ intdiv($urgentRequest->secondsRemaining(), 60) }}m {{ $urgentRequest->secondsRemaining() % 60 }}s left
                            </time>
                        @else
                            <span class="urgent-request-time">{{ $urgentRequest->expires_at->format('j M Y, g:ia') }}</span>
                        @endif
                    </div>

                    <h2 class="urgent-request-title">
                        <a href="{{ route('urgent-requests.show', $urgentRequest) }}">
                            {{ $urgentRequest->description ?: 'Urgent '.$urgentRequest->category->name.' request' }}
                        </a>
                    </h2>

                    <div class="urgent-request-card-bottom">
                        <span>
                            @if ($urgentRequest->order)
                                Accepted by {{ $urgentRequest->order->seller->user->name }}
                            @elseif ($effectiveStatus === 'active')
                                Waiting for a seller
                            @else
                                No seller accepted
                            @endif
                        </span>
                        @if ($urgentRequest->compensation !== null)
                            <span class="urgent-request-price">You pay RM{{ $urgentRequest->compensation }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $urgentRequests])
    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/urgent-request-countdown.js') }}?v={{ filemtime(public_path('js/urgent-request-countdown.js')) }}"></script>
@endsection
