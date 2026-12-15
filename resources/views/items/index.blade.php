@extends('layouts.app')

@section('title', 'Available now')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/items.css') }}?v={{ filemtime(public_path('css/items.css')) }}">
@endsection

@section('content')

<div class="marketplace-shell">

    {{-- ================= CATEGORY RAIL ================= --}}
    {{--
        On desktop this stays beside the feed, matching the prototype. On a
        smaller screen CSS turns it back into a horizontal, scrollable row.
        These are links because every filtered result has its own URL and can
        be bookmarked or refreshed safely.
    --}}
    <aside class="category-rail">
        <h2 class="category-rail-heading">Categories</h2>
        <nav class="category-list" aria-label="Filter items by category">
            <a href="{{ route('browse', ['q' => $term ?: null]) }}"
               class="category-rail-link @unless ($activeCategory) is-active @endunless"
               @unless ($activeCategory) aria-current="page" @endunless>
                <span class="category-rail-icon">@include('partials.ui-icon', ['name' => 'grid'])</span>
                All items
            </a>

            @foreach ($categories as $category)
                <a href="{{ route('browse', ['category' => $category->categorySlug, 'q' => $term ?: null]) }}"
                   class="category-rail-link @if ($activeCategory?->categoryID === $category->categoryID) is-active @endif"
                   @if ($activeCategory?->categoryID === $category->categoryID) aria-current="page" @endif>
                    <span class="category-rail-icon">@include('partials.category-icon', ['icon' => $category->categoryIcon])</span>
                    {{ $category->categoryName }}
                </a>
            @endforeach
        </nav>

        <div class="urgent-request-preview">
            <span class="urgent-request-preview-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
            <h3>Need it urgently?</h3>
            <p>Alert matching available sellers for 5 minutes.</p>
            <a href="{{ route('urgent-requests.create') }}" class="urgent-request-preview-link">
                Send request @include('partials.ui-icon', ['name' => 'arrow'])
            </a>
        </div>
    </aside>

    {{-- ================= SERVICE FEED ================= --}}
    <section class="marketplace-feed" aria-labelledby="feed-title">
        {{-- Phone only (items.css): a greeting by first name, like the
             mock-up. On desktop the name is already in the top bar. --}}
        <p class="feed-greeting">Hi, {{ \Illuminate\Support\Str::before(trim(auth()->user()->userName), ' ') }}</p>

        {{-- A search only reads, so GET keeps the result bookmarkable. The
             magnifier is the submit button, so the bar is one quiet pill. --}}
        <form method="GET" action="{{ route('browse') }}" class="feed-search">
            @if ($activeCategory)
                <input type="hidden" name="category" value="{{ $activeCategory->categorySlug }}">
            @endif

            <button type="submit" class="feed-search-go" aria-label="Search">
                @include('partials.ui-icon', ['name' => 'search'])
            </button>
            <input type="search" name="q" value="{{ $term }}"
                   placeholder="Search food, printing, rides, sellers"
                   aria-label="Search items and sellers">

            @if ($term !== '')
                <a href="{{ route('browse', ['category' => $activeCategory?->categorySlug]) }}"
                   class="feed-search-clear" aria-label="Clear search">@include('partials.ui-icon', ['name' => 'x'])</a>
            @endif
        </form>

        <header class="feed-heading">
            <div>
                <h1 id="feed-title">Available now</h1>
                <p>
                    {{ $items->total() }} item{{ $items->total() === 1 ? '' : 's' }}
                    @if ($activeCategory)
                        in {{ $activeCategory->categoryName }}
                    @endif
                </p>
            </div>
        </header>

        @if ($term !== '')
            <p class="search-summary">
                Showing results for <strong>&ldquo;{{ $term }}&rdquo;</strong>
            </p>
        @endif

        @if ($items->isEmpty())
            <div class="empty-state">
                @include('partials.empty-scene', ['scene' => 'tag'])
                <h2>Nothing matches that yet</h2>
                <p>
                    @if ($term !== '')
                        No item or seller matches &ldquo;{{ $term }}&rdquo;
                        @if ($activeCategory)
                            in {{ $activeCategory->categoryName }}
                        @endif
                    @else
                        There are no available items
                        @if ($activeCategory)
                            in {{ $activeCategory->categoryName }}
                        @endif
                        right now.
                    @endif
                </p>
                <a href="{{ route('browse') }}" class="btn btn-secondary">Show everything</a>
            </div>
        @else
            <div class="item-grid">
                @foreach ($items as $item)
                    @include('partials.item-card', ['item' => $item])
                @endforeach
            </div>

            @include('partials.pagination', ['paginator' => $items])
        @endif
    </section>

</div>

@endsection
