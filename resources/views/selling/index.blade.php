@extends('layouts.app')

@section('title', 'My items')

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
            <h1>My items</h1>
            <p class="page-intro">
                {{ $items->count() }} item{{ $items->count() === 1 ? '' : 's' }},
                {{ $items->where('availabilityStatus', 'available')->where('moderationStatus', 'visible')->count() }} live on the marketplace.
            </p>
        </div>

        {{-- Shown even before they are a seller: this is how you become one.
             The controller sends them to the profile if they have no QR. --}}
        <a href="{{ route('selling.create') }}" class="btn btn-primary">New item</a>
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
            @include('partials.empty-scene', ['scene' => 'stall'])
            <h2>You have not listed anything yet</h2>
            <p>
                Publish a service or an item and it appears on the marketplace straight away.
                You will need your DuitNow QR on file first, so buyers can pay you.
            </p>
            <a href="{{ route('selling.create') }}" class="btn btn-primary">Create your first item</a>
        </div>

    @elseif ($items->isEmpty())

        <div class="empty-state">
            @include('partials.empty-scene', ['scene' => 'stall'])
            <h2>No items</h2>
            <p>You are not selling anything at the moment.</p>
            <a href="{{ route('selling.create') }}" class="btn btn-primary">New item</a>
        </div>

    @else

        <div class="selling-list">
            @foreach ($items as $item)
                <article class="selling-row @if ($item->isRemovedByAdmin()) is-removed @elseif (! $item->isAvailable()) is-paused @endif">

                    {{-- --- THUMBNAIL --- --}}
                    <div class="selling-thumb cat-{{ $item->category->categoryIcon }}">
                        @if ($item->itemImage)
                            <img src="{{ asset('storage/'.$item->itemImage) }}" alt="">
                        @else
                            @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
                        @endif
                    </div>

                    {{-- --- WHAT IT IS --- --}}
                    <div class="selling-main">
                        <span class="eyebrow-label">{{ $item->category->categoryName }}</span>
                        <h2 class="selling-title">
                            @if ($item->isRemovedByAdmin())
                                {{ $item->itemTitle }}
                            @else
                                <a href="{{ route('items.show', $item) }}">{{ $item->itemTitle }}</a>
                            @endif
                        </h2>
                        <p class="selling-meta">
                            @if ($item->hasOptions())From @endif RM{{ $item->itemPrice }}{{ $item->itemPriceUnit ? ' '.$item->itemPriceUnit : '' }}
                            @if ($item->hasOptions())
                                &middot; {{ $item->options_count }} choices
                            @endif
                            &middot;
                            {{ $item->orders_count }} order{{ $item->orders_count === 1 ? '' : 's' }}
                        </p>
                    </div>

                    {{-- --- STATE --- --}}
                    <div class="selling-state">
                        @if ($item->isRemovedByAdmin())
                            <span class="status-badge status-removed">Removed by admin</span>
                        @elseif ($item->isAvailable())
                            <span class="status-badge status-live">Live</span>
                        @else
                            <span class="status-badge status-paused">Paused</span>
                        @endif
                    </div>

                    {{-- --- ACTIONS --- --}}
                    <div class="selling-actions">
                        @if ($item->isRemovedByAdmin())
                            <span class="field-hint">Contact the administrator if this was a mistake.</span>
                        @else
                        {{-- Pause, Resume and Delete live on the edit page, so the
                             rarely used red Delete is not repeated on every row. --}}
                        <a href="{{ route('selling.edit', $item) }}" class="btn btn-secondary btn-small">Edit</a>
                        @endif
                    </div>

                </article>

            @endforeach
        </div>

    @endif

</div>

@endsection

