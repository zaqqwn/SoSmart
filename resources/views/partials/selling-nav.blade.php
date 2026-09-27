{{--
    Sub-navigation for the two seller screens.

    A second top-level nav item would put "Listings" and "Orders" beside
    "Marketplace" and "My orders", which reads as four unrelated places. They
    are two views of one job, so they sit together under Selling instead.

    Expects: $actionCount - orders waiting on the seller, or null.
--}}
<nav class="category-tabs selling-tabs" aria-label="Selling">

    <a href="{{ route('selling.index') }}"
       class="category-tab @if (request()->routeIs('selling.index') || request()->routeIs('selling.create') || request()->routeIs('selling.edit')) is-active @endif">
        @include('partials.ui-icon', ['name' => 'store']) My listings
    </a>

    <a href="{{ route('selling.orders.index') }}"
       class="category-tab @if (request()->routeIs('selling.orders.*', 'selling.payments.*')) is-active @endif">
        @include('partials.ui-icon', ['name' => 'orders']) Incoming orders
        @if ($sellingActionCount > 0)
            <span class="tab-count tab-count-alert">{{ $sellingActionCount }}</span>
        @endif
    </a>

</nav>
