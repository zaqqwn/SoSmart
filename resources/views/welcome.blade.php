@extends('layouts.guest')

{{--
    The public landing page (HomeController).

    Built around the logo: a market stall whose awning is the urgent-request
    megaphone. The hero IS that stall, with the newest real listings hanging
    on it as price tags, so a visitor sees what is on sale before reading a
    word about it.
--}}

@section('title', 'Buy and sell between UiTM students')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/stall.css') }}?v={{ filemtime(public_path('css/stall.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">
@endsection

@section('nav')
    <a href="{{ route('login') }}" class="nav-link">Log in</a>
    <a href="{{ route('register') }}" class="btn btn-primary">Register</a>
@endsection

@section('content')
<div class="landing">

{{-- ================= HERO: THE STALL ================= --}}
{{-- The stall stands in the pasar malam scene (partials/market-scene). --}}
<section class="landing-hero market-scene" data-scene>

    @include('partials.market-scene')

    <div class="wrapper">

        <div class="hero-copy">
            <h1>The campus market, run by UiTM students.</h1>

            <p class="hero-lead">
                Nasi lemak before class, printing the night before a deadline, a lift to the KTM station.
                Order from another student and pay them directly by DuitNow.
            </p>

            <div class="hero-actions">
                @guest
                    <a href="{{ route('register') }}" class="btn btn-primary">Register with your UiTM email</a>
                    <a href="{{ route('login') }}" class="btn btn-secondary">Log in</a>
                @else
                    <a href="{{ route('browse') }}" class="btn btn-primary">Go to the marketplace</a>
                @endguest
            </div>

            {{-- One hard fact, counted live. --}}
            <ul class="hero-facts">
                <li>
                    <span class="live-dot" aria-hidden="true"></span>
                    <strong>{{ $listingCount }}</strong> {{ Str::plural('listing', $listingCount) }} from
                    <strong>{{ $sellerCount }}</strong> {{ Str::plural('seller', $sellerCount) }}, open now
                </li>
                @if ($urgentCount > 0)
                    <li class="fact-urgent">
                        <span class="live-dot" aria-hidden="true"></span>
                        <strong>{{ $urgentCount }}</strong> urgent {{ Str::plural('request', $urgentCount) }} waiting for a seller
                    </li>
                @endif
            </ul>
        </div>

        <div class="scene-stall">
            @include('partials.stall', ['tags' => $tags, 'depth' => true])
        </div>

    </div>
</section>

{{-- ================= URGENT REQUEST ================= --}}
<section class="landing-urgent" data-reveal>
    <div class="wrapper">

        <div class="urgent-copy">
            <h2>Need it right now?</h2>
            <p>
                Post an urgent request with your own price. Every available seller in that
                category is notified, and the first to accept gets the job.
            </p>
            <p>
                Nobody takes it within five minutes? The request closes on its own and you pay nothing.
            </p>
        </div>

        {{-- A picture of the real request card, not a live request. --}}
        <div class="urgent-demo" role="img"
             aria-label="Example urgent request: printing 20 copies of notes, RM6.00, 4 minutes left">
            <div class="urgent-demo-head">
                <svg class="megaphone" viewBox="0 0 72 48" aria-hidden="true">
                    <path class="megaphone-body" d="M6 18h10l20-12v36L16 30H6a3 3 0 0 1-3-3v-6a3 3 0 0 1 3-3Z"/>
                    <path class="wave wave-1" d="M44 16c4 4 4 12 0 16"/>
                    <path class="wave wave-2" d="M51 10c8 8 8 20 0 28"/>
                    <path class="wave wave-3" d="M58 4c12 12 12 28 0 40"/>
                </svg>
                <span class="urgent-demo-timer">4:12 left</span>
            </div>
            <div class="urgent-demo-body">
                <span class="urgent-demo-category">Printing</span>
                <p>20 copies of lecture notes, A4 black and white. Pick up at Kolej Melati.</p>
                <div class="urgent-demo-foot">
                    <strong>RM6.00</strong>
                    <span class="urgent-demo-button">Accept request</span>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- ================= HOW PAYING WORKS ================= --}}
<section class="landing-pay">
    <div class="wrapper">

        <h2>Pay the seller directly.</h2>

        {{-- A real sequence, so it is numbered. --}}
        <ol class="pay-steps">
            <li>
                <h3>Place the order</h3>
                <p>Choose a listing and order. The seller accepts it before you pay anything.</p>
            </li>
            <li>
                <h3>Scan their DuitNow QR</h3>
                <p>Pay to the seller's own QR code, then upload your receipt in the order.</p>
            </li>
            <li>
                <h3>The seller confirms</h3>
                <p>The seller checks the money arrived before starting. When the job is done, you rate them.</p>
            </li>
        </ol>

        @guest
            <a href="{{ route('register') }}" class="btn btn-primary pay-cta">Create a free account</a>
        @endguest

    </div>
</section>

</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/market-scene.js') }}?v={{ filemtime(public_path('js/market-scene.js')) }}" defer></script>
    <script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}" defer></script>
@endsection
