<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') | SoSmart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Figtree:wght@400;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}?v={{ filemtime(public_path('css/components.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    @yield('styles')
</head>
<body class="admin-page">

<div class="page">
    @include('partials.admin-nav')

    <a class="skip-link" href="#admin-content">Skip to content</a>

    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Administration sections">
            <div class="admin-sidebar-heading">
                <span class="admin-sidebar-mark">A</span>
                <div>
                    <strong>Administration</strong>
                    <span>SoSmart control centre</span>
                </div>
            </div>

            <nav class="admin-menu">
                <span class="admin-menu-label">Overview</span>
                <a href="{{ route('admin.dashboard') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.dashboard')) is-active @endif"
                   @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'dashboard'])
                    Dashboard
                </a>

                <span class="admin-menu-label admin-menu-label-spaced">Accounts</span>
                <a href="{{ route('admin.users.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.users.*')) is-active @endif"
                   @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'users'])
                    Users
                </a>

                <span class="admin-menu-label admin-menu-label-spaced">Marketplace</span>
                <a href="{{ route('admin.listings.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.listings.*')) is-active @endif"
                   @if (request()->routeIs('admin.listings.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'store'])
                    Products &amp; services
                </a>
                <a href="{{ route('admin.categories.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.categories.*')) is-active @endif"
                   @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'grid'])
                    Categories
                </a>
                <a href="{{ route('admin.reviews.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.reviews.*')) is-active @endif"
                   @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'star'])
                    Reviews
                </a>

                <span class="admin-menu-label admin-menu-label-spaced">Transactions</span>
                <a href="{{ route('admin.orders.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.orders.*')) is-active @endif"
                   @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'orders'])
                    Orders &amp; payments
                </a>
                <a href="{{ route('admin.urgent-requests.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.urgent-requests.*')) is-active @endif"
                   @if (request()->routeIs('admin.urgent-requests.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'urgentRequest'])
                    Urgent requests
                </a>
            </nav>
        </aside>

        <main class="admin-content" id="admin-content">
            @include('partials.flash-messages')

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/alerts.js') }}?v={{ filemtime(public_path('js/alerts.js')) }}"></script>
<script src="{{ asset('js/form-errors.js') }}?v={{ filemtime(public_path('js/form-errors.js')) }}"></script>
<script src="{{ asset('js/submit-busy.js') }}?v={{ filemtime(public_path('js/submit-busy.js')) }}"></script>
@yield('scripts')
</body>
</html>
