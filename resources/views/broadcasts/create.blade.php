@extends('layouts.app')

@section('title', 'New emergency request')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/broadcasts.css') }}?v={{ filemtime(public_path('css/broadcasts.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium broadcast-form-page">

    <p class="back-link"><a href="{{ route('broadcasts.index') }}">&larr; My emergency requests</a></p>

    <header class="broadcast-form-heading">
        <span class="broadcast-hero-icon">@include('partials.ui-icon', ['name' => 'broadcast'])</span>
        <div>
            <span class="eyebrow-label">Emergency broadcast</span>
            <h1>What do you need right now?</h1>
            <p>Matching available sellers will receive this request immediately.</p>
        </div>
    </header>

    <form method="POST" action="{{ route('broadcasts.store') }}" class="broadcast-form">
        @csrf

        @include('partials.error-summary', ['fields' => ['category_id', 'description', 'compensation']])

        <fieldset class="category-picker @error('category_id') has-error @enderror">
            <legend>Choose one category <span aria-hidden="true">*</span></legend>
            <p class="field-hint">This is the only required field and decides which sellers are notified.</p>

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

        <div class="form-group">
            <label for="description">Describe your request <span class="label-hint">(optional)</span></label>
            <textarea id="description" name="description" class="input-field @error('description') input-error @enderror"
                      rows="5" maxlength="1000"
                      placeholder="Example: Need a ride to KTM in the next 15 minutes. I have one suitcase.">{{ old('description') }}</textarea>
            @error('description')<span class="error-msg show">{{ $message }}</span>@enderror
            <span class="field-hint">Include useful meeting or timing details. Do not share private account information.</span>
        </div>

        <div class="form-group">
            <label for="compensation">Suggested compensation (RM) <span class="label-hint">(optional)</span></label>
            <input type="number" id="compensation" name="compensation"
                   class="input-field @error('compensation') input-error @enderror"
                   value="{{ old('compensation') }}" min="0.01" max="999999.99" step="0.01"
                   inputmode="decimal" placeholder="Leave blank for seller offers">
            @error('compensation')<span class="error-msg show">{{ $message }}</span>@enderror
            <span class="field-hint">This is only your suggestion. A seller may respond with a different price.</span>
        </div>

        <div class="expiry-notice">
            <span>@include('partials.ui-icon', ['name' => 'clock'])</span>
            <div>
                <strong>Automatically expires after five minutes</strong>
                <p>The deadline is fixed by the system because this feature is only for urgent requests.</p>
            </div>
        </div>

        <div class="form-actions broadcast-form-actions">
            <a href="{{ route('broadcasts.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-amber">
                @include('partials.ui-icon', ['name' => 'send']) Broadcast now
            </button>
        </div>
    </form>

</div>

@endsection
