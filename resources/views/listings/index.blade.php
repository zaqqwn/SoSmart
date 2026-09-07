@extends('layouts.app')

@section('title', 'Browse')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/listings.css') }}">
@endsection

@section('content')

<div class="wrapper">

    {{-- ================= HEADING ================= --}}
    <div class="browse-header">
        <h1>Browse the marketplace</h1>
        {{--
            Each @if starts on its own line. Blade only treats @if as a
            directive when the @ is NOT preceded by a letter or digit - that
            rule is what stops an email address like ali@if.com being compiled.
            Writing "available@if (...)" would leave the @if as plain text and
            then fail on the unmatched @endif.
        --}}
        <p class="page-intro">
            {{ $listings->total() }} listing{{ $listings->total() === 1 ? '' : 's' }} available
            @if ($activeCategory)
                in {{ $activeCategory->name }}
            @endif
            @if ($term !== '')
                matching &ldquo;{{ $term }}&rdquo;
            @endif
        </p>
    </div>

    {{-- ================= SEARCH ================= --}}
    {{--
        GET, not POST. A search only reads, so the terms belong in the url:
        the result is bookmarkable, shareable, and safe to reload. POST would
        make the browser warn about resubmitting on every refresh.
        No @csrf for the same reason - nothing is being changed.
    --}}
    <form method="GET" action="{{ route('browse') }}" class="search-form">

        {{-- Searching inside Printing must stay inside Printing. --}}
        @if ($activeCategory)
            <input type="hidden" name="category" value="{{ $activeCategory->slug }}">
        @endif

        <input type="search" name="q" value="{{ $term }}" class="input-field"
               placeholder="Search a listing, a description, or a seller's name..."
               aria-label="Search listings and sellers">

        <button type="submit" class="btn btn-primary">Search</button>

        @if ($term !== '')
            <a href="{{ route('browse', ['category' => $activeCategory?->slug]) }}"
               class="btn btn-secondary">Clear</a>
        @endif
    </form>

    {{-- ================= CATEGORY TABS ================= --}}
    {{--
        Links, not buttons: each one is a real url a student can bookmark.
        The current search term is carried across so switching category does
        not silently throw the search away.
    --}}
    <nav class="category-tabs" aria-label="Filter by category">

        <a href="{{ route('browse', ['q' => $term ?: null]) }}"
           class="category-tab @unless ($activeCategory) is-active @endunless">
            All
        </a>

        @foreach ($categories as $category)
            <a href="{{ route('browse', ['category' => $category->slug, 'q' => $term ?: null]) }}"
               class="category-tab @if ($activeCategory?->id === $category->id) is-active @endif">
                <span class="tab-icon">@include('partials.category-icon', ['icon' => $category->icon])</span>
                {{ $category->name }}
            </a>
        @endforeach

    </nav>

    {{-- ================= RESULTS ================= --}}
    @if ($listings->isEmpty())

        <div class="empty-state">
            <h2>Nothing matches that yet</h2>
            <p>
                @if ($term !== '')
                    No listing or seller matches &ldquo;{{ $term }}&rdquo;
                    @if ($activeCategory)
                        in {{ $activeCategory->name }}
                    @endif
                @else
                    There are no available listings in {{ $activeCategory?->name }} right now.
                @endif
            </p>
            <a href="{{ route('browse') }}" class="btn btn-secondary">Show everything</a>
        </div>

    @else

        <div class="listing-grid">
            {{--
                The listing is passed explicitly. @include would inherit it
                from this loop anyway, but a partial that states what it needs
                keeps working when it is included from somewhere else.
            --}}
            @foreach ($listings as $listing)
                @include('partials.listing-card', ['listing' => $listing])
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $listings])

    @endif

</div>

@endsection
