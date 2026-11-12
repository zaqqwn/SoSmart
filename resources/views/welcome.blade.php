@extends('layouts.guest')

@section('title', 'Campus marketplace for UiTM students')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">
@endsection

@section('nav')
    <a href="{{ route('login') }}" class="nav-link">Log in</a>
    <a href="{{ route('register') }}" class="btn btn-primary">Register</a>
@endsection

@section('content')

{{-- ================= HERO ================= --}}
<section class="hero">
    <div class="wrapper">

        <p class="eyebrow">For UiTM students only</p>

        <h1>
            Buy and sell on campus &mdash; and shout when you need something
            <span class="highlight">right now</span>.
        </h1>

        <p>
            List a service or an item, order from students you already share a campus with,
            and pay directly by DuitNow. When something is urgent, post an urgent request and every
            available seller hears you at once.
        </p>

        @guest
            <div class="hero-actions">
                <a href="{{ route('register') }}" class="btn btn-primary">Create your account</a>
                <a href="{{ route('login') }}" class="btn btn-secondary">I already have one</a>
            </div>
        @else
            <div class="hero-actions">
                <a href="{{ route('browse') }}" class="btn btn-primary">Go to the marketplace</a>
            </div>
        @endguest

    </div>
</section>

{{-- ================= THREE FEATURES ================= --}}
<section class="wrapper">
    <div class="feature-grid">

        <article class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M3 6h14M3 10h14M3 14h9" stroke-linecap="round"/>
                </svg>
            </div>
            <h2>Listings, not classifieds</h2>
            <p>
                Food runs, printing, transport, second-hand goods. Browse by category and
                see who is available before you order.
            </p>
        </article>

        <article class="feature-card">
            <div class="feature-icon">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <rect x="3" y="5" width="14" height="10" rx="2"/>
                    <path d="M3 9h14" stroke-linecap="round"/>
                </svg>
            </div>
            <h2>Paid student to student</h2>
            <p>
                Scan the seller's DuitNow QR and upload your receipt. The seller confirms it
                landed before they start, so nobody works for free.
            </p>
        </article>

        <article class="feature-card feature-urgent-request">
            <div class="feature-icon">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M10 3v3M10 14v3M3 10h3M14 10h3M5.5 5.5l2 2M12.5 12.5l2 2M14.5 5.5l-2 2M7.5 12.5l-2 2"
                          stroke-linecap="round"/>
                </svg>
            </div>
            <h2>Urgent request</h2>
            <p>
                Need a ride in ten minutes? Post it once with your price. Every available
                seller in that category is notified, and the first to accept takes the job.
            </p>
        </article>

    </div>
</section>

@endsection
