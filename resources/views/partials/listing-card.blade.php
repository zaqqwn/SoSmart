{{--
    One listing in the browse grid.

    Expects: $listing - already eager loaded with category, seller, seller.user
    and the review aggregates. Touching a relation this partial has not been
    given would run a query per card.
--}}
<article class="listing-card">

    {{-- --- THUMBNAIL --- --}}
    <div class="listing-thumb">
        @if ($listing->image_path)
            <img src="{{ asset('storage/'.$listing->image_path) }}" alt="{{ $listing->title }}">
        @else
            {{-- No photo uploaded, so fall back to the category symbol. --}}
            @include('partials.category-icon', ['icon' => $listing->category->icon])
        @endif
    </div>

    <div class="listing-body">

        <span class="eyebrow-label">{{ $listing->category->name }}</span>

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
        <div class="listing-meta">
            <span class="listing-seller">{{ $listing->seller->user->name }}</span>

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

        {{-- --- PRICE --- --}}
        {{-- price_unit is a label, never a number. It is only ever printed. --}}
        <div class="listing-price">
            <strong>RM{{ $listing->price }}</strong>
            @if ($listing->price_unit)
                <span class="price-unit">{{ $listing->price_unit }}</span>
            @endif
        </div>

    </div>

</article>
