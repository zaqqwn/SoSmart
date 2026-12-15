@extends('layouts.app')

@section('title', 'New urgent request')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/urgent-requests.css') }}?v={{ filemtime(public_path('css/urgent-requests.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium urgent-request-form-page">

    <p class="back-link"><a href="{{ route('urgent-requests.index') }}">&larr; My urgent requests</a></p>

    {{-- The one loud block in the app: pink-red, like the raised tab that
         brought the student here. --}}
    <header class="urgent-request-form-heading">
        <span class="urgent-request-hero-icon">@include('partials.ui-icon', ['name' => 'urgentRequest'])</span>
        <div>
            <h1 style="text-align: center;">Need it now?</h1>
        </div>
    </header>

    <form method="POST" action="{{ route('urgent-requests.store') }}" class="urgent-request-form">
        @csrf

        @include('partials.error-summary', ['fields' => ['categoryID', 'urgentReqDesc', 'urgentReqCompensation']])

        {{-- --- CATEGORY TILES --- --}}
        <fieldset class="category-picker @error('categoryID') has-error @enderror">
            <legend>What kind of help?</legend>

            <div class="category-choice-grid">
                @foreach ($categories as $category)
                    <label class="category-choice">
                        {{-- The first radio carries the group's id so the error summary can link to it. --}}
                        <input type="radio" name="categoryID" value="{{ $category->categoryID }}"
                               @if ($loop->first) id="categoryID" @endif
                               @checked((string) old('categoryID') === (string) $category->categoryID)>
                        <span class="category-choice-card">
                            <span class="category-choice-icon">@include('partials.category-icon', ['icon' => $category->categoryIcon])</span>
                            <span>{{ $category->categoryName }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            @error('categoryID')<span class="error-msg show">{{ $message }}</span>@enderror
        </fieldset>

        {{-- --- NOTE --- --}}
        <div class="form-group">
            <label for="urgentReqDesc">Add a note <span class="label-hint">(optional)</span></label>
            <textarea id="urgentReqDesc" name="urgentReqDesc" class="input-field @error('urgentReqDesc') input-error @enderror"
                      rows="3" maxlength="1000"
                      placeholder="20 pages, before 2pm class">{{ old('urgentReqDesc') }}</textarea>
            @error('urgentReqDesc')<span class="error-msg show">{{ $message }}</span>@enderror
        </div>

        {{-- --- PRICE --- --}}
        {{-- Quick picks fill the required compensation field; "Other"
             reveals the number box. Sellers accept this exact price. --}}
        <div class="form-group offer-picker" data-offer-picker>
            <label for="urgentReqCompensation">You will pay <span aria-hidden="true">*</span></label>

            <div class="offer-chips" role="group" aria-label="Suggested amounts">
                @foreach (['3', '5', '10'] as $amount)
                    <button type="button" class="offer-chip @if (old('urgentReqCompensation') === $amount) is-on @endif"
                            data-offer="{{ $amount }}">RM{{ $amount }}</button>
                @endforeach
                <button type="button" class="offer-chip @if (old('urgentReqCompensation') !== null && old('urgentReqCompensation') !== '' && ! in_array(old('urgentReqCompensation'), ['3', '5', '10'], true)) is-on @endif"
                        data-offer="other">Other</button>
            </div>

            <div class="offer-amount @if (old('urgentReqCompensation') === null || old('urgentReqCompensation') === '' || in_array(old('urgentReqCompensation'), ['3', '5', '10'], true)) is-hidden @endif"
                 data-offer-amount>
                <span class="offer-amount-prefix">RM</span>
                <input type="number" id="urgentReqCompensation" name="urgentReqCompensation"
                       class="input-field @error('urgentReqCompensation') input-error @enderror"
                       value="{{ old('urgentReqCompensation') }}" min="0.01" max="999999.99" step="0.01"
                       inputmode="decimal" placeholder="0.00">
            </div>
            @error('urgentReqCompensation')<span class="error-msg show">{{ $message }}</span>@enderror
        </div>

        {{-- The five-minute limit is the system's, not the buyer's. --}}
        <p class="expiry-line">
            @include('partials.ui-icon', ['name' => 'clock'])
            Automatically expires after five minutes
        </p>

        {{-- On a phone this sits above the tab bar, where a thumb reaches. --}}
        <div class="urgent-request-submit">
            <button type="submit" class="btn btn-urgent btn-block">
                Send request <span class="btn-value">5:00</span>
            </button>
        </div>
    </form>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/urgent-request-price.js') }}?v={{ filemtime(public_path('js/urgent-request-price.js')) }}"></script>
@endsection
