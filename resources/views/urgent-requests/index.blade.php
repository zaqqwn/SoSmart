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
            <h1>Urgent requests</h1>
            <p>Need something within five minutes? Name your price and every matching seller sees it.</p>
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
        <a href="{{ route('urgent-requests.index', ['filter' => 'cancelled']) }}"
           class="category-tab @if ($filter === 'cancelled') is-active @endif">
            Cancelled <span class="tab-count">{{ $counts['cancelled'] }}</span>
        </a>
        <a href="{{ route('urgent-requests.index', ['filter' => 'expired']) }}"
           class="category-tab @if ($filter === 'expired') is-active @endif">
            Expired <span class="tab-count">{{ $counts['expired'] }}</span>
        </a>
    </nav>

    @if ($urgentRequests->isEmpty())
        <div class="empty-state urgent-request-empty">
            @include('partials.empty-scene', ['scene' => 'megaphone'])
            <h2>{{ $filter === 'all' ? 'No requests here' : 'No '.($filter === 'closed' ? 'accepted' : $filter).' requests here' }}</h2>
            <a href="{{ route('urgent-requests.create') }}" class="btn btn-amber">Post an urgent request</a>
        </div>
    @else
        <div class="urgent-request-list">
            @foreach ($urgentRequests as $urgentRequest)
                @php($effectiveStatus = $urgentRequest->effectiveStatus())
                <article class="urgent-request-card urgent-request-card-{{ $effectiveStatus }}">
                    @if ($effectiveStatus === 'active')
                        @include('partials.urgent-time-bar')
                    @endif
                    <div class="urgent-request-card-top">
                        <span class="urgent-request-status urgent-request-status-{{ $effectiveStatus }}">
                            {{-- Stored as "closed"; to the buyer that means a seller accepted. --}}
                            {{ $effectiveStatus === 'closed' ? 'Accepted' : ucfirst($effectiveStatus) }}
                        </span>
                        <span class="urgent-request-category">
                            @include('partials.category-icon', ['icon' => $urgentRequest->category->categoryIcon])
                            {{ $urgentRequest->category->categoryName }}
                        </span>
                        @if ($effectiveStatus === 'active')
                            <time class="urgent-request-countdown" data-expires-at="{{ $urgentRequest->urgentReqExpiresAt->toIso8601String() }}">
                                {{ intdiv($urgentRequest->secondsRemaining(), 60) }}m {{ $urgentRequest->secondsRemaining() % 60 }}s left
                            </time>
                        @else
                            <span class="urgent-request-time">{{ $urgentRequest->urgentReqExpiresAt->format('j M Y, g:ia') }}</span>
                        @endif
                    </div>

                    <h2 class="urgent-request-title">
                        <a href="{{ route('urgent-requests.show', $urgentRequest) }}">
                            {{ $urgentRequest->urgentReqDesc ?: 'Urgent '.$urgentRequest->category->categoryName.' request' }}
                        </a>
                    </h2>

                    <div class="urgent-request-card-bottom">
                        <span>
                            @if ($effectiveStatus === 'cancelled')
                                Order with {{ $urgentRequest->order->seller->user->userName }} was cancelled
                            @elseif ($urgentRequest->order)
                                Accepted by {{ $urgentRequest->order->seller->user->userName }}
                            @elseif ($effectiveStatus === 'active')
                                Waiting for a seller
                            @else
                                No seller accepted
                            @endif
                        </span>
                        @if ($urgentRequest->urgentReqCompensation !== null && $effectiveStatus !== 'cancelled')
                            <span class="urgent-request-price">You pay RM{{ $urgentRequest->urgentReqCompensation }}</span>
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
