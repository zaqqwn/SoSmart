{{--
    The page skeleton for every signed-in screen.

    layouts/guest.blade.php stays as it is and keeps serving the public pages -
    welcome, register, login, verify. The two are separate because the header
    is genuinely different: a visitor gets "Log in / Register", a student gets
    the marketplace navigation. One layout trying to be both would be a wall
    of @auth / @guest.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | SoSmart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Figtree:wght@400;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}?v={{ filemtime(public_path('css/header.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app-nav.css') }}?v={{ filemtime(public_path('css/app-nav.css')) }}">

    {{-- Page furniture every signed-in screen shares: headings, filter tabs,
         empty states, the two column detail layout, pagination. --}}
    <link rel="stylesheet" href="{{ asset('css/components.css') }}?v={{ filemtime(public_path('css/components.css')) }}">

    {{-- Page specific stylesheets go here --}}
    @yield('styles')
</head>
@php
    // One place decides the background tint for each family of pages. The
    // area's name is not repeated in a label: the active item in the
    // navigation bar already says where you are.
    $area = match (true) {
        request()->routeIs('urgent-requests.*') => 'urgent-requests',
        request()->routeIs('selling.*') => 'selling',
        request()->routeIs('orders.*', 'payments.*') => 'orders',
        request()->routeIs('profile.*') => 'profile',
        default => 'marketplace',
    };
@endphp
<body class="app-page area-{{ $area }}">

<div class="page">

    {{-- ================= HEADER ================= --}}
    @include('partials.app-nav')

    {{-- ================= PAGE CONTENT ================= --}}
    <a class="skip-link" href="#main-content">Skip to content</a>
    <main class="page-body" id="main-content">
        {{--
            Second-level tabs for an area with two list pages: My listings /
            Incoming orders, My requests / Available work. Printed here, above
            any message and above the page heading, so the tabs stay in the
            same place when you switch between the two pages.
        --}}
        @hasSection('subnav')
            <div class="wrapper">
                @yield('subnav')
            </div>
        @endif

        {{--
            Flash messages live in the layout, not in each page.

            After a redirect - order placed, listing saved, payment verified -
            the controller leaves a one-off message in the session with
            ->with('status', '...'), and it is printed here. Every screen gets
            that for free instead of repeating the same block.

            'status' is good news (green), 'problem' is an action that did not
            happen (red). Form errors still print next to their field.
        --}}
        {{-- Content width, so a flash message lines up with the page below it
             rather than with the wider navigation bar. --}}
        @if (session('status') || session('problem'))
            <div class="wrapper">
                @include('partials.flash-messages')
            </div>
        @endif

        @yield('content')
    </main>

    {{-- ================= FOOTER ================= --}}
    <footer class="site-footer">
        <div class="wrapper-wide">
            <p><strong>SoSmart</strong>. Buying and selling between UiTM students.</p>
        </div>
    </footer>

</div>

<script src="{{ asset('js/alerts.js') }}?v={{ filemtime(public_path('js/alerts.js')) }}"></script>
<script src="{{ asset('js/form-errors.js') }}?v={{ filemtime(public_path('js/form-errors.js')) }}"></script>
<script src="{{ asset('js/submit-busy.js') }}?v={{ filemtime(public_path('js/submit-busy.js')) }}"></script>

{{-- Page specific scripts go here --}}
@yield('scripts')

</body>
</html>
