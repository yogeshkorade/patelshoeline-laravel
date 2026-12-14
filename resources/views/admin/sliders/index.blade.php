@extends('layouts.admin')
@section('title', 'Home Slider')
@section('page_icon', 'fa-solid fa-images')
@section('page_title', 'Home Slider')
@section('page_subtitle', 'Banner images for website & mobile home · auto-compressed on upload')

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-plus"></i> Add slider</h2></div>
            <form method="POST" action="{{ route('admin.sliders.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <label class="form-label">Image <span class="text-danger">*</span></label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                    <div class="form-text">JPG/PNG/WebP · auto-compressed (~1800px) for sharp web &amp; mobile display</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="Optional">
                </div>
                <div class="mb-2">
                    <label class="form-label">Subtitle</label>
                    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle') }}" placeholder="Optional">
                </div>
                <div class="mb-2">
                    <label class="form-label">Link URL</label>
                    <input type="text" name="link_url" class="form-control" value="{{ old('link_url') }}" placeholder="/products or https://…">
                </div>
                <div class="mb-2">
                    <label class="form-label">Sort order</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                </div>
                <div class="mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="add_active" checked>
                        <label class="form-check-label" for="add_active">Active</label>
                    </div>
                </div>
                <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i>Upload & save</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="panel">
            @forelse($sliders as $index => $slider)
                <form method="POST" action="{{ route('admin.sliders.update', $slider) }}" enctype="multipart/form-data" class="slider-row mb-3">
                    @csrf @method('PUT')
                    <div class="d-flex gap-3 flex-wrap align-items-start">
                        <div class="slider-thumb">
                            <img src="{{ $slider->image_url }}" alt="{{ $slider->title ?: 'Slider' }}">
                        </div>
                        <div class="flex-grow-1" style="min-width:220px">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Title</label>
                                    <input type="text" name="title" class="form-control form-control-sm" value="{{ $slider->title }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Subtitle</label>
                                    <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $slider->subtitle }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Link URL</label>
                                    <input type="text" name="link_url" class="form-control form-control-sm" value="{{ $slider->link_url }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Sort</label>
                                    <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $slider->sort_order }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Replace image</label>
                                    <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_{{ $slider->id }}" @checked($slider->is_active)>
                                    <label class="form-check-label small" for="active_{{ $slider->id }}">{{ $slider->is_active ? 'Active' : 'Hidden' }}</label>
                                </div>
                                <button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-check"></i> Save</button>
                            </div>
                        </div>
                    </div>
                </form>
                <div class="d-flex gap-2 mb-3">
                    <form method="POST" action="{{ route('admin.sliders.move', [$slider, 'up']) }}">@csrf @method('PUT')
                        <button class="btn btn-sm btn-outline-secondary" @disabled($index === 0)><i class="fa-solid fa-arrow-up"></i></button>
                    </form>
                    <form method="POST" action="{{ route('admin.sliders.move', [$slider, 'down']) }}">@csrf @method('PUT')
                        <button class="btn btn-sm btn-outline-secondary" @disabled($index === $sliders->count() - 1)><i class="fa-solid fa-arrow-down"></i></button>
                    </form>
                    <form method="POST" action="{{ route('admin.sliders.destroy', $slider) }}" onsubmit="return confirm('Delete this slider?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i>Delete</button>
                    </form>
                </div>
                @if(!$loop->last)<hr class="my-3">@endif
            @empty
                <div class="text-muted p-3">No slider images yet. Upload the first banner on the left.</div>
            @endforelse
        </div>
    </div>
</div>

<style>
.slider-thumb{width:160px;height:90px;border-radius:12px;overflow:hidden;background:#e8f1ff;flex-shrink:0;border:1px solid #dbe7ff}
.slider-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.slider-row{padding-bottom:.25rem}
</style>
@endsection
