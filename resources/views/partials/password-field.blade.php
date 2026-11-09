{{--
    A password box with an eye button that reveals what was typed.

    Works like a jsp:include with parameters:
        @include('partials.password-field', ['id' => 'password', 'label' => 'Password'])

    Parameters:
        id    - the input id and name
        label - the text above the box
        hint  - optional grey note under the box
--}}
@php
    $hint = $hint ?? null;
@endphp

<div class="form-group">
    <label for="{{ $id }}">{{ $label }}</label>

    <div class="password-wrap">
        <input type="password" id="{{ $id }}" name="{{ $id }}"
               class="input-field @error($id) input-error @enderror"
               autocomplete="{{ $autocomplete ?? 'new-password' }}" required>

        <button type="button" class="password-toggle" data-target="{{ $id }}"
                aria-label="Show password" aria-pressed="false">
            {{-- Two icons; the stylesheet hides whichever one does not apply --}}
            <svg class="icon-show" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                 stroke-width="1.6" aria-hidden="true">
                <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10Z"
                      stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="10" cy="10" r="2.4"/>
            </svg>
            <svg class="icon-hide" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                 stroke-width="1.6" aria-hidden="true">
                <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10Z"
                      stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="10" cy="10" r="2.4"/>
                <path d="M3.5 3.5l13 13" stroke-linecap="round"/>
            </svg>
        </button>
    </div>

    {{-- JavaScript writes live errors here; Blade prints server errors --}}
    <span class="error-msg @error($id) show @enderror" id="{{ $id }}Error">
        @error($id){{ $message }}@enderror
    </span>

    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
