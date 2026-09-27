@extends('layouts.app')

@section('title', $listing->title)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/listings.css') }}?v={{ filemtime(public_path('css/listings.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <p class="back-link">
        <a href="{{ url()->previous() === url()->current() ? route('browse') : url()->previous() }}">&larr; Back to browse</a>
    </p>

    <div class="detail-grid">

        {{-- ================= THE LISTING ================= --}}
        <article class="detail-main">

            <div class="detail-thumb">
                @if ($listing->image_path)
                    <img src="{{ asset('storage/'.$listing->image_path) }}" alt="{{ $listing->title }}">
                @else
                    @include('partials.category-icon', ['icon' => $listing->category->icon])
                @endif
            </div>

            <div class="detail-body">

                <span class="eyebrow-label">{{ $listing->category->name }}</span>
                <h1>{{ $listing->title }}</h1>

                <p class="detail-price">
                    <strong>RM{{ $listing->price }}</strong>
                    @if ($listing->price_unit)
                        <span class="price-unit">{{ $listing->price_unit }}</span>
                    @endif
                </p>

                {{-- nl2br keeps the seller's line breaks. e() escapes first, so
                     the description still cannot inject HTML. --}}
                <div class="detail-description">{!! nl2br(e($listing->description)) !!}</div>

            </div>

        </article>

        {{-- ================= SELLER AND ORDERING ================= --}}
        <aside class="detail-side">

            {{-- --- WHO YOU WOULD BE BUYING FROM --- --}}
            <div class="seller-card">
                <h2>Sold by</h2>
                <p class="seller-name">{{ $listing->seller->user->name }}</p>

                @if ($listing->seller->reviews_count > 0)
                    <p class="seller-rating">
                        &#9733; {{ number_format((float) $listing->seller->reviews_avg_rating, 1) }}
                        <span class="rating-count">
                            from {{ $listing->seller->reviews_count }}
                            review{{ $listing->seller->reviews_count === 1 ? '' : 's' }}
                        </span>
                    </p>
                @else
                    <p class="seller-rating rating-none">No reviews yet</p>
                @endif
            </div>

            {{-- --- ORDER FORM, OR WHY THERE ISN'T ONE --- --}}
            @if ($listing->isOwnedBy(auth()->user()))

                <div class="alert alert-warning">
                    This is your own listing. Manage it from your selling page.
                </div>

            @elseif (! $listing->isAvailable())

                <div class="alert alert-warning">
                    The seller has paused this listing, so it cannot be ordered right now.
                </div>

            @elseif (! $listing->isOrderable())
                <div class="alert alert-warning">This seller is not currently accepting orders.</div>
            @else

                <form method="POST" action="{{ route('orders.store', $listing) }}" class="order-form">
                    @csrf

                    <h2>Place an order</h2>

                    {{-- --- QUANTITY --- --}}
                    <div class="form-group">
                        <label for="quantity">How many</label>
                        <input type="number" id="quantity" name="quantity"
                               class="input-field @error('quantity') input-error @enderror"
                               value="{{ old('quantity', 1) }}" min="1" max="999" required
                               data-unit-price="{{ $listing->price }}">
                        <span class="error-msg @error('quantity') show @enderror">
                            @error('quantity'){{ $message }}@enderror
                        </span>
                    </div>

                    {{-- --- NOTE TO THE SELLER --- --}}
                    <div class="form-group">
                        <label for="notes">
                            Note for the seller <span class="label-hint">&mdash; optional</span>
                        </label>
                        <textarea id="notes" name="notes" rows="3"
                                  class="input-field @error('notes') input-error @enderror"
                                  placeholder="Where to meet, what to buy, anything they need to know.">{{ old('notes') }}</textarea>
                        <span class="error-msg @error('notes') show @enderror">
                            @error('notes'){{ $message }}@enderror
                        </span>
                    </div>

                    {{--
                        The running total is a convenience for the buyer only.
                        Nothing here is submitted: the order's agreed_price is
                        copied from the listing inside Order::fromListing().
                    --}}
                    <p class="order-total">
                        Total <strong id="orderTotal">RM{{ $listing->price }}</strong>
                    </p>

                    <button type="submit" class="btn btn-primary btn-block">Place order</button>

                    <p class="form-footnote">
                        The seller confirms first. You pay by DuitNow QR after that.
                    </p>
                </form>

            @endif

        </aside>

    </div>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/order-total.js') }}?v={{ filemtime(public_path('js/order-total.js')) }}"></script>
@endsection
