{{--
    Landing flythrough, in progress (development only; the route exists only when
    APP_ENV=local). Scroll to fly. Add ?debug=1 for the path tools; with it, ?p=0.42 opens
    with the slider in control at that story progress.
    The scene itself is drawn by resources/js/flythrough/ (bundled by Vite).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Flythrough | SoSmart</title>
    <meta name="description" content="SoSmart: the UiTM marketplace run by students, with five-minute Urgent Requests.">
    <meta name="theme-color" content="#173f2a">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/flythrough.css') }}?v={{ filemtime(public_path('css/flythrough.css')) }}">
    @vite('resources/js/flythrough/main.js')
</head>
<body class="flythrough-dev">

{{-- ================= ACCOUNT BAR =================
     Fixed over the whole film, so a returning student can log in from the first frame
     instead of scrolling through the story. First in the page, so it is also the first Tab.
     Register glows once when the "verified UiTM students" line arrives (accountBar.js). --}}
<header class="fly-bar">
    {{-- Not a link: this page is the home page. --}}
    <p class="fly-bar-brand">
        @include('partials.brand-logo', ['class' => 'fly-bar-logo'])
        <span>SoSmart</span>
    </p>

    <nav class="fly-bar-nav" aria-label="Account">
        @auth
            <a class="fly-bar-link fly-bar-main" href="{{ route('browse') }}">Go to Marketplace</a>
        @else
            <a class="fly-bar-link" href="{{ route('login') }}">Log in</a>
            <a class="fly-bar-link fly-bar-main" href="{{ route('register') }}" data-fly-register>Register</a>
        @endauth
    </nav>
</header>

{{-- Pinned by ScrollTrigger for 5.5 screens of scrolling (about 650vh in all). --}}
<div class="flythrough-stage" data-flythrough>
    <canvas class="flythrough-canvas" aria-label="A flight over a student campus: useful posts buried in group chats become service cards"></canvas>

    {{-- Story lines are added by overlays.js from timeline.js OVERLAY_BEATS. --}}
    {{-- Skip intro jumps straight to the hero (main.js); without JavaScript the hero is
         already showing, so the plain link has nowhere better to go. --}}
    <div class="fly-overlays" data-fly-overlays>
        <div class="fly-cue" data-fly-cue>
            <p>Scroll to explore <span aria-hidden="true">&darr;</span></p>
            <a class="fly-skip" href="#fly-hero-title" data-fly-skip>Skip intro</a>
        </div>
    </div>

    {{-- ================= HERO =================
         The flight ends inside the phone screen; ending.js switches this on once the
         screen's plain green fills the window (same green), then fades the parts in.
         Without JavaScript it is simply visible. --}}
    <section class="fly-hero" data-fly-hero aria-labelledby="fly-hero-title">
        <div class="fly-hero-inner">
            <div class="fly-hero-copy">
                <div data-fly-hero-part>
                    <p class="fly-hero-brand">SoSmart</p>
                    <h1 class="fly-hero-title" id="fly-hero-title" tabindex="-1">The UiTM marketplace, run by students.</h1>
                </div>

                <div data-fly-hero-part>
                    <p class="fly-hero-lead">
                        Food runs, rides, printing and used books from verified UiTM students, paid
                        straight to the seller by DuitNow QR. In a hurry? Post an Urgent Request with
                        your price: it stays open for five minutes, and the first matching seller to
                        accept it gets the order.
                    </p>
                    <div class="fly-hero-actions">
                        <a class="fly-btn fly-btn-main" href="{{ route('browse') }}">Browse Marketplace</a>
                        <a class="fly-btn fly-btn-urgent" href="{{ route('urgent-requests.create') }}">Post a Request</a>
                    </div>
                    {{-- One per problem in the problem statement: finding, trust, tracking. --}}
                    <ul class="fly-hero-facts">
                        <li>Search by category, not by scrolling chats</li>
                        <li>Verified UiTM students, rated by buyers</li>
                        <li>Every order step tracked</li>
                    </ul>
                </div>
            </div>

            {{-- The same order the story ended on, delivered, now as the real screen. --}}
            <div class="fly-order" data-fly-hero-part aria-hidden="true">
                <div class="fly-order-top">
                    <span class="fly-order-pill">Urgent request</span>
                    <span class="fly-order-state">&check; Delivered</span>
                </div>
                <p class="fly-order-title">Food to Block B</p>
                <p class="fly-order-sub">Aina <span class="fly-order-verified">&check; Verified student</span> &starf; 4.9</p>
                <ol class="fly-order-steps">
                    <li>Accepted</li>
                    <li>Paid</li>
                    <li>In progress</li>
                    <li>Delivered</li>
                </ol>
                <div class="fly-order-foot">
                    <span class="fly-order-price">RM6</span>
                    <span>Confirm you received it</span>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- What follows the hero on the real homepage is still to be decided; this keeps the
     same green so the hero scrolls away into it instead of into a white page. --}}
<footer class="flythrough-after">
    <p><strong>SoSmart</strong>. Buying and selling between UiTM students.</p>
</footer>

@if (request()->query('debug') === '1')
    {{-- ================= DEBUG PANEL (filled in by debug.js) ================= --}}
    <aside class="fd-panel" data-flythrough-debug>
        <div class="fd-row">
            <label for="fd-progress">Story progress</label>
            <input type="range" id="fd-progress" min="0" max="1" step="0.001" value="0" list="fd-keyframes" data-fd-progress>
            <output for="fd-progress" data-fd-value>0.000</output>
            <datalist id="fd-keyframes"></datalist>
        </div>

        <div class="fd-row">
            <button type="button" data-fd-prev>&larr; Keyframe</button>
            <button type="button" data-fd-next>Keyframe &rarr;</button>
            <label><input type="checkbox" data-fd-overview> Overview camera (drag to orbit)</label>
            <label><input type="checkbox" data-fd-paths checked> Paths and labels</label>
            <button type="button" data-fd-copy>Copy this view as a keyframe</button>
        </div>

        <dl class="fd-readout">
            <div><dt>Control</dt><dd data-fd-control></dd></div>
            <div><dt>Scroll</dt><dd data-fd-scroll></dd></div>
            <div><dt>Act</dt><dd data-fd-act></dd></div>
            <div><dt>Beat</dt><dd data-fd-beat></dd></div>
            <div><dt>Camera</dt><dd data-fd-cam></dd></div>
            <div><dt>Looks at</dt><dd data-fd-look></dd></div>
        </dl>

        <textarea class="fd-snippet" rows="1" readonly hidden aria-label="Keyframe line to paste into cameraPath.js" data-fd-snippet></textarea>
    </aside>
@endif

</body>
</html>
