@extends('layouts.app')

@section('title', $item->itemTitle)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/items.css') }}?v={{ filemtime(public_path('css/items.css')) }}">
@endsection

@section('content')

@php
    // The same simple initials used on the browse cards, now at a larger size.
    $sellerInitials = collect(preg_split('/\s+/', trim($item->seller->user->userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // The same rule Order::fromItem() applies on the locked row.
    $orderRefusal = $item->orderRefusalFor(auth()->id());
    $canOrder = $orderRefusal === null;
    $selectedOption = $item->hasOptions()
        ? ($item->options->firstWhere('itemOptionID', (int) old('itemOptionID')) ?? $item->options->first())
        : null;
    $initialUnitPrice = $selectedOption?->optionPrice ?? $item->itemPrice;
@endphp

<div class="wrapper item-detail-shell">

    {{-- ================= BREADCRUMB ================= --}}
    <nav class="item-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('browse') }}">Home</a>
        <span aria-hidden="true">|</span>
        <a href="{{ route('browse', ['category' => $item->category->categorySlug]) }}">
            {{ $item->category->categoryName }}
        </a>
        <span aria-hidden="true">|</span>
        <span aria-current="page">{{ $item->itemTitle }}</span>
    </nav>

    <div class="item-detail-layout">

        {{-- ================= ITEM INFORMATION ================= --}}
        <div class="item-detail-content">

            <div class="item-detail-media cat-{{ $item->category->categoryIcon }} @unless ($item->itemImage) is-placeholder @endunless"
                 style="view-transition-name: item-{{ $item->itemID }}">
                @if ($item->itemImage)
                    <img src="{{ asset('storage/'.$item->itemImage) }}" alt="{{ $item->itemTitle }}">
                @else
                    @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
                @endif
                <span class="item-detail-category">{{ $item->category->categoryName }}</span>
            </div>

            <header class="item-detail-heading">
                <h1>{{ $item->itemTitle }}</h1>

                <div class="item-detail-facts" aria-label="Item status and rating">
                    @if ($item->isOrderable())
                        <span class="item-state item-state-available">
                            <span aria-hidden="true"></span> Available
                        </span>
                    @elseif (! $item->isAvailable())
                        <span class="item-state item-state-paused">Paused by seller</span>
                    @else
                        <span class="item-state item-state-paused">Seller unavailable</span>
                    @endif

                    {{-- This item's own rating, since it sits under the item's
                         title. The seller's overall rating is in the seller
                         box beside the price. --}}
                    @if ($itemReviewCount > 0)
                        <span class="item-detail-rating">
                            <span aria-hidden="true">&#9733;</span>
                            {{ number_format((float) $itemRating, 1) }}
                            &middot; {{ $itemReviewCount }}
                            {{ Str::plural('review', $itemReviewCount) }}
                        </span>
                    @else
                        <span class="item-detail-rating item-detail-rating-empty">No reviews yet</span>
                    @endif
                </div>
            </header>

            <section class="item-detail-section" aria-labelledby="item-description-title">
                <h2 id="item-description-title">Description</h2>
                {{-- nl2br preserves intentional lines; e() still escapes HTML. --}}
                <div class="item-detail-description">{!! nl2br(e($item->itemDesc)) !!}</div>
            </section>

            {{-- ================= REVIEWS ================= --}}
            {{-- Only this item's reviews (15 Dec 2026). The seller's reviews of
                 their other items are never shown here, so a nasi lemak review
                 cannot appear under an airport run. The seller's overall rating
                 stays in the seller box beside the price. --}}
            <section class="item-detail-section item-review-section" aria-labelledby="item-reviews-title">
                <div class="item-section-heading">
                    <div>
                        <h2 id="item-reviews-title">Reviews of this item ({{ $itemReviewCount }})</h2>
                    </div>
                    @if ($itemReviewCount > 0)
                        <span>
                            &#9733; {{ number_format((float) $itemRating, 1) }} average
                            @if ($itemReviewCount > $itemReviews->count())
                                &middot; latest {{ $itemReviews->count() }}
                            @endif
                        </span>
                    @endif
                </div>

                @if ($itemReviews->isEmpty())
                    <div class="item-reviews-empty">
                        <span>@include('partials.ui-icon', ['name' => 'star'])</span>
                        <div>
                            <strong>No reviews for this item yet</strong>
                        </div>
                    </div>
                @else
                    {{-- A card per written review. Star-only ratings are summed up
                         in one line, so three identical "no comment" cards never
                         stack up (23 Nov 2026). --}}
                    @php
                        [$written, $starsOnly] = $itemReviews->partition(fn ($review) => filled($review->reviewDesc));
                    @endphp

                    @if ($starsOnly->isNotEmpty())
                        <p class="item-review-summary">
                            <span class="item-review-stars" aria-hidden="true">&#9733;</span>
                            <strong>{{ number_format($starsOnly->avg('reviewRating'), 1) }}</strong>
                            from {{ $starsOnly->count() }} {{ Str::plural('rating', $starsOnly->count()) }}
                            with no written comment
                        </p>
                    @endif

                    @if ($written->isNotEmpty())
                        <div class="item-review-list">
                            @foreach ($written as $review)
                                @php
                                    $reviewerName = $review->order?->buyer?->user?->userName ?? 'Verified buyer';
                                    $reviewerInitials = collect(preg_split('/\s+/', trim($reviewerName)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                @endphp
                                <article class="item-review-card">
                                    <span class="item-review-avatar" aria-hidden="true">{{ $reviewerInitials }}</span>
                                    <div class="item-review-content">
                                        <header>
                                            <div>
                                                <strong>{{ $reviewerName }}</strong>
                                                <span class="item-review-stars"
                                                      aria-label="{{ $review->reviewRating }} out of 5 stars">
                                                    <span aria-hidden="true">{{ $review->stars() }}</span>
                                                </span>
                                            </div>
                                            <time datetime="{{ $review->reviewDate?->toDateString() }}">
                                                {{ $review->reviewDate?->format('j M Y') }}
                                            </time>
                                        </header>
                                        <p>{{ $review->reviewDesc }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>

        </div>

        {{-- ================= PRICE, SELLER AND ORDER ================= --}}
        <aside class="item-order-column" aria-label="Order this item">
            <div class="item-order-panel">
                <div class="item-order-price">@if ($item->hasOptions())From @endif RM{{ $item->itemPrice }}</div>
                <p class="item-order-unit">
                    {{ $item->itemPriceUnit ?: 'per order' }}.
                </p>

                <div class="item-seller-summary">
                    <span class="item-seller-avatar" aria-hidden="true">{{ $sellerInitials }}</span>
                    <div>
                        <strong>{{ $item->seller->user->userName }}</strong>
                        <p>
                            @if ($item->seller->user->isVerified())
                                @include('partials.ui-icon', ['name' => 'check']) Verified student
                            @else
                                Seller account unavailable
                            @endif
                            @if ($item->seller->reviews_count > 0)
                                <span aria-hidden="true">&middot;</span>
                                <span aria-label="Seller rating {{ number_format((float) $item->seller->reviews_avg_reviewrating, 1) }} out of 5">
                                    Seller rating &#9733; {{ number_format((float) $item->seller->reviews_avg_reviewrating, 1) }}
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                {{-- --- ORDER FORM, OR AN ACCURATE REASON IT IS HIDDEN --- --}}
                @if ($orderRefusal === \App\Models\Item::REFUSED_OWN)
                    <div class="item-order-notice">
                        <span>@include('partials.ui-icon', ['name' => 'store'])</span>
                        <div>
                            <strong>This is your own item</strong>
                        </div>
                    </div>
                    <a href="{{ route('selling.edit', $item) }}" class="btn btn-secondary btn-block">
                        Manage this item
                    </a>
                @elseif ($orderRefusal === \App\Models\Item::REFUSED_WITHDRAWN)
                    <div class="item-order-notice item-order-notice-warning">
                        <span>@include('partials.ui-icon', ['name' => 'clock'])</span>
                        <div>
                            <strong>Ordering is paused</strong>
                            <p>The seller has paused this item, so it cannot be ordered right now.</p>
                        </div>
                    </div>
                @elseif ($orderRefusal === \App\Models\Item::REFUSED_SELLER_UNAVAILABLE)
                    <div class="item-order-notice item-order-notice-warning">
                        <span>@include('partials.ui-icon', ['name' => 'warning'])</span>
                        <div>
                            <strong>Seller unavailable</strong>
                            <p>This seller is not currently accepting orders.</p>
                        </div>
                    </div>
                @elseif (auth()->user()?->student && auth()->user()->student->activeBuyer() === null)
                    {{-- Selling only (19 December 2026): buying is switched on in Profile. --}}
                    <div class="item-order-notice">
                        <span>@include('partials.ui-icon', ['name' => 'bag'])</span>
                        <div>
                            <strong>Buying is off</strong>
                            <p>Turn on buying in your profile to order.</p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-secondary btn-block">Go to profile</a>
                @else
                    <form method="POST" action="{{ route('orders.store', $item) }}" class="order-form">
                        @csrf

                        <h2>Order details</h2>

                        @if ($item->hasOptions())
                            <div class="form-group">
                                <label for="itemOptionID">Choose an option</label>
                                <select id="itemOptionID" name="itemOptionID"
                                        class="input-field @error('itemOptionID') input-error @enderror" required>
                                    @foreach ($item->options as $option)
                                        <option value="{{ $option->itemOptionID }}" data-price="{{ $option->optionPrice }}"
                                            @selected((int) old('itemOptionID', $selectedOption?->itemOptionID) === $option->itemOptionID)>
                                            {{ $option->optionName }} (RM{{ $option->optionPrice }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('itemOptionID')<span class="error-msg show">{{ $message }}</span>@enderror
                                <p class="field-hint">The selected price is saved with your order.</p>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="orderQuantity">Quantity</label>
                            <input type="number" id="orderQuantity" name="orderQuantity"
                                   class="input-field @error('orderQuantity') input-error @enderror"
                                   value="{{ old('orderQuantity', 1) }}" min="1" max="999" required
                                   data-unit-price="{{ $initialUnitPrice }}">
                            <span class="error-msg @error('orderQuantity') show @enderror">
                                @error('orderQuantity'){{ $message }}@enderror
                            </span>
                        </div>

                        <div class="form-group">
                            <label for="orderNotes">
                                Notes for seller <span class="label-hint">(optional)</span>
                            </label>
                            <textarea id="orderNotes" name="orderNotes" rows="3"
                                      class="input-field @error('orderNotes') input-error @enderror">{{ old('orderNotes') }}</textarea>
                            <span class="error-msg @error('orderNotes') show @enderror">
                                @error('orderNotes'){{ $message }}@enderror
                            </span>
                        </div>

                        {{-- Display only. Order::fromItem() reads the real
                             price from the database when the form is sent. --}}
                        {{-- "Place order … RM5.00": the total sits on the
                             button itself, like the mock-up. order-total.js
                             updates #orderTotal when the quantity changes. --}}
                        <div class="order-submit">
                            <button type="submit" class="btn btn-primary btn-block">
                                Place order
                                <strong id="orderTotal" class="btn-value">RM{{ $initialUnitPrice }}</strong>
                            </button>
                        </div>

                    </form>
                @endif
            </div>
        </aside>

    </div>

</div>

@endsection

@section('scripts')
    @if ($canOrder)
        <script src="{{ asset('js/order-total.js') }}?v={{ filemtime(public_path('js/order-total.js')) }}"></script>
    @endif
@endsection
