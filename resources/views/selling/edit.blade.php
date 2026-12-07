@extends('layouts.app')

@section('title', 'Edit listing')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('scripts')
    <script src="{{ asset('js/listing-options.js') }}?v={{ filemtime(public_path('js/listing-options.js')) }}"></script>
    <script src="{{ asset('js/listing-photo.js') }}?v={{ filemtime(public_path('js/listing-photo.js')) }}"></script>
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection

@section('content')

<div class="wrapper-medium">

    <p class="back-link"><a href="{{ route('selling.index') }}">&larr; Back to my listings</a></p>

    <div class="browse-header">
        <h1>Edit listing</h1>
        <p class="page-intro">
            Changes show on the marketplace immediately. Orders already placed keep the
            price they were agreed at.
        </p>
    </div>

    {{-- --- AVAILABILITY ---
         A separate form, because HTML forms cannot be nested inside the edit form.
         Pausing keeps the listing; deleting (at the foot of this page) withdraws it for good. --}}
    <section class="panel listing-availability" aria-labelledby="availability-heading">
        <div class="listing-availability-text">
            <h2 id="availability-heading">Availability</h2>
            @if ($listing->isAvailable())
                <p><span class="status-badge status-live">Live</span> Buyers can see and order this listing.</p>
            @else
                <p><span class="status-badge status-paused">Paused</span> Hidden from buyers until you resume it.</p>
            @endif
        </div>

        <form method="POST" action="{{ route('selling.toggle', $listing) }}">
            @csrf
            <button type="submit" class="btn btn-secondary">
                {{ $listing->isAvailable() ? 'Pause listing' : 'Resume listing' }}
            </button>
        </form>
    </section>

    <section class="panel">
        <form method="POST" action="{{ route('selling.update', $listing) }}" enctype="multipart/form-data">
            @csrf

            @include('partials.listing-form', ['listing' => $listing])

            <div class="form-actions">
                <a href="{{ route('selling.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </section>

    {{-- --- DELETE ---
         Last on the page and opened through a confirmation dialog: deleting is
         rare and final, so it never sits beside Edit on the My listings rows. --}}
    <section class="panel listing-delete" aria-labelledby="delete-heading">
        <div class="listing-availability-text">
            <h2 id="delete-heading">Delete this listing</h2>
            <p>It leaves the marketplace for good. To stop selling for a while, pause it instead.</p>
        </div>
        <button type="button" class="btn btn-danger" data-dialog="deleteListing{{ $listing->id }}">Delete listing</button>
    </section>

    <dialog id="deleteListing{{ $listing->id }}" class="modal confirm-modal confirm-modal-danger"
            aria-labelledby="delete-listing-title-{{ $listing->id }}">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span>
            <div>
                <h2 id="delete-listing-title-{{ $listing->id }}">Delete {{ $listing->title }}?</h2>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>

        <div class="modal-body confirm-modal-body">
            <p>The listing disappears from the marketplace and from My listings. You cannot restore it.</p>
            <div class="confirm-modal-note">
                @include('partials.ui-icon', ['name' => 'warning'])
                <span>Orders already placed keep their record of what was bought. To stop selling for a while instead, use <strong>Pause listing</strong> at the top of this page.</span>
            </div>

            <form method="POST" action="{{ route('selling.destroy', $listing) }}" class="modal-actions">
                @csrf
                <button type="button" class="btn btn-secondary" data-close>Go back</button>
                <button type="submit" class="btn btn-danger">Delete listing</button>
            </form>
        </div>
    </dialog>

</div>

@endsection
