<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') | Student Marketplace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Figtree:wght@400;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}?v={{ filemtime(public_path('css/header.css')) }}">

    {{-- Page specific stylesheets go here --}}
    @yield('styles')
</head>
<body>

<div class="page">

    {{-- ================= HEADER ================= --}}
    @auth
        @include('partials.app-nav')
    @else
    <header class="site-header">
        <div class="wrapper-wide">

            <a href="{{ route('home') }}" class="site-logo" aria-label="SMEBS home">
                @include('partials.brand-logo', ['class' => 'site-logo-image'])
                <span class="site-logo-text">SMEBS</span>
            </a>

            {{-- Signed out: Log in / Register, supplied by the page. --}}
            <nav class="site-nav">
                @yield('nav')
            </nav>

        </div>
    </header>
    @endauth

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

<script src="{{ asset('js/alerts.js') }}?v={{ filemtime(public_path('js/alerts.js')) }}"></script>
<script src="{{ asset('js/form-errors.js') }}?v={{ filemtime(public_path('js/form-errors.js')) }}"></script>

{{-- Page specific scripts go here --}}
@yield('scripts')

</body>
</html>
