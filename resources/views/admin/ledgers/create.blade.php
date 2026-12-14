@extends('layouts.admin')
@section('title', 'Upload Ledger')
@section('page_icon', 'fa-solid fa-book')
@section('page_title', 'Upload Ledger')
@section('page_subtitle', 'Leave shop blank for all shops')

@section('content')
<div class="panel" style="max-width:720px">
    <form method="POST" action="{{ route('admin.ledgers.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-2">
            <div class="col-md-8">
                <label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Period label</label>
                <input type="text" name="period_label" class="form-control" value="{{ old('period_label') }}" placeholder="e.g. Nov 2026">
            </div>
            <div class="col-12">
                <label class="form-label">Shop (optional)</label>
                <select name="user_id" class="form-select">
                    <option value="">All shops / global</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}" @selected(old('user_id') == $shop->id)>{{ $shop->shop_name ?: $shop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">File *</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.csv" required>
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Upload</button>
            <a href="{{ route('admin.ledgers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
