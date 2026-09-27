<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') | Student Marketplace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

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
                    <span>SMEB control centre</span>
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
                    Manage users
                </a>

                <span class="admin-menu-label admin-menu-label-spaced">Marketplace</span>
                <a href="{{ route('admin.listings.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.listings.*')) is-active @endif"
                   @if (request()->routeIs('admin.listings.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'store'])
                    Listings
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
                <a href="{{ route('admin.broadcasts.index') }}"
                   class="admin-menu-link @if (request()->routeIs('admin.broadcasts.*')) is-active @endif"
                   @if (request()->routeIs('admin.broadcasts.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'broadcast'])
                    Broadcasts
                </a>
            </nav>
        </aside>

        <main class="admin-content" id="admin-content">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if (session('problem'))
                <div class="alert alert-warning" role="alert">{{ session('problem') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@yield('scripts')
</body>
</html>
