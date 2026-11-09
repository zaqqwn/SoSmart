@extends('layouts.app')

@section('title', $response ? 'Your emergency offer' : 'Respond to emergency request')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium broadcast-form-page">

    <p class="back-link"><a href="{{ route('broadcasts.available') }}">&larr; Available emergency work</a></p>

    <header class="broadcast-form-heading">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'send'])</span>
        <div>
            <span class="eyebrow-label">{{ $response ? 'Your sealed offer' : 'Send a sealed offer' }}</span>
            <h1>{{ $broadcast->category->name }} request</h1>
            <p>Requested by {{ $broadcast->buyer->user->name }}. Only the buyer can see your price and message.</p>
        </div>
    </header>

    <article class="response-request-summary">
        <div class="broadcast-card-top">
            <span class="broadcast-status broadcast-status-active">Live</span>
            <time class="broadcast-countdown" data-expires-at="{{ $broadcast->expires_at->toIso8601String() }}">
                {{ intdiv($broadcast->secondsRemaining(), 60) }}m {{ $broadcast->secondsRemaining() % 60 }}s left
            </time>
        </div>
        <p>{{ $broadcast->description ?: 'The buyer did not add a description.' }}</p>
        <div class="response-request-meta">
            <span>Buyer suggestion</span>
            <strong>{{ $broadcast->compensation !== null ? 'RM'.$broadcast->compensation : 'Open price' }}</strong>
            <span>{{ $broadcast->responses_count }} sealed offer{{ $broadcast->responses_count === 1 ? '' : 's' }}</span>
        </div>
    </article>

    {{-- --- ONE FINAL OFFER ---
         Once sent, the offer is shown read-only; the buyer compares prices
         that cannot change under them. --}}
    @if ($response)
        <article class="response-request-summary">
            <span class="own-offer-label">Your offer</span>
            <strong>RM{{ $response->proposed_price }}</strong>
            <p>{{ $response->message ?: 'You did not add a message.' }}</p>
        </article>

        <div class="expiry-notice">
            <span>@include('partials.ui-icon', ['name' => 'check'])</span>
            <div>
                <strong>Your offer has been sent</strong>
                <p>Offers cannot be changed once sent. The buyer will choose one offer for this request.</p>
            </div>
        </div>

        <div class="form-actions broadcast-form-actions">
            <a href="{{ route('broadcasts.available') }}" class="btn btn-secondary">Back to available work</a>
        </div>
    @else
    <form method="POST" action="{{ route('broadcasts.respond.store', $broadcast) }}" class="broadcast-form response-form">
        @csrf

        <div class="form-group">
            <label for="proposed_price">Your price (RM) <span aria-hidden="true">*</span></label>
            <input type="number" id="proposed_price" name="proposed_price"
                   class="input-field @error('proposed_price') input-error @enderror"
                   value="{{ old('proposed_price') }}"
                   min="0.01" max="999999.99" step="0.01" inputmode="decimal" required autofocus>
            @error('proposed_price')<span class="error-msg show">{{ $message }}</span>@enderror
            <span class="field-hint">Enter the total price you can complete this request for.</span>
        </div>

        <div class="form-group">
            <label for="message">Message to buyer <span class="label-hint">(optional)</span></label>
            <textarea id="message" name="message" class="input-field @error('message') input-error @enderror"
                      rows="4" maxlength="500"
                      placeholder="Example: I can arrive at the pickup point in 10 minutes.">{{ old('message') }}</textarea>
            @error('message')<span class="error-msg show">{{ $message }}</span>@enderror
            <span class="field-hint">Add timing or meeting details. Do not share private account information.</span>
        </div>

        <div class="expiry-notice">
            <span>@include('partials.ui-icon', ['name' => 'warning'])</span>
            <div>
                <strong>You can send one offer</strong>
                <p>Check your price before sending. Offers cannot be changed afterwards.</p>
            </div>
        </div>

        <div class="form-actions broadcast-form-actions">
            <a href="{{ route('broadcasts.available') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-amber">
                @include('partials.ui-icon', ['name' => 'send']) Send offer
            </button>
        </div>
    </form>
    @endif

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/broadcast-countdown.js') }}?v={{ filemtime(public_path('js/broadcast-countdown.js')) }}"></script>
@endsection
