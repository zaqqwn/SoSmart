{{--
    The bar across the top of every signed-in page.

    Kept out of layouts/app.blade.php so that adding a link later - Selling,
    My Orders, Urgent - is a one line change in one file, and the layout
    itself never has to be touched again.
--}}
<header class="site-header">
    <div class="wrapper-wide">

        {{--
            Three groups keep the header readable: logo, main navigation,
            and account controls. The header stylesheet wraps them when needed.
        --}}
        <div class="header-left">

            {{-- --- LOGO, BACK TO THE LANDING PAGE (THE STALL) ---
                 The Home tab below already leads to the marketplace feed. --}}
            <a href="{{ route('home') }}" class="site-logo" aria-label="SoSmart home">
                @include('partials.brand-logo', ['class' => 'site-logo-image'])
                <span class="site-logo-text">SoSmart</span>
            </a>

        </div>

            {{--
                routeIs() compares the current route name with the one given,
                so the link for the page you are already on is highlighted.
                aria-current tells a screen reader the same thing the colour
                tells everybody else.
            --}}
            {{--
                On a desktop this is the row of links in the top bar. On a
                phone (header.css, below 760px) the same nav drops to the
                bottom of the screen as a tab bar, with Urgent raised in
                the middle: the one pink-red thing on an otherwise calm page.
            --}}
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('browse') }}"
                   class="main-nav-link @if (request()->routeIs('browse', 'items.*')) is-active @endif"
                   @if (request()->routeIs('browse', 'items.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'home'])
                    Home
                </a>

                @if ($navBuying)
                <a href="{{ route('orders.index') }}"
                   class="main-nav-link @if (request()->routeIs('orders.*', 'payments.*')) is-active @endif"
                   @if (request()->routeIs('orders.*', 'payments.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'orders'])
                    My orders
                    @if ($buyerOpenOrderCount > 0)
                        <span class="nav-count"
                              aria-label="{{ $buyerOpenOrderCount }} open order{{ $buyerOpenOrderCount === 1 ? '' : 's' }}">
                            {{ $buyerOpenOrderCount }}
                        </span>
                    @endif
                </a>
                @endif

                <a href="{{ route('urgent-requests.index') }}"
                   class="main-nav-link urgent-request-link @if (request()->routeIs('urgent-requests.*')) is-active @endif"
                   @if (request()->routeIs('urgent-requests.*')) aria-current="page" @endif>
                    <span class="urgent-request-mark">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
                    Urgent
                    @if ($urgentRequestOpportunityCount > 0)
                        <span class="nav-count"
                              aria-label="{{ $urgentRequestOpportunityCount }} open matching urgent request{{ $urgentRequestOpportunityCount === 1 ? '' : 's' }}">
                            {{ $urgentRequestOpportunityCount }}
                        </span>
                    @endif
                </a>

                @if ($navSelling)
                <a href="{{ route('selling.index') }}"
                   class="main-nav-link @if (request()->routeIs('selling.*')) is-active @endif"
                   @if (request()->routeIs('selling.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'store'])
                    Selling
                    @if ($sellingActionCount > 0)
                        <span class="nav-count" aria-label="{{ $sellingActionCount }} orders need your attention">{{ $sellingActionCount }}</span>
                    @endif
                </a>
                @endif

                {{-- Phone only: the fifth tab. On desktop the name in the
                     user box is the way to the profile, so this is hidden. --}}
                <a href="{{ route('profile.edit') }}"
                   class="main-nav-link profile-tab @if (request()->routeIs('profile.*')) is-active @endif"
                   @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'user'])
                    Profile
                </a>
            </nav>

        {{-- --- WHO IS SIGNED IN --- --}}
        <div class="user-box">
            {{-- Your name is the way into your profile, the usual convention. --}}
            <a href="{{ route('profile.edit') }}"
               class="user-name @if (request()->routeIs('profile.*')) is-active @endif"
               @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                @include('partials.ui-icon', ['name' => 'user'])
                {{ auth()->user()->userName }}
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
