{{--
    Sub-navigation for the two seller screens.

    A second top-level nav item would put "Listings" and "Orders" beside
    "Marketplace" and "My orders", which reads as four unrelated places. They
    are two views of one job, so they sit together under Selling instead.

    Used through @section('subnav'), so layouts/app prints it directly under
    the header. Underlined tabs (.subnav), not pills: the pills further down
    filter a list, these change the page.
--}}
<nav class="subnav" aria-label="Selling">

    <a href="{{ route('selling.index') }}"
       class="subnav-link @if (request()->routeIs('selling.index')) is-active @endif"
       @if (request()->routeIs('selling.index')) aria-current="page" @endif>
        @include('partials.ui-icon', ['name' => 'store']) My listings
    </a>

    <a href="{{ route('selling.orders.index') }}"
       class="subnav-link @if (request()->routeIs('selling.orders.index')) is-active @endif"
       @if (request()->routeIs('selling.orders.index')) aria-current="page" @endif>
        @include('partials.ui-icon', ['name' => 'orders']) Incoming orders
        @if ($sellingActionCount > 0)
            <span class="tab-count tab-count-alert">{{ $sellingActionCount }}</span>
        @endif
    </a>

</nav>
