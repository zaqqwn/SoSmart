@extends('layouts.app')

@section('title', 'New item')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/selling.css') }}?v={{ filemtime(public_path('css/selling.css')) }}">
@endsection

@section('scripts')
    <script src="{{ asset('js/item-options.js') }}?v={{ filemtime(public_path('js/item-options.js')) }}"></script>
    <script src="{{ asset('js/item-photo.js') }}?v={{ filemtime(public_path('js/item-photo.js')) }}"></script>
@endsection

@section('content')

<div class="wrapper-medium">

    <p class="back-link"><a href="{{ route('selling.index') }}">&larr; Back to my items</a></p>

    <div class="browse-header">
        <h1>New item</h1>
        <p class="page-intro">This goes straight onto the marketplace once you publish it.</p>
    </div>

    <section class="panel">
        {{-- enctype is required for the photo to be sent at all. --}}
        <form method="POST" action="{{ route('selling.store') }}" enctype="multipart/form-data">
            @csrf

            @include('partials.item-form', ['item' => null])

            <div class="form-actions">
                <a href="{{ route('selling.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Publish item</button>
            </div>
        </form>
    </section>

</div>

@endsection
