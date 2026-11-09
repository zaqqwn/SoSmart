@extends('layouts.app')

@section('title', 'Edit listing')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('scripts')
    <script src="{{ asset('js/listing-options.js') }}?v={{ filemtime(public_path('js/listing-options.js')) }}"></script>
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
         Pausing keeps the listing; deleting (on the Selling page) withdraws it for good. --}}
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

</div>

@endsection
