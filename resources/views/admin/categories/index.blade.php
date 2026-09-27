@extends('layouts.admin')

@section('title', 'Manage categories')

@section('content')

<div class="admin-page-head">
    <div><span class="eyebrow-label">UC18 &middot; Marketplace structure</span><h1>Categories</h1><p class="page-intro">Organise listings and decide which sellers receive each emergency broadcast.</p></div>
    <div class="admin-total"><strong>{{ $categories->count() }}</strong><span>Categories</span></div>
</div>

<section class="admin-panel admin-category-create">
    <div class="admin-panel-head">@include('partials.ui-icon', ['name' => 'plus'])<h2>Add category</h2></div>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="admin-category-form">
        @csrf
        <div class="form-group"><label for="newCategoryName">Name</label><input id="newCategoryName" name="name" class="input-field @error('name') input-error @enderror" value="{{ old('name') }}" maxlength="100" required>@error('name')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <div class="form-group"><label for="newCategoryType">Type</label><select id="newCategoryType" name="type" class="input-field @error('type') input-error @enderror" required><option value="service" @selected(old('type') === 'service')>Service</option><option value="product" @selected(old('type') === 'product')>Product</option></select>@error('type')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <div class="form-group"><label for="newCategoryIcon">Icon</label><select id="newCategoryIcon" name="icon" class="input-field @error('icon') input-error @enderror" required>@foreach ($icons as $icon)<option value="{{ $icon }}" @selected(old('icon') === $icon)>{{ ucfirst($icon) }}</option>@endforeach</select>@error('icon')<span class="error-msg show">{{ $message }}</span>@enderror</div>
        <button type="submit" class="btn btn-primary">@include('partials.ui-icon', ['name' => 'plus']) Add category</button>
    </form>
</section>

<div class="admin-category-grid">
@forelse ($categories as $category)
    <article class="admin-category-card">
        <div class="admin-category-symbol">@include('partials.category-icon', ['icon' => $category->icon])</div>
        <div class="admin-category-heading"><div><span class="role-pill">{{ ucfirst($category->type) }}</span><h2>{{ $category->name }}</h2><small>/{{ $category->slug }}</small></div><div class="admin-category-counts"><span><strong>{{ $category->listings_count }}</strong> listings</span><span><strong>{{ $category->broadcasts_count }}</strong> broadcasts</span></div></div>
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="admin-category-edit">
            @csrf
            <div class="form-group"><label for="categoryName{{ $category->id }}">Name</label><input id="categoryName{{ $category->id }}" name="name" class="input-field @error('name', 'category'.$category->id) input-error @enderror" value="{{ $category->name }}" maxlength="100" required>@error('name', 'category'.$category->id)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <div class="form-group"><label for="categoryType{{ $category->id }}">Type</label><select id="categoryType{{ $category->id }}" name="type" class="input-field @error('type', 'category'.$category->id) input-error @enderror"><option value="service" @selected($category->type === 'service')>Service</option><option value="product" @selected($category->type === 'product')>Product</option></select>@error('type', 'category'.$category->id)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <div class="form-group"><label for="categoryIcon{{ $category->id }}">Icon</label><select id="categoryIcon{{ $category->id }}" name="icon" class="input-field @error('icon', 'category'.$category->id) input-error @enderror">@foreach ($icons as $icon)<option value="{{ $icon }}" @selected($category->icon === $icon)>{{ ucfirst($icon) }}</option>@endforeach</select>@error('icon', 'category'.$category->id)<span class="error-msg show">{{ $message }}</span>@enderror</div>
            <button type="submit" class="btn btn-secondary btn-small">Save changes</button>
            <button type="button" class="btn btn-text btn-danger-text" data-dialog="deleteCategory{{ $category->id }}" @disabled($category->listings_count > 0 || $category->broadcasts_count > 0)>Delete</button>
        </form>
        @if ($category->listings_count > 0 || $category->broadcasts_count > 0)<p class="admin-category-lock">In use: deletion is protected to preserve marketplace records.</p>@endif
    </article>

    @if ($category->listings_count === 0 && $category->broadcasts_count === 0)
        <dialog id="deleteCategory{{ $category->id }}" class="modal confirm-modal confirm-modal-danger" aria-labelledby="delete-category-title-{{ $category->id }}">
            <div class="modal-head confirm-modal-head"><span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span><div><span class="eyebrow-label">Permanent deletion</span><h2 id="delete-category-title-{{ $category->id }}">Delete {{ $category->name }}?</h2></div><button type="button" class="modal-close" data-close aria-label="Close">&times;</button></div>
            <div class="modal-body confirm-modal-body"><p>This unused category has no listings or broadcasts. Deleting it cannot be undone.</p><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="modal-actions">@csrf<button type="button" class="btn btn-secondary" data-close>Keep category</button><button type="submit" class="btn btn-danger">Delete category</button></form></div>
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
