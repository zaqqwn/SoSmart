{{--
    The fields for a listing, shared by create and edit.

    Expects:
        $categories - every category, for the select
        $listing    - the listing being edited, or null when creating

    One file so the two screens cannot drift apart: a field added here appears
    on both, validated by the same rules in the same controller.
--}}
@php $listing = $listing ?? null; @endphp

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
    <p class="field-hint">Buyers search this text as well as the title.</p>
    <span class="error-msg @error('description') show @enderror">
        @error('description'){{ $message }}@enderror
    </span>
</div>

{{-- --- PRICE AND UNIT --- --}}
<div class="form-row">
    <div class="form-group">
        <label for="price">Price <span class="label-hint">&mdash; RM</span></label>
        <input type="number" id="price" name="price" step="0.01" min="0.01" max="9999.99"
               class="input-field @error('price') input-error @enderror"
               value="{{ old('price', $listing?->price) }}"
               placeholder="5.00" required>
        <span class="error-msg @error('price') show @enderror">
            @error('price'){{ $message }}@enderror
        </span>
    </div>

    <div class="form-group">
        <label for="price_unit">Per <span class="label-hint">&mdash; optional</span></label>
        <input type="text" id="price_unit" name="price_unit" maxlength="30"
               class="input-field @error('price_unit') input-error @enderror"
               value="{{ old('price_unit', $listing?->price_unit) }}"
               placeholder="per delivery">
        <p class="field-hint">A label only, never used in arithmetic.</p>
        <span class="error-msg @error('price_unit') show @enderror">
            @error('price_unit'){{ $message }}@enderror
        </span>
    </div>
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
    <p class="field-hint">Without a photo, the category symbol is shown instead.</p>
    <span class="error-msg @error('image') show @enderror">
        @error('image'){{ $message }}@enderror
    </span>
</div>
