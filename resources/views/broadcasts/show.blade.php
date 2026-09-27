@extends('layouts.app')

@section('title', 'Emergency request #'.$broadcast->id)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium">

    @include('partials.broadcast-nav')

    <p class="back-link"><a href="{{ route('broadcasts.index') }}">&larr; My emergency requests</a></p>

    @php
        $effectiveStatus = $broadcast->effectiveStatus();
    @endphp
    <article class="broadcast-detail broadcast-card-{{ $effectiveStatus }}">
        <div class="broadcast-card-top">
            <span class="broadcast-status broadcast-status-{{ $effectiveStatus }}">{{ ucfirst($effectiveStatus) }}</span>
            <span class="broadcast-category">
                @include('partials.category-icon', ['icon' => $broadcast->category->icon])
                {{ $broadcast->category->name }}
            </span>
            @if ($effectiveStatus === 'active')
                <time class="broadcast-countdown" data-expires-at="{{ $broadcast->expires_at->toIso8601String() }}">
                    {{ intdiv($broadcast->secondsRemaining(), 60) }}m {{ $broadcast->secondsRemaining() % 60 }}s left
                </time>
            @endif
        </div>

        <span class="eyebrow-label">Request #{{ $broadcast->id }}</span>
        <h1>{{ $broadcast->description ?: 'Urgent '.$broadcast->category->name.' request' }}</h1>

        <dl class="broadcast-summary">
            <div>
                <dt>Your suggested price</dt>
                <dd>{{ $broadcast->compensation !== null ? 'RM'.$broadcast->compensation : 'Open to seller offers' }}</dd>
            </div>
            <div>
                <dt>Seller responses</dt>
                <dd>{{ $broadcast->responses_count }}</dd>
            </div>
            <div>
                <dt>Deadline</dt>
                <dd>{{ $broadcast->expires_at->format('j M Y, g:ia') }}</dd>
            </div>
        </dl>
    </article>

    @if ($broadcast->responses->isEmpty())
        <section class="broadcast-response-placeholder">
            <span class="attention-symbol">@include('partials.ui-icon', ['name' => 'clock'])</span>
            <div>
                @if ($effectiveStatus === 'active')
                    <h2>Waiting for matching sellers</h2>
                    <p>Available sellers with a listing in this category can respond during the five-minute window.</p>
                @elseif ($effectiveStatus === 'expired')
                    <h2>No offers arrived before the deadline</h2>
                    <p>The response window has ended. You can post a new request if you still need help.</p>
                @else
                    <h2>This request is closed</h2>
                    <p>No further action is available for this request.</p>
                @endif
            </div>
        </section>
    @else
        <section class="buyer-offers" aria-labelledby="offers-heading">
            <header class="buyer-offers-heading">
                <div>
                    <span class="eyebrow-label">Sealed seller offers</span>
                    <h2 id="offers-heading">Compare {{ $broadcast->responses_count }} offer{{ $broadcast->responses_count === 1 ? '' : 's' }}</h2>
                </div>
                <p>
                    @if ($effectiveStatus === 'active')
                        Sellers may update their own offer until the timer ends.
                    @elseif ($effectiveStatus === 'expired')
                        The response window ended, but you can still choose an offer received in time.
                    @else
                        The selected offer has become order #{{ $broadcast->order?->id }}.
                    @endif
                </p>
            </header>

            <div class="buyer-offer-list">
                @foreach ($broadcast->responses as $response)
                    @php
                        $sellerVerified = $response->seller->user->isVerified();
                        $canAccept = $response->isPending()
                            && $broadcast->status !== 'closed'
                            && $broadcast->order === null
                            && $sellerVerified;
                    @endphp
                    <article class="buyer-offer-card offer-card-{{ $response->status }}">
                        <div class="offer-seller">
                            <span class="seller-initials" aria-hidden="true">
                                {{ collect(explode(' ', $response->seller->user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('') }}
                            </span>
                            <div>
                                <h3>{{ $response->seller->user->name }}</h3>
                                @if ($response->seller->reviews_count > 0)
                                    <p class="seller-rating">
                                        &#9733; {{ number_format((float) $response->seller->reviews_avg_rating, 1) }}
                                        <span class="rating-count">({{ $response->seller->reviews_count }})</span>
                                    </p>
                                @else
                                    <p class="seller-rating rating-none">No reviews yet</p>
                                @endif
                            </div>
                        </div>

                        <div class="offer-message">
                            <span class="offer-status offer-status-{{ $response->status }}">
                                @if ($response->isAccepted()) Selected
                                @elseif ($response->isDeclined()) Not selected
                                @elseif (! $sellerVerified) Unavailable
                                @else Available
                                @endif
                            </span>
                            <p>{{ $response->message ?: 'No additional message.' }}</p>
                        </div>

                        <div class="offer-choice">
                            <span>Seller's price</span>
                            <strong>RM{{ $response->proposed_price }}</strong>

                            @if ($canAccept)
                                <button type="button" class="btn btn-amber" data-dialog="acceptOfferDialog{{ $response->id }}">
                                    Accept offer
                                </button>
                            @elseif ($response->isAccepted() && $broadcast->order)
                                <a href="{{ route('orders.show', $broadcast->order) }}" class="btn btn-primary">View order</a>
                            @elseif (! $sellerVerified && $response->isPending())
                                <small>This seller cannot receive a new order.</small>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

</div>

@foreach ($broadcast->responses as $response)
    @if ($response->isPending() && $broadcast->status !== 'closed' && $broadcast->order === null && $response->seller->user->isVerified())
        <dialog id="acceptOfferDialog{{ $response->id }}" class="modal confirm-modal confirm-modal-amber"
                aria-labelledby="accept-offer-title-{{ $response->id }}">
            <div class="modal-head confirm-modal-head">
                <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'check'])</span>
                <div>
                    <span class="eyebrow-label">Final offer choice</span>
                    <h2 id="accept-offer-title-{{ $response->id }}">Accept {{ $response->seller->user->name }}?</h2>
                </div>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <div class="modal-body confirm-modal-body">
                <p>You are agreeing to <strong>RM{{ $response->proposed_price }}</strong> for this complete emergency request.</p>
                <div class="confirm-modal-note">
                    @include('partials.ui-icon', ['name' => 'orders'])
                    <span>
                        This creates an <strong>Accepted</strong> order immediately. Other offers are declined and you can proceed to payment.
                    </span>
                </div>

                <form method="POST"
                      action="{{ route('broadcasts.responses.accept', [$broadcast, $response]) }}"
                      class="modal-actions">
                    @csrf
                    <button type="button" class="btn btn-secondary" data-close>Compare again</button>
                    <button type="submit" class="btn btn-amber">
                        @include('partials.ui-icon', ['name' => 'check']) Accept and create order
                    </button>
                </form>
            </div>
        </dialog>
    @endif
@endforeach

@endsection

@section('scripts')
    <script src="{{ asset('js/broadcast-countdown.js') }}?v={{ filemtime(public_path('js/broadcast-countdown.js')) }}"></script>
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
