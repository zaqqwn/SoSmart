{{--
    The bar across the top of every signed-in page.

    Kept out of layouts/app.blade.php so that adding a link later - Selling,
    My Orders, Broadcast - is a one line change in one file, and the layout
    itself never has to be touched again.
--}}
<header class="site-header">
    <div class="wrapper-wide">

        {{--
            The logo and the navigation are wrapped together so the header bar
            has exactly TWO flex children: this group on the left, and the user
            box on the right. Left as three separate children, space-between
            would push the navigation into the middle of the bar.
        --}}
        <div class="header-left">

            {{-- --- LOGO, BACK TO THE MARKETPLACE --- --}}
            <a href="{{ route('home') }}" class="site-logo">
                <span class="logo-mark">SM</span>
                <span>Student Marketplace</span>
            </a>

        </div>

            {{--
                routeIs() compares the current route name with the one given,
                so the link for the page you are already on is highlighted.
                aria-current tells a screen reader the same thing the colour
                tells everybody else.
            --}}
            <nav class="main-nav">
                <a href="{{ route('browse') }}"
                   class="main-nav-link @if (request()->routeIs('browse')) is-active @endif"
                   @if (request()->routeIs('browse')) aria-current="page" @endif>
                    Marketplace
                </a>

                <a href="{{ route('orders.index') }}"
                   class="main-nav-link @if (request()->routeIs('orders.*')) is-active @endif"
                   @if (request()->routeIs('orders.*')) aria-current="page" @endif>
                    My orders
                </a>

                <a href="{{ route('selling.index') }}"
                   class="main-nav-link @if (request()->routeIs('selling.*')) is-active @endif"
                   @if (request()->routeIs('selling.*')) aria-current="page" @endif>
                    Selling
                </a>
            </nav>

        {{-- --- WHO IS SIGNED IN --- --}}
        <div class="user-box">
            {{-- Your name is the way into your profile, the usual convention. --}}
            <a href="{{ route('profile.edit') }}"
               class="user-name @if (request()->routeIs('profile.*')) is-active @endif">
                {{ auth()->user()->name }}
            </a>

            {{--
                Logging out is a POST, not a link. A GET request must not
                change anything on the server, and any page on the internet
                can point an <img> at a GET url and log the user out.
            --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-small">Log out</button>
            </form>
        </div>

    </div>
</header>
