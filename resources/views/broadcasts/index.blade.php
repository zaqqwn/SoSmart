@extends('layouts.app')

@section('title', 'Emergency broadcasts')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('subnav')
    @include('partials.broadcast-nav')
@endsection

@section('content')

<div class="wrapper">

    <header class="broadcast-hero">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'broadcast'])</span>
        <div>
            <span class="eyebrow-label">Five-minute network</span>
            <h1>Emergency broadcasts</h1>
            <p>Ask matching available sellers for urgent help when an ordinary listing does not fit.</p>
        </div>
        <a href="{{ route('broadcasts.create') }}" class="btn btn-amber">
            @include('partials.ui-icon', ['name' => 'plus']) New request
        </a>
    </header>

    <nav class="category-tabs filter-tabs broadcast-tabs" aria-label="Filter your broadcasts">
        <a href="{{ route('broadcasts.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">All</a>
        <a href="{{ route('broadcasts.index', ['filter' => 'active']) }}"
           class="category-tab @if ($filter === 'active') is-active @endif">
            Active <span class="tab-count">{{ $counts['active'] }}</span>
        </a>
        <a href="{{ route('broadcasts.index', ['filter' => 'closed']) }}"
           class="category-tab @if ($filter === 'closed') is-active @endif">
            Closed <span class="tab-count">{{ $counts['closed'] }}</span>
        </a>
        <a href="{{ route('broadcasts.index', ['filter' => 'expired']) }}"
           class="category-tab @if ($filter === 'expired') is-active @endif">
            Expired <span class="tab-count">{{ $counts['expired'] }}</span>
        </a>
    </nav>

    @if ($broadcasts->isEmpty())
        <div class="empty-state broadcast-empty">
            <span class="empty-state-icon">@include('partials.ui-icon', ['name' => 'broadcast'])</span>
            <h2>{{ $filter === 'all' ? 'No requests here' : 'No '.$filter.' requests here' }}</h2>
            <p>Your emergency requests and their five-minute status will appear here.</p>
            <a href="{{ route('broadcasts.create') }}" class="btn btn-amber">Post an emergency request</a>
        </div>
    @else
        <div class="broadcast-list">
            @foreach ($broadcasts as $broadcast)
                @php($effectiveStatus = $broadcast->effectiveStatus())
                <article class="broadcast-card broadcast-card-{{ $effectiveStatus }}">
                    <div class="broadcast-card-top">
                        <span class="broadcast-status broadcast-status-{{ $effectiveStatus }}">
                            {{ ucfirst($effectiveStatus) }}
                        </span>
                        <span class="broadcast-category">
                            @include('partials.category-icon', ['icon' => $broadcast->category->icon])
                            {{ $broadcast->category->name }}
                        </span>
                        @if ($effectiveStatus === 'active')
                            <time class="broadcast-countdown" data-expires-at="{{ $broadcast->expires_at->toIso8601String() }}">
                                {{ intdiv($broadcast->secondsRemaining(), 60) }}m {{ $broadcast->secondsRemaining() % 60 }}s left
                            </time>
                        @else
                            <span class="broadcast-time">{{ $broadcast->expires_at->format('j M Y, g:ia') }}</span>
                        @endif
                    </div>

                    <h2 class="broadcast-title">
                        <a href="{{ route('broadcasts.show', $broadcast) }}">
                            {{ $broadcast->description ?: 'Urgent '.$broadcast->category->name.' request' }}
                        </a>
                    </h2>

                    <div class="broadcast-card-bottom">
                        <span>{{ $broadcast->responses_count }} seller response{{ $broadcast->responses_count === 1 ? '' : 's' }}</span>
                        @if ($broadcast->compensation !== null)
                            <span class="broadcast-offer">Suggested RM{{ $broadcast->compensation }}</span>
                        @else
                            <span class="broadcast-offer">Open to seller offers</span>
                        @endif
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
