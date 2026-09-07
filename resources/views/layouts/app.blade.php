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
    <title>@yield('title', 'Marketplace') | Student Marketplace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-nav.css') }}">

    {{-- Page furniture every signed-in screen shares: headings, filter tabs,
         empty states, the two column detail layout, pagination. --}}
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">

    {{-- Page specific stylesheets go here --}}
    @yield('styles')
</head>
<body>

<div class="page">

    {{-- ================= HEADER ================= --}}
    @include('partials.app-nav')

    {{-- ================= PAGE CONTENT ================= --}}
    <div class="page-body">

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
                <div class="alert alert-success flash-message">{{ session('status') }}</div>
            </div>
        @endif

        @if (session('problem'))
            <div class="wrapper">
                <div class="alert alert-warning flash-message">{{ session('problem') }}</div>
            </div>
        @endif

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
