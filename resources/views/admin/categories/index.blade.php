@extends('layouts.admin')
@section('title', 'Categories')
@section('page_icon', 'fa-solid fa-layer-group')
@section('page_title', 'Categories')
@section('page_subtitle', 'Organize footwear catalog groups')
@section('content')
<div class="page-actions"><a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add Category</a></div>
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="categoriesTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($categories as $category)
                <tr>
                    <td><strong>{{ $category->name }}</strong><div class="small text-muted">{{ $category->slug }}</div></td>
                    <td>{{ $category->type ?: '—' }}</td>
                    <td>{{ $category->products_count }}</td>
                    <td>{{ $category->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-pen"></i></a>
                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete category?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script>initDataTable('#categoriesTable');</script>
@endpush
