@extends('layouts.app')

@section('title', 'My listings')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('subnav')
    @include('partials.selling-nav')
@endsection

@section('content')

<div class="wrapper">

    <div class="selling-header">
        <div>
            <h1>My listings</h1>
            <p class="page-intro">
                {{ $listings->count() }} listing{{ $listings->count() === 1 ? '' : 's' }},
                {{ $listings->where('availability_status', 'available')->where('moderation_status', 'visible')->count() }} live on the marketplace.
            </p>
        </div>

        {{-- Shown even before they are a seller: this is how you become one.
             The controller sends them to the profile if they have no QR. --}}
        <a href="{{ route('selling.create') }}" class="btn btn-primary">New listing</a>
    </div>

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
            <p>You are not selling anything at the moment.</p>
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
                        {{-- Pause and Resume live on the edit page. --}}
                        <a href="{{ route('selling.edit', $listing) }}" class="btn btn-secondary btn-small">Edit</a>
                        <button type="button" class="btn btn-danger btn-small" data-dialog="deleteListing{{ $listing->id }}">Delete</button>
                        @endif
                    </div>

                </article>

                {{-- --- DELETE CONFIRMATION --- --}}
                @unless ($listing->isRemovedByAdmin())
                    <dialog id="deleteListing{{ $listing->id }}" class="modal confirm-modal confirm-modal-danger"
                            aria-labelledby="delete-listing-title-{{ $listing->id }}">
                        <div class="modal-head confirm-modal-head">
                            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span>
                            <div>
                                <span class="eyebrow-label">Delete listing</span>
                                <h2 id="delete-listing-title-{{ $listing->id }}">Delete {{ $listing->title }}?</h2>
                            </div>
                            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
                        </div>

                        <div class="modal-body confirm-modal-body">
                            <p>The listing disappears from the marketplace and from this page. You cannot restore it.</p>
                            <div class="confirm-modal-note">
                                @include('partials.ui-icon', ['name' => 'warning'])
                                <span>Orders already placed keep their record of what was bought. To stop selling for a while instead, use <strong>Pause</strong> on the edit page.</span>
                            </div>

                            <form method="POST" action="{{ route('selling.destroy', $listing) }}" class="modal-actions">
                                @csrf
                                <button type="button" class="btn btn-secondary" data-close>Go back</button>
                                <button type="submit" class="btn btn-danger">Delete listing</button>
                            </form>
                        </div>
                    </dialog>
                @endunless
            @endforeach
        </div>

    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
