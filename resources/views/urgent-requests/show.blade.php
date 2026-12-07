@extends('layouts.app')

@section('title', 'Urgent request #'.$urgentRequest->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/urgent-requests.css') }}?v={{ filemtime(public_path('css/urgent-requests.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium">

    <p class="back-link"><a href="{{ route('urgent-requests.index') }}">&larr; My urgent requests</a></p>

    @php
        $effectiveStatus = $urgentRequest->effectiveStatus();
        $seconds = $urgentRequest->secondsRemaining();
        $order = $urgentRequest->order;
    @endphp

    {{--
        The live block. While the request is active it is pink-red with the
        countdown as its hero: the one moment in the app that is allowed to
        be loud. Once accepted or expired it calms down to lilac.
    --}}
    {{-- data-live-status: urgent-request-live.js re-checks this page while the
         request is active, and reloads once the server says otherwise. --}}
    <article class="live-block live-block-{{ $effectiveStatus }}" data-live-status="{{ $effectiveStatus }}">
        <p class="live-block-line">
            @include('partials.category-icon', ['icon' => $urgentRequest->category->icon])
            {{ $urgentRequest->category->name }}
            @if ($urgentRequest->compensation !== null)
                &middot; you pay RM{{ $urgentRequest->compensation }}
            @endif
        </p>

        @if ($effectiveStatus === 'active')
            {{--
                The dial: a ring that empties as the five minutes run out
                (urgent-request-countdown.js moves it with the digits; data-total
                is the full window). The two waves behind it are the request
                calling out to sellers. pathLength="100" lets the ring be
                measured in percent: dashoffset 0 is full, 100 is empty.
            --}}
            <div class="live-dial">
                <span class="live-wave" aria-hidden="true"></span>
                <span class="live-wave live-wave-late" aria-hidden="true"></span>
                <svg class="live-ring" viewBox="0 0 120 120" aria-hidden="true">
                    <circle class="live-ring-track" cx="60" cy="60" r="54"/>
                    <circle class="live-ring-fill" cx="60" cy="60" r="54" pathLength="100"
                            style="stroke-dashoffset: {{ 100 - min(100, round($seconds / 3, 2)) }}"/>
                </svg>
                <time class="live-countdown" data-expires-at="{{ $urgentRequest->expires_at->toIso8601String() }}" data-total="300">
                    {{ intdiv($seconds, 60) }}:{{ str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) }}
                </time>
            </div>
            <p class="live-block-sub">left for a seller to accept</p>
        @elseif ($effectiveStatus === 'expired')
            <h1 class="live-word">Time's up</h1>
            <p class="live-block-sub">Deadline was {{ $urgentRequest->expires_at->format('g:ia, j M') }}</p>
        @else
            {{-- A stamp. It lands once per request (urgent-request-live.js);
                 after that, and without JavaScript, it is simply there. --}}
            <h1 class="live-word live-stamp" data-stamp="{{ $urgentRequest->id }}">Accepted</h1>
            <p class="live-block-sub">A seller took this request</p>
        @endif

        @if ($urgentRequest->description)
            <p class="live-note">&ldquo;{{ $urgentRequest->description }}&rdquo;</p>
        @endif
    </article>

    @if ($order)
        {{-- The buyer's next move is to pay, so the card links straight to the order. --}}
        <section class="taken-card">
            <span class="seller-initials" aria-hidden="true">
                {{ collect(explode(' ', $order->seller->user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('') }}
            </span>
            <div class="taken-card-text">
                <h2>{{ $order->seller->user->name }} accepted</h2>
                <p>Order #{{ $order->id }} for RM{{ $order->agreed_price }}</p>
            </div>
            <a href="{{ route('orders.show', $order) }}" class="btn btn-primary">View order</a>
        </section>
    @else
        <section class="urgent-request-response-placeholder">
            <span class="attention-symbol">@include('partials.ui-icon', ['name' => 'clock'])</span>
            <div>
                @if ($effectiveStatus === 'active')
                    <h2>Waiting for a seller to accept</h2>
                    <p>Matching sellers can see your price. The first one to accept gets the job, and your order appears here.</p>
                @else
                    <h2>No seller accepted in time</h2>
                    <p>Still need it? Post it again. A higher price gets more sellers looking.</p>
                    <a href="{{ route('urgent-requests.create') }}" class="btn btn-amber urgent-request-again">Post a new request</a>
                @endif
            </div>
        </section>
    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/urgent-request-countdown.js') }}?v={{ filemtime(public_path('js/urgent-request-countdown.js')) }}"></script>
    <script src="{{ asset('js/urgent-request-live.js') }}?v={{ filemtime(public_path('js/urgent-request-live.js')) }}"></script>
@endsection
