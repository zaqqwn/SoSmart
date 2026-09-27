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
    <title>@yield('title', 'Home') | Student Marketplace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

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
    // One place decides the visual context for each family of pages.
    $area = match (true) {
        request()->routeIs('broadcasts.*') => 'broadcasts',
        request()->routeIs('selling.*') => 'selling',
        request()->routeIs('orders.*', 'payments.*') => 'orders',
        request()->routeIs('notifications.*') => 'notifications',
        request()->routeIs('profile.*') => 'profile',
        default => 'marketplace',
    };
    $areaDetails = [
        'marketplace' => ['bag', 'Home', 'Find a little help on campus.'],
        'broadcasts' => ['broadcast', 'Emergency broadcast', 'Five minutes to reach matching available sellers.'],
        'orders' => ['orders', 'My orders', 'From the first request to the final handover.'],
        'selling' => ['store', 'Seller workspace', 'Your listings, your customers, your next move.'],
        'profile' => ['user', 'Your account', 'Keep your details and payment QR up to date.'],
        'notifications' => ['bell', 'Notifications', 'Updates from your orders and emergency broadcasts.'],
    ];
@endphp
<body class="app-page area-{{ $area }}">

<div class="page">

    {{-- ================= HEADER ================= --}}
    @include('partials.app-nav')

    {{-- ================= PAGE CONTENT ================= --}}
    <a class="skip-link" href="#main-content">Skip to content</a>
    <main class="page-body" id="main-content">
        <div class="wrapper section-context">
            <span class="section-label">@include('partials.ui-icon', ['name' => $areaDetails[$area][0]]) {{ $areaDetails[$area][1] }}</span>
            <span class="section-caption">{{ $areaDetails[$area][2] }}</span>
        </div>

        {{--
            Flash messages live in the layout, not in each page.

            After a redirect - order placed, listing saved, payment verified -
            the controller leaves a one-off message in the session with
            ->with('status', '...'), and it is printed here. Every screen gets
            that for free instead of repeating the same block.

            'status' is good news, 'problem' is bad news that is not a form
            validation error. Form errors still print next to their field.
        --}}
        {{-- Content width, so a flash message lines up with the page below it
             rather than with the wider navigation bar. --}}
        @if (session('status'))
            <div class="wrapper">
                <div class="alert alert-success flash-message" role="status">{{ session('status') }}</div>
            </div>
        @endif

        @if (session('problem'))
            <div class="wrapper">
                <div class="alert alert-warning flash-message" role="alert">{{ session('problem') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- ================= FOOTER ================= --}}
    <footer class="site-footer">
        <div class="wrapper-wide">
            <p>UiTM Student Marketplace with Emergency Broadcast System &middot; CSP650 Final Year Project</p>
        </div>
    </footer>

</div>

{{-- Page specific scripts go here --}}
@yield('scripts')

</body>
</html>
