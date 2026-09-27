{{-- Buyer requests and seller opportunities belong to the same emergency area. --}}
<nav class="category-tabs broadcast-workspace-tabs" aria-label="Emergency broadcasts">
    <a href="{{ route('broadcasts.index') }}"
       class="category-tab @if (request()->routeIs('broadcasts.index', 'broadcasts.create', 'broadcasts.show')) is-active @endif">
        @include('partials.ui-icon', ['name' => 'broadcast']) My requests
    </a>

    @if (auth()->user()->student?->seller)
        <a href="{{ route('broadcasts.available') }}"
           class="category-tab @if (request()->routeIs('broadcasts.available', 'broadcasts.respond', 'broadcasts.respond.store')) is-active @endif">
            @include('partials.ui-icon', ['name' => 'send']) Available work
            @if ($broadcastOpportunityCount > 0)
                <span class="tab-count tab-count-alert">{{ $broadcastOpportunityCount }}</span>
            @endif
        </a>
    @endif
</nav>
