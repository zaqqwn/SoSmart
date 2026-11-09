{{--
    The fields for a listing, shared by create and edit.

    Expects:
        $categories - every category, for the select
        $listing    - the listing being edited, or null when creating

    One file so the two screens cannot drift apart: a field added here appears
    on both, validated by the same rules in the same controller.
--}}
@php
    $listing = $listing ?? null;
    $storedOptions = $listing?->relationLoaded('options')
        ? $listing->options->map(fn ($option) => ['name' => $option->name, 'price' => $option->price])->all()
        : [];
    $pricingMode = old('pricing_mode', $storedOptions === [] ? 'single' : 'options');
    $optionRows = old('options', $storedOptions);
    $optionRows = is_array($optionRows) ? array_values($optionRows) : [];

    while (count($optionRows) < 2) {
        $optionRows[] = ['name' => '', 'price' => ''];
    }
@endphp

@include('partials.error-summary', ['fields' => [
    'category_id', 'title', 'description', 'pricing_mode', 'price', 'options', 'options.*', 'price_unit', 'image',
]])

{{-- --- CATEGORY --- --}}
<div class="form-group">
    <label for="category_id">Category</label>
    <select id="category_id" name="category_id"
            class="input-field @error('category_id') input-error @enderror" required>
        <option value="">Choose one&hellip;</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}"
                {{ (int) old('category_id', $listing?->category_id) === $category->id ? 'selected' : '' }}>
                {{ $category->name }} &mdash; {{ $category->type }}
            </option>
        @endforeach
    </select>
    <span class="error-msg @error('category_id') show @enderror">
        @error('category_id'){{ $message }}@enderror
    </span>
</div>

{{-- --- TITLE --- --}}
<div class="form-group">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" maxlength="150"
           class="input-field @error('title') input-error @enderror"
           value="{{ old('title', $listing?->title) }}"
           placeholder="Nasi Lemak Run" required>
    <span class="error-msg @error('title') show @enderror">
        @error('title'){{ $message }}@enderror
    </span>
</div>

{{-- --- DESCRIPTION --- --}}
<div class="form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="2000"
              class="input-field @error('description') input-error @enderror"
              placeholder="What you are offering, when you are available, where to collect."
              required>{{ old('description', $listing?->description) }}</textarea>
    <span class="error-msg @error('description') show @enderror">
        @error('description'){{ $message }}@enderror
    </span>
    <p class="field-hint">Buyers search this text as well as the title.</p>
</div>

{{-- --- PRICING --- --}}
<fieldset class="listing-pricing-mode @error('pricing_mode') has-error @enderror">
    <legend>Pricing</legend>
    <p class="field-hint">Use one price, or give buyers named choices such as different destinations.</p>
    <div class="listing-pricing-choices">
        <label>
            <input type="radio" name="pricing_mode" value="single" id="pricing_mode" @checked($pricingMode === 'single')>
            <span><strong>One price</strong><small>Every buyer pays the same unit price.</small></span>
        </label>
        <label>
            <input type="radio" name="pricing_mode" value="options" @checked($pricingMode === 'options')>
            <span><strong>Multiple choices</strong><small>The buyer chooses a named option and its price.</small></span>
        </label>
    </div>
    @error('pricing_mode')<span class="error-msg show">{{ $message }}</span>@enderror
</fieldset>

<div class="form-row" data-single-price @if ($pricingMode !== 'single') hidden @endif>
    <div class="form-group">
        <label for="price">Price <span class="label-hint">&mdash; RM</span></label>
        <input type="number" id="price" name="price" step="0.01" min="0.01" max="9999.99"
               class="input-field @error('price') input-error @enderror"
               value="{{ old('price', $listing?->price) }}" placeholder="5.00"
               @if ($pricingMode === 'single') required @else disabled @endif>
        <span class="error-msg @error('price') show @enderror">
            @error('price'){{ $message }}@enderror
        </span>
    </div>

    <div></div>
</div>

<section class="listing-option-editor" id="options" data-option-prices @if ($pricingMode !== 'options') hidden @endif>
    <div class="listing-option-heading">
        <div>
            <h2>Buyer choices</h2>
            <p class="field-hint">Add 2–10 choices. The marketplace will display the cheapest as the “From” price.</p>
        </div>
        <button type="button" class="btn btn-secondary btn-small" data-add-option>Add choice</button>
    </div>

    @error('options')<span class="error-msg show">{{ $message }}</span>@enderror

    <div class="listing-option-list" data-option-list>
        @foreach ($optionRows as $index => $option)
            <div class="listing-option-row" data-option-row>
                {{-- Ids match the error keys (options.0.name -> options_0_name)
                     so the error summary can link straight to the box. --}}
                <div class="form-group">
                    <label for="options_{{ $index }}_name">Choice name</label>
                    <input type="text" id="options_{{ $index }}_name" name="options[{{ $index }}][name]"
                           maxlength="100" value="{{ $option['name'] ?? '' }}"
                           placeholder="UiTM to Melaka Sentral"
                           class="input-field @error('options.'.$index.'.name') input-error @enderror"
                           @if ($pricingMode === 'options') required @else disabled @endif>
                    @error('options.'.$index.'.name')<span class="error-msg show">{{ $message }}</span>@enderror
                </div>
                <div class="form-group listing-option-price">
                    <label for="options_{{ $index }}_price">Price <span class="label-hint">&mdash; RM</span></label>
                    <input type="number" id="options_{{ $index }}_price" name="options[{{ $index }}][price]"
                           step="0.01" min="0.01" max="9999.99" value="{{ $option['price'] ?? '' }}"
                           placeholder="10.00"
                           class="input-field @error('options.'.$index.'.price') input-error @enderror"
                           @if ($pricingMode === 'options') required @else disabled @endif>
                    @error('options.'.$index.'.price')<span class="error-msg show">{{ $message }}</span>@enderror
                </div>
                <button type="button" class="listing-option-remove" data-remove-option aria-label="Remove this choice">&times;</button>
            </div>
        @endforeach
    </div>

    <template data-option-template>
        <div class="listing-option-row" data-option-row>
            <div class="form-group">
                <label for="options___INDEX___name">Choice name</label>
                <input type="text" id="options___INDEX___name" name="options[__INDEX__][name]"
                       maxlength="100" placeholder="UiTM to Melaka Sentral" class="input-field" required>
            </div>
            <div class="form-group listing-option-price">
                <label for="options___INDEX___price">Price <span class="label-hint">&mdash; RM</span></label>
                <input type="number" id="options___INDEX___price" name="options[__INDEX__][price]"
                       step="0.01" min="0.01" max="9999.99" placeholder="10.00" class="input-field" required>
            </div>
            <button type="button" class="listing-option-remove" data-remove-option aria-label="Remove this choice">&times;</button>
        </div>
    </template>
</section>

<div class="form-group">
    <label for="price_unit">Per <span class="label-hint">&mdash; optional</span></label>
    <input type="text" id="price_unit" name="price_unit" maxlength="30"
           class="input-field @error('price_unit') input-error @enderror"
           value="{{ old('price_unit', $listing?->price_unit) }}"
           placeholder="per trip">
    <span class="error-msg @error('price_unit') show @enderror">
        @error('price_unit'){{ $message }}@enderror
    </span>
    <p class="field-hint">A display label only, never used in price calculations.</p>
</div>

{{-- --- PHOTO --- --}}
<div class="form-group">
    <label for="image">
        Photo <span class="label-hint">&mdash; optional, JPG or PNG up to 2MB</span>
    </label>

    @if ($listing?->image_path)
        <div class="current-image">
            <img src="{{ asset('storage/'.$listing->image_path) }}" alt="Current photo">
            <p class="field-hint">Choosing a new file replaces this one.</p>
        </div>
    @endif

    <input type="file" id="image" name="image" accept="image/jpeg,image/png"
           class="input-field @error('image') input-error @enderror">
    <span class="error-msg @error('image') show @enderror">
        @error('image'){{ $message }}@enderror
    </span>
    <p class="field-hint">Without a photo, the category symbol is shown instead.</p>
</div>
