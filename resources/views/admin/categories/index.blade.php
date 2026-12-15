@extends('layouts.admin')

@section('title', 'Manage categories')

@section('content')

<div class="admin-page-head">
    <div><h1>Categories</h1><p class="page-intro">Organise items and decide which sellers receive each urgent request.</p></div>
    <div class="admin-total"><strong>{{ $categories->count() }}</strong><span>Categories</span></div>
</div>

<section class="admin-panel admin-category-create">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'plus'])<h2>Add category</h2></div>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="admin-category-form">
        @csrf
        <div class="form-group"><label for="newCategoryName">Name</label><input id="newCategoryName" name="categoryName" class="input-field @error('categoryName') input-error @enderror" value="{{ old('categoryName') }}" maxlength="100" required>@error('categoryName')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <div class="form-group"><label for="newCategoryType">Type</label><select id="newCategoryType" name="categoryType" class="input-field @error('categoryType') input-error @enderror" required><option value="service" @selected(old('categoryType') === 'service')>Service</option><option value="product" @selected(old('categoryType') === 'product')>Product</option></select>@error('categoryType')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <div class="form-group"><label for="newCategoryIcon">Icon</label><select id="newCategoryIcon" name="categoryIcon" class="input-field @error('categoryIcon') input-error @enderror" required>@foreach ($icons as $icon)<option value="{{ $icon }}" @selected(old('categoryIcon') === $icon)>{{ ucfirst($icon) }}</option>@endforeach</select>@error('categoryIcon')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <button type="submit" class="btn btn-primary">@include('partials.ui-icon', ['name' => 'plus']) Add category</button>
    </form>
</section>

<div class="admin-category-grid">
@forelse ($categories as $category)
    <article class="admin-category-card">
        <div class="admin-category-symbol">@include('partials.category-icon', ['icon' => $category->categoryIcon])</div>
        <div class="admin-category-heading"><div><span class="role-pill">{{ ucfirst($category->categoryType) }}</span><h2>{{ $category->categoryName }}</h2><small>/{{ $category->categorySlug }}</small></div><div class="admin-category-counts"><span><strong>{{ $category->items_count }}</strong> items</span><span><strong>{{ $category->urgent_requests_count }}</strong> urgent requests</span></div></div>
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="admin-category-edit">
            @csrf
            <div class="form-group"><label for="categoryName{{ $category->categoryID }}">Name</label><input id="categoryName{{ $category->categoryID }}" name="categoryName" class="input-field @error('categoryName', 'category'.$category->categoryID) input-error @enderror" value="{{ $category->categoryName }}" maxlength="100" required>@error('categoryName', 'category'.$category->categoryID)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <div class="form-group"><label for="categoryType{{ $category->categoryID }}">Type</label><select id="categoryType{{ $category->categoryID }}" name="categoryType" class="input-field @error('categoryType', 'category'.$category->categoryID) input-error @enderror"><option value="service" @selected($category->categoryType === 'service')>Service</option><option value="product" @selected($category->categoryType === 'product')>Product</option></select>@error('categoryType', 'category'.$category->categoryID)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <div class="form-group"><label for="categoryIcon{{ $category->categoryID }}">Icon</label><select id="categoryIcon{{ $category->categoryID }}" name="categoryIcon" class="input-field @error('categoryIcon', 'category'.$category->categoryID) input-error @enderror">@foreach ($icons as $icon)<option value="{{ $icon }}" @selected($category->categoryIcon === $icon)>{{ ucfirst($icon) }}</option>@endforeach</select>@error('categoryIcon', 'category'.$category->categoryID)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <button type="submit" class="btn btn-secondary btn-small">Save changes</button>
            <button type="button" class="btn btn-text btn-danger-text" data-dialog="deleteCategory{{ $category->categoryID }}" @disabled($category->items_count > 0 || $category->urgent_requests_count > 0)>Delete</button>
        </form>
        @if ($category->items_count > 0 || $category->urgent_requests_count > 0)<p class="admin-category-lock">In use: deletion is protected to preserve marketplace records.</p>@endif
    </article>

    @if ($category->items_count === 0 && $category->urgent_requests_count === 0)
        <dialog id="deleteCategory{{ $category->categoryID }}" class="modal confirm-modal confirm-modal-danger" aria-labelledby="delete-category-title-{{ $category->categoryID }}">
            <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span><div><span class="eyebrow-label">Permanent deletion</span><h2 id="delete-category-title-{{ $category->categoryID }}">Delete {{ $category->categoryName }}?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
            <div class="modal-body confirm-modal-body"><p>This unused category has no items or urgent requests. Deleting it cannot be undone.</p><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Keep category</button><button type="submit" class="btn btn-danger">Delete category</button></form></div>
        </dialog>
    @endif
@empty
    <div class="empty-state"><h2>No categories yet</h2><p>Add the first category using the form above.</p></div>
@endforelse
</div>

@endsection

@section('scripts')
<script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
