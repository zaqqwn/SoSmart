{{--
    The fields for an item, shared by create and edit.

    Expects:
        $categories - every category, for the select
        $item    - the item being edited, or null when creating

    One file so the two screens cannot drift apart: a field added here appears
    on both, validated by the same rules in the same controller.
--}}
@php
    $item = $item ?? null;
    $storedOptions = $item?->relationLoaded('options')
        ? $item->options->map(fn ($option) => ['optionName' => $option->optionName, 'optionPrice' => $option->optionPrice])->all()
        : [];
    $pricingMode = old('pricing_mode', $storedOptions === [] ? 'single' : 'options');
    $optionRows = old('options', $storedOptions);
    $optionRows = is_array($optionRows) ? array_values($optionRows) : [];

    while (count($optionRows) < 2) {
        $optionRows[] = ['optionName' => '', 'optionPrice' => ''];
    }
@endphp

@include('partials.error-summary', ['fields' => [
    'image', 'categoryID', 'itemTitle', 'itemDesc', 'pricing_mode', 'itemPrice', 'options', 'options.*', 'itemPriceUnit',
]])

{{-- --- PHOTO ---
     First in the form: buyers see the photo before anything else, so it is
     the first thing a seller is asked for. item-photo.js shows the chosen
     file in the frame before the form is sent. --}}
<div class="form-group photo-field">
    <label for="image">Photo</label>

    <div class="photo-frame @if ($item?->itemImage) has-photo @endif" data-photo-frame>
        <img src="{{ $item?->itemImage ? asset('storage/'.$item->itemImage) : '' }}"
             alt="" width="320" height="200" data-photo-preview
             @unless ($item?->itemImage) hidden @endunless>
        <span class="photo-frame-empty" @if ($item?->itemImage) hidden @endif data-photo-empty>
            No photo yet. Without one, buyers see the category symbol.
        </span>
    </div>

    <input type="file" id="image" name="image" accept="image/jpeg,image/png"
           class="input-field @error('image') input-error @enderror" data-photo-input>
    <span class="error-msg @error('image') show @enderror">
        @error('image'){{ $message }}@enderror
    </span>
    <p class="field-hint">
        JPG or PNG up to 2MB.
    </p>
</div>
{{-- --- CATEGORY --- --}}
<div class="form-group">
    <label for="categoryID">Category</label>
    <select id="categoryID" name="categoryID"
            class="input-field @error('categoryID') input-error @enderror" required>
        <option value="">Choose one&hellip;</option>
        @foreach ($categories as $category)
            <option value="{{ $category->categoryID }}"
                {{ (int) old('categoryID', $item?->categoryID) === $category->categoryID ? 'selected' : '' }}>
                {{ $category->categoryName }} ({{ $category->categoryType }})
            </option>
        @endforeach
    </select>
    <span class="error-msg @error('categoryID') show @enderror">
        @error('categoryID'){{ $message }}@enderror
    </span>
</div>

{{-- --- TITLE --- --}}
<div class="form-group">
    <label for="itemTitle">Title</label>
    <input type="text" id="itemTitle" name="itemTitle" maxlength="150"
           class="input-field @error('itemTitle') input-error @enderror"
           value="{{ old('itemTitle', $item?->itemTitle) }}"
           placeholder="Nasi Lemak Run" required>
    <span class="error-msg @error('itemTitle') show @enderror">
        @error('itemTitle'){{ $message }}@enderror
    </span>
</div>

{{-- --- DESCRIPTION --- --}}
<div class="form-group">
    <label for="itemDesc">Description</label>
    <textarea id="itemDesc" name="itemDesc" rows="4" maxlength="2000"
              class="input-field @error('itemDesc') input-error @enderror"
              placeholder="What you are offering, when you are available, where to collect."
              required>{{ old('itemDesc', $item?->itemDesc) }}</textarea>
    <span class="error-msg @error('itemDesc') show @enderror">
        @error('itemDesc'){{ $message }}@enderror
    </span>
</div>

{{-- --- PRICING --- --}}
<fieldset class="item-pricing-mode @error('pricing_mode') has-error @enderror">
    <legend>Pricing</legend>
    <div class="item-pricing-choices">
        <label>
            <input type="radio" name="pricing_mode" value="single" id="pricing_mode" @checked($pricingMode === 'single')>
            <span><strong>One price</strong></span>
        </label>
        <label>
            <input type="radio" name="pricing_mode" value="options" @checked($pricingMode === 'options')>
            <span><strong>Multiple choices</strong></span>
        </label>
    </div>
    @error('pricing_mode')<span class="error-msg show">{{ $message }}</span>@enderror
</fieldset>

{{-- Full width, like every other field (it was half a row with an empty
     column beside it). --}}
<div data-single-price @if ($pricingMode !== 'single') hidden @endif>
    <div class="form-group">
        <label for="itemPrice">Price <span class="label-hint">(RM)</span></label>
        <input type="number" id="itemPrice" name="itemPrice" step="0.01" min="0.01" max="9999.99"
               class="input-field @error('itemPrice') input-error @enderror"
               value="{{ old('itemPrice', $item?->itemPrice) }}" placeholder="5.00"
               @if ($pricingMode === 'single') required @else disabled @endif>
        <span class="error-msg @error('itemPrice') show @enderror">
            @error('itemPrice'){{ $message }}@enderror
        </span>
    </div>
</div>

<section class="item-option-editor" id="options" data-option-prices @if ($pricingMode !== 'options') hidden @endif>
    <div class="item-option-heading">
        <div>
            <h2>Buyer choices</h2>
            <p class="field-hint">Add 2–10 choices. The marketplace will display the cheapest as the “From” price.</p>
        </div>
        <button type="button" class="btn btn-secondary btn-small" data-add-option>Add choice</button>
    </div>

    @error('options')<span class="error-msg show">{{ $message }}</span>@enderror

    <div class="item-option-list" data-option-list>
        @foreach ($optionRows as $index => $option)
            <div class="item-option-row" data-option-row>
                {{-- Ids match the error keys (options.0.optionName -> options_0_optionName)
                     so the error summary can link straight to the box. --}}
                <div class="form-group">
                    <label for="options_{{ $index }}_optionName">Choice name</label>
                    <input type="text" id="options_{{ $index }}_optionName" name="options[{{ $index }}][optionName]"
                           maxlength="100" value="{{ $option['optionName'] ?? '' }}"
                           placeholder="UiTM to Melaka Sentral"
                           class="input-field @error('options.'.$index.'.optionName') input-error @enderror"
                           @if ($pricingMode === 'options') required @else disabled @endif>
                    @error('options.'.$index.'.optionName')<span class="error-msg show">{{ $message }}</span>@enderror
                </div>
                <div class="form-group item-option-price">
                    <label for="options_{{ $index }}_optionPrice">Price <span class="label-hint">(RM)</span></label>
                    <input type="number" id="options_{{ $index }}_optionPrice" name="options[{{ $index }}][optionPrice]"
                           step="0.01" min="0.01" max="9999.99" value="{{ $option['optionPrice'] ?? '' }}"
                           placeholder="10.00"
                           class="input-field @error('options.'.$index.'.optionPrice') input-error @enderror"
                           @if ($pricingMode === 'options') required @else disabled @endif>
                    @error('options.'.$index.'.optionPrice')<span class="error-msg show">{{ $message }}</span>@enderror
                </div>
                <button type="button" class="item-option-remove" data-remove-option aria-label="Remove this choice">&times;</button>
            </div>
        @endforeach
    </div>

    <template data-option-template>
        <div class="item-option-row" data-option-row>
            <div class="form-group">
                <label for="options___INDEX___optionName">Choice name</label>
                <input type="text" id="options___INDEX___optionName" name="options[__INDEX__][optionName]"
                       maxlength="100" placeholder="UiTM to Melaka Sentral" class="input-field" required>
            </div>
            <div class="form-group item-option-price">
                <label for="options___INDEX___optionPrice">Price <span class="label-hint">(RM)</span></label>
                <input type="number" id="options___INDEX___optionPrice" name="options[__INDEX__][optionPrice]"
                       step="0.01" min="0.01" max="9999.99" placeholder="10.00" class="input-field" required>
            </div>
            <button type="button" class="item-option-remove" data-remove-option aria-label="Remove this choice">&times;</button>
        </div>
    </template>
</section>

<div class="form-group">
    <label for="itemPriceUnit">Per <span class="label-hint">(optional)</span></label>
    <input type="text" id="itemPriceUnit" name="itemPriceUnit" maxlength="30"
           class="input-field @error('itemPriceUnit') input-error @enderror"
           value="{{ old('itemPriceUnit', $item?->itemPriceUnit) }}"
           placeholder="per trip">
    <span class="error-msg @error('itemPriceUnit') show @enderror">
        @error('itemPriceUnit'){{ $message }}@enderror
    </span>
</div>
