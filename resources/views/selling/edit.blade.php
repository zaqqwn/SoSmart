@extends('layouts.app')

@section('title', 'Edit item')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('scripts')
    <script src="{{ asset('js/item-options.js') }}?v={{ filemtime(public_path('js/item-options.js')) }}"></script>
    <script src="{{ asset('js/item-photo.js') }}?v={{ filemtime(public_path('js/item-photo.js')) }}"></script>
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection

@section('content')

<div class="wrapper-medium">

    <p class="back-link"><a href="{{ route('selling.index') }}">&larr; Back to my items</a></p>

    <div class="browse-header">
        <h1>Edit item</h1>
        <p class="page-intro">
            Changes show on the marketplace immediately. Orders already placed keep the
            price they were agreed at.
        </p>
    </div>

    {{-- --- AVAILABILITY ---
         A separate form, because HTML forms cannot be nested inside the edit form.
         Pausing keeps the item; deleting (at the foot of this page) withdraws it for good. --}}
    <section class="panel item-availability" aria-labelledby="availability-heading">
        <div class="item-availability-text">
            <h2 id="availability-heading">Availability</h2>
            @if ($item->isAvailable())
                <p><span class="status-badge status-live">Live</span> Buyers can see and order this item.</p>
            @else
                <p><span class="status-badge status-paused">Paused</span> Hidden from buyers until you resume it.</p>
            @endif
        </div>

        <form method="POST" action="{{ route('selling.toggle', $item) }}">
            @csrf
            <button type="submit" class="btn btn-secondary">
                {{ $item->isAvailable() ? 'Pause item' : 'Resume item' }}
            </button>
        </form>
    </section>

    <section class="panel">
        <form method="POST" action="{{ route('selling.update', $item) }}" enctype="multipart/form-data">
            @csrf

            @include('partials.item-form', ['item' => $item])

            <div class="form-actions">
                <a href="{{ route('selling.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </section>

    {{-- --- DELETE ---
         Last on the page and opened through a confirmation dialog: deleting is
         rare and final, so it never sits beside Edit on the My items rows. --}}
    <section class="panel item-delete" aria-labelledby="delete-heading">
        <div class="item-availability-text">
            <h2 id="delete-heading">Delete this item</h2>
            <p>It leaves the marketplace for good. To stop selling for a while, pause it instead.</p>
        </div>
        <button type="button" class="btn btn-danger" data-dialog="deleteItem{{ $item->itemID }}">Delete item</button>
    </section>

    <dialog id="deleteItem{{ $item->itemID }}" class="modal confirm-modal confirm-modal-danger"
            aria-labelledby="delete-item-title-{{ $item->itemID }}">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span>
            <div>
                <h2 id="delete-item-title-{{ $item->itemID }}">Delete {{ $item->itemTitle }}?</h2>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>

        <div class="modal-body confirm-modal-body">
            <p>The item disappears from the marketplace and from My items. You cannot restore it.</p>
            <div class="confirm-modal-note">
                @include('partials.ui-icon', ['name' => 'warning'])
                <span>Orders already placed keep their record of what was bought. To stop selling for a while instead, use <strong>Pause item</strong> at the top of this page.</span>
            </div>

            <form method="POST" action="{{ route('selling.destroy', $item) }}" class="modal-actions">
                @csrf
                <button type="button" class="btn btn-secondary" data-close>Go back</button>
                <button type="submit" class="btn btn-danger">Delete item</button>
            </form>
        </div>
    </dialog>

</div>

@endsection
