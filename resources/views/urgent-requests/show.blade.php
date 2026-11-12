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
    <article class="live-block live-block-{{ $effectiveStatus }}">
        <p class="live-block-line">
            @include('partials.category-icon', ['icon' => $urgentRequest->category->icon])
            {{ $urgentRequest->category->name }}
            @if ($urgentRequest->compensation !== null)
                &middot; you pay RM{{ $urgentRequest->compensation }}
            @endif
        </p>

        @if ($effectiveStatus === 'active')
            {{-- data-total lets the bar below shrink in step with the digits. --}}
            <time class="live-countdown" data-expires-at="{{ $urgentRequest->expires_at->toIso8601String() }}" data-total="300">
                {{ intdiv($seconds, 60) }}:{{ str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) }}
            </time>
            <div class="live-bar" aria-hidden="true"><i style="width: {{ min(100, $seconds / 3) }}%"></i></div>
            <p class="live-block-sub">left for a seller to accept</p>
        @elseif ($effectiveStatus === 'expired')
            <h1 class="live-word">Time's up</h1>
            <p class="live-block-sub">Deadline was {{ $urgentRequest->expires_at->format('g:ia, j M') }}</p>
        @else
            <h1 class="live-word">Accepted</h1>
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
                    <p>You can post a new request if you still need help.</p>
                @endif
            </div>
        </section>
    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/urgent-request-countdown.js') }}?v={{ filemtime(public_path('js/urgent-request-countdown.js')) }}"></script>
@endsection
