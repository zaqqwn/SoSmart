@extends('layouts.app')

@section('title', 'Selling')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <div class="selling-header">
        <div>
            <h1>Selling</h1>
            <p class="page-intro">
                {{ $listings->count() }} listing{{ $listings->count() === 1 ? '' : 's' }},
                {{ $listings->where('availability_status', 'available')->where('moderation_status', 'visible')->count() }} live on the marketplace.
            </p>
        </div>

        {{-- Shown even before they are a seller: this is how you become one.
             The controller sends them to the profile if they have no QR. --}}
        <a href="{{ route('selling.create') }}" class="btn btn-primary">New listing</a>
    </div>

    @include('partials.selling-nav', ['actionCount' => $actionCount])

    @if ($actionCount > 0)
        <a class="attention-banner" href="{{ route('selling.orders.index', ['filter' => 'action']) }}">
            <span class="attention-symbol">@include('partials.ui-icon', ['name' => 'orders'])</span>
            <span><strong>{{ $actionCount }} {{ $actionCount === 1 ? 'order needs' : 'orders need' }} your attention</strong>
                <span class="attention-detail">Accept new requests, check receipts, or finish a delivery.</span></span>
            @include('partials.ui-icon', ['name' => 'arrow'])
        </a>
    @endif

    @if ($seller === null)

        {{-- Never sold anything. Explain what happens rather than showing an
             empty table with no context. --}}
        <div class="empty-state">
            <h2>You have not listed anything yet</h2>
            <p>
                Publish a service or an item and it appears on the marketplace straight away.
                You will need your DuitNow QR on file first, so buyers can pay you.
            </p>
            <a href="{{ route('selling.create') }}" class="btn btn-primary">Create your first listing</a>
        </div>

    @elseif ($listings->isEmpty())

        <div class="empty-state">
            <h2>No listings</h2>
            <p>You have deleted everything you were selling.</p>
            <a href="{{ route('selling.create') }}" class="btn btn-primary">New listing</a>
        </div>

    @else

        <div class="selling-list">
            @foreach ($listings as $listing)
                <article class="selling-row @if ($listing->isRemovedByAdmin()) is-removed @elseif (! $listing->isAvailable()) is-paused @endif">

                    {{-- --- THUMBNAIL --- --}}
                    <div class="selling-thumb">
                        @if ($listing->image_path)
                            <img src="{{ asset('storage/'.$listing->image_path) }}" alt="">
                        @else
                            @include('partials.category-icon', ['icon' => $listing->category->icon])
                        @endif
                    </div>

                    {{-- --- WHAT IT IS --- --}}
                    <div class="selling-main">
                        <span class="eyebrow-label">{{ $listing->category->name }}</span>
                        <h2 class="selling-title">
                            @if ($listing->isRemovedByAdmin())
                                {{ $listing->title }}
                            @else
                                <a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a>
                            @endif
                        </h2>
                        <p class="selling-meta">
                            @if ($listing->hasOptions())From @endif RM{{ $listing->price }}{{ $listing->price_unit ? ' '.$listing->price_unit : '' }}
                            @if ($listing->hasOptions())
                                &middot; {{ $listing->options_count }} choices
                            @endif
                            &middot;
                            {{ $listing->orders_count }} order{{ $listing->orders_count === 1 ? '' : 's' }}
                        </p>
                    </div>

                    {{-- --- STATE --- --}}
                    <div class="selling-state">
                        @if ($listing->isRemovedByAdmin())
                            <span class="status-badge status-removed">Removed by admin</span>
                        @elseif ($listing->isAvailable())
                            <span class="status-badge status-live">Live</span>
                        @else
                            <span class="status-badge status-paused">Paused</span>
                        @endif
                    </div>

                    {{-- --- ACTIONS --- --}}
                    <div class="selling-actions">
                        @if ($listing->isRemovedByAdmin())
                            <span class="field-hint">Contact the administrator if this was a mistake.</span>
                        @else
                        <a href="{{ route('selling.edit', $listing) }}" class="btn btn-secondary btn-small">Edit</a>

                        <form method="POST" action="{{ route('selling.toggle', $listing) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-small">
                                {{ $listing->isAvailable() ? 'Pause' : 'Resume' }}
                            </button>
                        </form>

                        {{--
                            A listing with orders cannot be deleted: orders.listing_id
                            is RESTRICT, because an order has to keep pointing at what
                            was bought. Pausing is what the seller actually wants.
                        --}}
                        @if ($listing->orders_count === 0)
                            <form method="POST" action="{{ route('selling.destroy', $listing) }}"
                                  onsubmit="return confirm('Delete this listing? This cannot be undone.');">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                            </form>
                        @else
                            <span class="field-hint" title="Orders reference this listing">Has orders</span>
                        @endif
                        @endif
                    </div>

                </article>
            @endforeach
        </div>

    @endif

</div>

@endsection
