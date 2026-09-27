@extends('layouts.app')

@section('title', $response ? 'Edit emergency offer' : 'Respond to emergency request')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium broadcast-form-page">

    <p class="back-link"><a href="{{ route('broadcasts.available') }}">&larr; Available emergency work</a></p>

    <header class="broadcast-form-heading">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'send'])</span>
        <div>
            <span class="eyebrow-label">{{ $response ? 'Update your sealed offer' : 'Send a sealed offer' }}</span>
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

    <form method="POST" action="{{ route('broadcasts.respond.store', $broadcast) }}" class="broadcast-form response-form">
        @csrf

        <div class="form-group">
            <label for="proposed_price">Your price (RM) <span aria-hidden="true">*</span></label>
            <input type="number" id="proposed_price" name="proposed_price"
                   class="input-field @error('proposed_price') input-error @enderror"
                   value="{{ old('proposed_price', $response?->proposed_price) }}"
                   min="0.01" max="999999.99" step="0.01" inputmode="decimal" required autofocus>
            <span class="field-hint">Enter the total price you can complete this request for.</span>
            @error('proposed_price')<span class="error-msg show">{{ $message }}</span>@enderror
        </div>

        <div class="form-group">
            <label for="message">Message to buyer <span class="label-hint">(optional)</span></label>
            <textarea id="message" name="message" class="input-field @error('message') input-error @enderror"
                      rows="4" maxlength="500"
                      placeholder="Example: I can arrive at the pickup point in 10 minutes.">{{ old('message', $response?->message) }}</textarea>
            <span class="field-hint">Add timing or meeting details. Do not share private account information.</span>
            @error('message')<span class="error-msg show">{{ $message }}</span>@enderror
        </div>

        @if ($response)
            <div class="expiry-notice">
                <span>@include('partials.ui-icon', ['name' => 'check'])</span>
                <div>
                    <strong>This updates your existing offer</strong>
                    <p>The system keeps one response per seller. Updating will not send the buyer another notification.</p>
                </div>
            </div>
        @endif

        <div class="form-actions broadcast-form-actions">
            <a href="{{ route('broadcasts.available') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-amber">
                @include('partials.ui-icon', ['name' => 'send']) {{ $response ? 'Update offer' : 'Send offer' }}
            </button>
        </div>
    </form>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/broadcast-countdown.js') }}?v={{ filemtime(public_path('js/broadcast-countdown.js')) }}"></script>
@endsection
