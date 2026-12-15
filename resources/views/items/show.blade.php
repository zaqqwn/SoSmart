@extends('layouts.app')

@section('title', $listing->title)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/listings.css') }}?v={{ filemtime(public_path('css/listings.css')) }}">
@endsection

@section('content')

@php
    // The same simple initials used on the browse cards, now at a larger size.
    $sellerInitials = collect(preg_split('/\s+/', trim($listing->seller->user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // The same rule Order::fromListing() applies on the locked row.
    $orderRefusal = $listing->orderRefusalFor(auth()->id());
    $canOrder = $orderRefusal === null;
    $selectedOption = $listing->hasOptions()
        ? ($listing->options->firstWhere('id', (int) old('listing_option_id')) ?? $listing->options->first())
        : null;
    $initialUnitPrice = $selectedOption?->price ?? $listing->price;
@endphp

<div class="wrapper listing-detail-shell">

    {{-- ================= BREADCRUMB ================= --}}
    <nav class="listing-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('browse') }}">Home</a>
        <span aria-hidden="true">|</span>
        <a href="{{ route('browse', ['category' => $listing->category->slug]) }}">
            {{ $listing->category->name }}
        </a>
        <span aria-hidden="true">|</span>
        <span aria-current="page">{{ $listing->title }}</span>
    </nav>

    <div class="listing-detail-layout">

        {{-- ================= LISTING INFORMATION ================= --}}
        <div class="listing-detail-content">

            <div class="listing-detail-media cat-{{ $listing->category->icon }} @unless ($listing->image_path) is-placeholder @endunless"
                 style="view-transition-name: listing-{{ $listing->id }}">
                @if ($listing->image_path)
                    <img src="{{ asset('storage/'.$listing->image_path) }}" alt="{{ $listing->title }}">
                @else
                    @include('partials.category-icon', ['icon' => $listing->category->icon])
                @endif
                <span class="listing-detail-category">{{ $listing->category->name }}</span>
            </div>

            <header class="listing-detail-heading">
                <h1>{{ $listing->title }}</h1>

                <div class="listing-detail-facts" aria-label="Listing status and seller rating">
                    @if ($listing->isOrderable())
                        <span class="listing-state listing-state-available">
                            <span aria-hidden="true"></span> Available
                        </span>
                    @elseif (! $listing->isAvailable())
                        <span class="listing-state listing-state-paused">Paused by seller</span>
                    @else
                        <span class="listing-state listing-state-paused">Seller unavailable</span>
                    @endif

                    @if ($listing->seller->reviews_count > 0)
                        <span class="listing-detail-rating">
                            <span aria-hidden="true">&#9733;</span>
                            {{ number_format((float) $listing->seller->reviews_avg_rating, 1) }}
                            &middot; {{ $listing->seller->reviews_count }}
                            review{{ $listing->seller->reviews_count === 1 ? '' : 's' }}
                        </span>
                    @else
                        <span class="listing-detail-rating listing-detail-rating-empty">No reviews yet</span>
                    @endif
                </div>
            </header>

            <section class="listing-detail-section" aria-labelledby="listing-description-title">
                <h2 id="listing-description-title">Description</h2>
                {{-- nl2br preserves intentional lines; e() still escapes HTML. --}}
                <div class="listing-detail-description">{!! nl2br(e($listing->description)) !!}</div>
            </section>

            {{-- ================= SELLER REVIEWS ================= --}}
            <section class="listing-detail-section listing-review-section" aria-labelledby="seller-reviews-title">
                <div class="listing-section-heading">
                    <div>
                        <h2 id="seller-reviews-title">Seller reviews ({{ $listing->seller->reviews_count }})</h2>
                        <p>Feedback from completed orders with this seller.</p>
                    </div>
                    @if ($listing->seller->reviews_count > $listing->seller->reviews->count())
                        <span>Latest {{ $listing->seller->reviews->count() }}</span>
                    @endif
                </div>

                @if ($listing->seller->reviews->isEmpty())
                    <div class="listing-reviews-empty">
                        <span>@include('partials.ui-icon', ['name' => 'star'])</span>
                        <div>
                            <strong>No seller reviews yet</strong>
                            <p>Completed buyers can leave feedback after receiving their order.</p>
                        </div>
                    </div>
                @else
                    @php
                        // A card per written review. Star-only ratings are
                        // summed up in one line, so three identical "no
                        // comment" cards never stack up (23 Nov 2026).
                        [$written, $starsOnly] = $listing->seller->reviews
                            ->partition(fn ($review) => filled($review->review_text));
                    @endphp

                    @if ($starsOnly->isNotEmpty())
                        <p class="listing-review-summary">
                            <span class="listing-review-stars" aria-hidden="true">&#9733;</span>
                            <strong>{{ number_format($starsOnly->avg('rating'), 1) }}</strong>
                            from {{ $starsOnly->count() }} {{ Str::plural('rating', $starsOnly->count()) }}
                            with no written comment
                        </p>
                    @endif

                    <div class="listing-review-list">
                        @foreach ($written as $review)
                            @php
                                $reviewerName = $review->order?->buyer?->user?->name ?? 'Verified buyer';
                                $reviewerInitials = collect(preg_split('/\s+/', trim($reviewerName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <article class="listing-review-card">
                                <span class="listing-review-avatar" aria-hidden="true">{{ $reviewerInitials }}</span>
                                <div class="listing-review-content">
                                    <header>
                                        <div>
                                            <strong>{{ $reviewerName }}</strong>
                                            <span class="listing-review-stars"
                                                  aria-label="{{ $review->rating }} out of 5 stars">
                                                <span aria-hidden="true">{{ $review->stars() }}</span>
                                            </span>
                                        </div>
                                        <time datetime="{{ $review->review_date?->toDateString() }}">
                                            {{ $review->review_date?->format('j M Y') }}
                                        </time>
                                    </header>
                                    <p>{{ $review->review_text }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

        </div>

        {{-- ================= PRICE, SELLER AND ORDER ================= --}}
        <aside class="listing-order-column" aria-label="Order this listing">
            <div class="listing-order-panel">
                <div class="listing-order-price">@if ($listing->hasOptions())From @endif RM{{ $listing->price }}</div>
                <p class="listing-order-unit">
                    {{ $listing->price_unit ?: 'per order' }}.
                    You pay after the seller accepts.
                </p>

                <div class="listing-seller-summary">
                    <span class="listing-seller-avatar" aria-hidden="true">{{ $sellerInitials }}</span>
                    <div>
                        <strong>{{ $listing->seller->user->name }}</strong>
                        <p>
                            @if ($listing->seller->user->isVerified())
                                @include('partials.ui-icon', ['name' => 'check']) Verified student
                            @else
                                Seller account unavailable
                            @endif
                            @if ($listing->seller->reviews_count > 0)
                                <span aria-hidden="true">&middot;</span>
                                <span aria-label="Average rating {{ number_format((float) $listing->seller->reviews_avg_rating, 1) }} out of 5">
                                    &#9733; {{ number_format((float) $listing->seller->reviews_avg_rating, 1) }}
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                {{-- --- ORDER FORM, OR AN ACCURATE REASON IT IS HIDDEN --- --}}
                @if ($orderRefusal === \App\Models\Listing::REFUSED_OWN)
                    <div class="listing-order-notice">
                        <span>@include('partials.ui-icon', ['name' => 'store'])</span>
                        <div>
                            <strong>This is your own listing</strong>
                            <p>Buyers see the order form in this space.</p>
                        </div>
                    </div>
                    <a href="{{ route('selling.edit', $listing) }}" class="btn btn-secondary btn-block">
                        Manage this listing
                    </a>
                @elseif ($orderRefusal === \App\Models\Listing::REFUSED_WITHDRAWN)
                    <div class="listing-order-notice listing-order-notice-warning">
                        <span>@include('partials.ui-icon', ['name' => 'clock'])</span>
                        <div>
                            <strong>Ordering is paused</strong>
                            <p>The seller has paused this listing, so it cannot be ordered right now.</p>
                        </div>
                    </div>
                @elseif ($orderRefusal === \App\Models\Listing::REFUSED_SELLER_UNAVAILABLE)
                    <div class="listing-order-notice listing-order-notice-warning">
                        <span>@include('partials.ui-icon', ['name' => 'warning'])</span>
                        <div>
                            <strong>Seller unavailable</strong>
                            <p>This seller is not currently accepting orders.</p>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('orders.store', $listing) }}" class="order-form">
                        @csrf

                        <h2>Order details</h2>

                        @if ($listing->hasOptions())
                            <div class="form-group">
                                <label for="listing_option_id">Choose an option</label>
                                <select id="listing_option_id" name="listing_option_id"
                                        class="input-field @error('listing_option_id') input-error @enderror" required>
                                    @foreach ($listing->options as $option)
                                        <option value="{{ $option->id }}" data-price="{{ $option->price }}"
                                            @selected((int) old('listing_option_id', $selectedOption?->id) === $option->id)>
                                            {{ $option->name }} (RM{{ $option->price }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('listing_option_id')<span class="error-msg show">{{ $message }}</span>@enderror
                                <p class="field-hint">The selected price is saved with your order.</p>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity"
                                   class="input-field @error('quantity') input-error @enderror"
                                   value="{{ old('quantity', 1) }}" min="1" max="999" required
                                   data-unit-price="{{ $initialUnitPrice }}">
                            <span class="error-msg @error('quantity') show @enderror">
                                @error('quantity'){{ $message }}@enderror
                            </span>
                        </div>

                        <div class="form-group">
                            <label for="notes">
                                Notes for seller <span class="label-hint">(optional)</span>
                            </label>
                            <textarea id="notes" name="notes" rows="3"
                                      class="input-field @error('notes') input-error @enderror"
                                      placeholder="Meeting point, preferences, or anything the seller should know.">{{ old('notes') }}</textarea>
                            <span class="error-msg @error('notes') show @enderror">
                                @error('notes'){{ $message }}@enderror
                            </span>
                        </div>

                        {{-- Display only. Order::fromListing() reads the real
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

                        <p class="form-footnote">
                            Seller confirms before you pay by DuitNow QR.
                        </p>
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
