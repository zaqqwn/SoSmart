{{--
    One item in the browse grid.

    Expects: $item - already eager loaded with category, seller, seller.user
    and the review aggregates. Touching a relation this partial has not been
    given would run a query per card.
--}}
<article class="item-card">

    {{-- --- THUMBNAIL --- --}}
    {{-- The same view-transition-name as the item page's picture, so the
         browser grows this one into that one (main.css, PAGE TRANSITIONS). --}}
    <div class="item-thumb cat-{{ $item->category->categoryIcon }}" style="view-transition-name: item-{{ $item->itemID }}">
        @if ($item->itemImage)
            <img src="{{ asset('storage/'.$item->itemImage) }}" alt="{{ $item->itemTitle }}">
        @else
            {{-- No photo uploaded, so fall back to the category symbol. --}}
            @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
        @endif

        <span class="item-category">{{ $item->category->categoryName }}</span>
    </div>

    <div class="item-body">

        {{--
            Only the title is a link, but items.css stretches its clickable
            area over the whole card. That keeps one link per card for a screen
            reader, while still letting a mouse click anywhere.
        --}}
        <h2 class="item-title">
            <a href="{{ route('items.show', $item) }}">{{ $item->itemTitle }}</a>
        </h2>

        <p class="item-description">{{ $item->itemDesc }}</p>

        {{-- --- WHO IS SELLING, AND HOW THEY RATE --- --}}
        <div class="item-review-row">
            @if ($item->seller->reviews_count > 0)
                {{--
                    reviews_avg_reviewrating comes from withAvg() in the controller.
                    MySQL returns an average as a string, so it is cast before
                    formatting - 4.3333 becomes 4.3.
                --}}
                <span class="item-rating">
                    &#9733; {{ number_format((float) $item->seller->reviews_avg_reviewrating, 1) }}
                    <span class="rating-count">({{ $item->seller->reviews_count }})</span>
                </span>
            @else
                <span class="item-rating rating-none">No reviews yet</span>
            @endif
        </div>

        {{-- --- PRICE AND SELLER --- --}}
        @php
            // Turn "Aina Sofea" into "AS" for the small seller avatar.
            $sellerInitials = collect(preg_split('/\s+/', trim($item->seller->user->userName)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp
        <div class="item-footer">
            <div class="item-price">
                <strong>@if ($item->hasOptions())From @endif RM{{ $item->itemPrice }}</strong>
                @if ($item->itemPriceUnit)
                    <span class="price-unit">{{ $item->itemPriceUnit }}</span>
                @endif
            </div>

            <div class="item-seller">
                <span class="seller-avatar" aria-hidden="true">{{ $sellerInitials }}</span>
                <span>{{ $item->seller->user->userName }}</span>
            </div>
        </div>

    </div>

</article>
