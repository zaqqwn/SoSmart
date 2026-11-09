{{--
    Buyer requests and seller opportunities belong to the same emergency area.
    Used through @section('subnav'), like partials/selling-nav; the amber
    underline keeps Emergency Broadcast's own colour.
--}}
<nav class="subnav subnav-broadcast" aria-label="Emergency broadcasts">
    <a href="{{ route('broadcasts.index') }}"
       class="subnav-link @if (request()->routeIs('broadcasts.index')) is-active @endif"
       @if (request()->routeIs('broadcasts.index')) aria-current="page" @endif>
        @include('partials.ui-icon', ['name' => 'broadcast']) My requests
    </a>

    @if (auth()->user()->student?->seller)
        <a href="{{ route('broadcasts.available') }}"
           class="subnav-link @if (request()->routeIs('broadcasts.available')) is-active @endif"
           @if (request()->routeIs('broadcasts.available')) aria-current="page" @endif>
            @include('partials.ui-icon', ['name' => 'send']) Available work
            @if ($broadcastOpportunityCount > 0)
                <span class="tab-count tab-count-alert">{{ $broadcastOpportunityCount }}</span>
            @endif
        </a>
    @endif
</nav>
