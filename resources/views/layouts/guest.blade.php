<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') | Student Marketplace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}">

    {{-- Page specific stylesheets go here --}}
    @yield('styles')
</head>
<body>

<div class="page">

    {{-- ================= HEADER ================= --}}
    <header class="site-header">
        <div class="wrapper-wide">

            <a href="{{ route('home') }}" class="site-logo">
                <span class="logo-mark">SM</span>
                <span>Student Marketplace</span>
            </a>

            {{--
                The two states need a different NUMBER of children, not just
                different links, because .site-header .wrapper is laid out with
                space-between:

                  signed out - two children, so logo left and buttons right.
                  signed in  - three children, so the middle one is centred,
                               matching partials/app-nav.blade.php exactly.

                That is why the @auth branch is not simply different contents
                inside one <nav>.
            --}}
            @auth

                <nav class="main-nav">
                    <a href="{{ route('browse') }}" class="main-nav-link">Marketplace</a>
                </nav>

                <div class="user-box">
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-small">Log out</button>
                    </form>
                </div>

            @else

                {{-- Signed out: Log in / Register, supplied by the page. --}}
                <nav class="site-nav">
                    @yield('nav')
                </nav>

            @endauth

        </div>
    </header>

    {{-- ================= PAGE CONTENT ================= --}}
    <div class="page-body">
        @yield('content')
    </div>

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
