@extends('layouts.app')

@section('title', 'New emergency request')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium broadcast-form-page">

    <p class="back-link"><a href="{{ route('broadcasts.index') }}">&larr; My emergency requests</a></p>

    {{-- The one loud block in the app: pink-red, like the raised tab that
         brought the student here. --}}
    <header class="broadcast-form-heading">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'broadcast'])</span>
        <div>
            <h1>Need it now?</h1>
            <p>Matching sellers get five minutes to send you an offer.</p>
        </div>
    </header>

    <form method="POST" action="{{ route('broadcasts.store') }}" class="broadcast-form">
        @csrf

        @include('partials.error-summary', ['fields' => ['category_id', 'description', 'compensation']])

        {{-- --- CATEGORY TILES --- --}}
        <fieldset class="category-picker @error('category_id') has-error @enderror">
            <legend>What kind of help?</legend>

            <div class="category-choice-grid">
                @foreach ($categories as $category)
                    <label class="category-choice">
                        {{-- The first radio carries the group's id so the error summary can link to it. --}}
                        <input type="radio" name="category_id" value="{{ $category->id }}"
                               @if ($loop->first) id="category_id" @endif
                               @checked((string) old('category_id') === (string) $category->id)>
                        <span class="category-choice-card">
                            <span class="category-choice-icon">@include('partials.category-icon', ['icon' => $category->icon])</span>
                            <span>{{ $category->name }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            @error('category_id')<span class="error-msg show">{{ $message }}</span>@enderror
        </fieldset>

        {{-- --- NOTE --- --}}
        <div class="form-group">
            <label for="description">Add a note <span class="label-hint">(optional)</span></label>
            <textarea id="description" name="description" class="input-field @error('description') input-error @enderror"
                      rows="3" maxlength="1000"
                      placeholder="20 pages, before 2pm class">{{ old('description') }}</textarea>
            @error('description')<span class="error-msg show">{{ $message }}</span>@enderror
        </div>

        {{-- --- OFFER --- --}}
        {{-- Quick picks fill the same optional compensation field; "Other"
             reveals the number box. Nothing new is stored. --}}
        <div class="form-group offer-picker" data-offer-picker>
            <label for="compensation">Your offer <span class="label-hint">(optional)</span></label>

            <div class="offer-chips" role="group" aria-label="Suggested amounts">
                @foreach (['3', '5', '10'] as $amount)
                    <button type="button" class="offer-chip @if (old('compensation') === $amount) is-on @endif"
                            data-offer="{{ $amount }}">RM{{ $amount }}</button>
                @endforeach
                <button type="button" class="offer-chip @if (old('compensation') !== null && old('compensation') !== '' && ! in_array(old('compensation'), ['3', '5', '10'], true)) is-on @endif"
                        data-offer="other">Other</button>
            </div>

            <div class="offer-amount @if (old('compensation') === null || old('compensation') === '' || in_array(old('compensation'), ['3', '5', '10'], true)) is-hidden @endif"
                 data-offer-amount>
                <span class="offer-amount-prefix">RM</span>
                <input type="number" id="compensation" name="compensation"
                       class="input-field @error('compensation') input-error @enderror"
                       value="{{ old('compensation') }}" min="0.01" max="999999.99" step="0.01"
                       inputmode="decimal" placeholder="0.00">
            </div>
            @error('compensation')<span class="error-msg show">{{ $message }}</span>@enderror
            <span class="field-hint">Sellers may offer a different price.</span>
        </div>

        {{-- The five-minute limit is the system's, not the buyer's. --}}
        <p class="expiry-line">
            @include('partials.ui-icon', ['name' => 'clock'])
            Automatically expires after five minutes
        </p>

        {{-- On a phone this sits above the tab bar, where a thumb reaches. --}}
        <div class="broadcast-submit">
            <button type="submit" class="btn btn-urgent btn-block">
                Broadcast now <span class="btn-value">5:00</span>
            </button>
        </div>
    </form>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/broadcast-offer.js') }}?v={{ filemtime(public_path('js/broadcast-offer.js')) }}"></script>
@endsection
