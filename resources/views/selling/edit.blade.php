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
