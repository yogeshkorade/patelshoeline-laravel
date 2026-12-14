@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('page_icon', 'fa-solid fa-pen-to-square')
@section('page_title', $category->exists ? 'Edit Category' : 'Add Category')
@section('page_subtitle', 'Category details')
@section('content')
<div class="panel form-wide">
    <div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Category form</h2></div>
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" value="{{ old('name', $category->name) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    @foreach(['men','women','boys','girls','kids','infants','unisex','sports','formal','casual','ethnic','safety','outdoor','comfort'] as $type)
                        <option value="{{ $type }}" @selected(old('type', $category->type) === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Sort order</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control">{{ old('description', $category->description) }}</textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $category->is_active ?? true))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark me-1"></i>Cancel</a>
        </div>
    </form>
</div>
@endsection
