{{--
    One listing in the browse grid.

    Expects: $listing - already eager loaded with category, seller, seller.user
    and the review aggregates. Touching a relation this partial has not been
    given would run a query per card.
--}}
<article class="listing-card">

    {{-- --- THUMBNAIL --- --}}
    {{-- The same view-transition-name as the listing page's picture, so the
         browser grows this one into that one (main.css, PAGE TRANSITIONS). --}}
    <div class="listing-thumb cat-{{ $listing->category->icon }}" style="view-transition-name: listing-{{ $listing->id }}">
        @if ($listing->image_path)
            <img src="{{ asset('storage/'.$listing->image_path) }}" alt="{{ $listing->title }}">
        @else
            {{-- No photo uploaded, so fall back to the category symbol. --}}
            @include('partials.category-icon', ['icon' => $listing->category->icon])
        @endif

        <span class="listing-category">{{ $listing->category->name }}</span>
    </div>

    <div class="listing-body">

        {{--
            Only the title is a link, but listings.css stretches its clickable
            area over the whole card. That keeps one link per card for a screen
            reader, while still letting a mouse click anywhere.
        --}}
        <h2 class="listing-title">
            <a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a>
        </h2>

        <p class="listing-description">{{ $listing->description }}</p>

        {{-- --- WHO IS SELLING, AND HOW THEY RATE --- --}}
        <div class="listing-review-row">
            @if ($listing->seller->reviews_count > 0)
                {{--
                    reviews_avg_rating comes from withAvg() in the controller.
                    MySQL returns an average as a string, so it is cast before
                    formatting - 4.3333 becomes 4.3.
                --}}
                <span class="listing-rating">
                    &#9733; {{ number_format((float) $listing->seller->reviews_avg_rating, 1) }}
                    <span class="rating-count">({{ $listing->seller->reviews_count }})</span>
                </span>
            @else
                <span class="listing-rating rating-none">No reviews yet</span>
            @endif
        </div>

        {{-- --- PRICE AND SELLER --- --}}
        @php
            // Turn "Aina Sofea" into "AS" for the small seller avatar.
            $sellerInitials = collect(preg_split('/\s+/', trim($listing->seller->user->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp
        <div class="listing-footer">
            <div class="listing-price">
                <strong>@if ($listing->hasOptions())From @endif RM{{ $listing->price }}</strong>
                @if ($listing->price_unit)
                    <span class="price-unit">{{ $listing->price_unit }}</span>
                @endif
            </div>

            <div class="listing-seller">
                <span class="seller-avatar" aria-hidden="true">{{ $sellerInitials }}</span>
                <span>{{ $listing->seller->user->name }}</span>
            </div>
        </div>

    </div>

</article>
