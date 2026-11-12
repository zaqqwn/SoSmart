{{--
    Buyer requests and seller opportunities belong to the same urgent-request area.
    Used through @section('subnav'), like partials/selling-nav; the amber
    underline keeps Urgent Request's own colour.
--}}
<nav class="subnav subnav-urgent-request" aria-label="Urgent requests">
    <a href="{{ route('urgent-requests.index') }}"
       class="subnav-link @if (request()->routeIs('urgent-requests.index')) is-active @endif"
       @if (request()->routeIs('urgent-requests.index')) aria-current="page" @endif>
        @include('partials.ui-icon', ['name' => 'urgentRequest']) My requests
    </a>

    @if (auth()->user()->student?->seller)
        <a href="{{ route('urgent-requests.available') }}"
           class="subnav-link @if (request()->routeIs('urgent-requests.available')) is-active @endif"
           @if (request()->routeIs('urgent-requests.available')) aria-current="page" @endif>
            @include('partials.ui-icon', ['name' => 'send']) Available work
            @if ($urgentRequestOpportunityCount > 0)
                <span class="tab-count tab-count-alert">{{ $urgentRequestOpportunityCount }}</span>
            @endif
        </a>
    @endif
</nav>
