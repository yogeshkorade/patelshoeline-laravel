@extends('layouts.admin')
@section('title', $product->model_article ?: $product->name)
@section('page_icon', 'fa-solid fa-shoe-prints')
@section('page_title', 'Product details')
@section('page_subtitle', $product->model_article ?: $product->name)
@section('content')
<div class="page-actions">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-pen me-1"></i>Edit</a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="product-detail-image">
                @if($product->primary_image_url)
                    <img src="{{ $product->primary_image_url }}" alt="">
                @else
                    <div class="no-img"><i class="fa-solid fa-shoe-prints"></i></div>
                @endif
            </div>
            @if($product->images->count() > 1)
                <div class="d-flex gap-2 flex-wrap mt-2">
                    @foreach($product->images as $img)
                        <img src="{{ $img->url }}" alt="" class="list-thumb">
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel mb-3">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div>
                    <div class="badge text-bg-primary mb-2">{{ $product->brands->pluck('name')->join(', ') ?: 'Patel Shoe Line' }}</div>
                    <h2 class="h5 mb-1">{{ $product->model_article ?: $product->name }}</h2>
                    <div class="text-muted small">SKU: {{ $product->sku ?: '—' }}</div>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-primary fs-5">₹{{ number_format($product->effective_price, 0) }}</div>
                    @if($product->is_active)
                        <span class="badge text-bg-success">Active</span>
                    @else
                        <span class="badge text-bg-secondary">Hidden</span>
                    @endif
                </div>
            </div>
            <p class="mt-3 mb-0 text-muted">{{ $product->description ?: 'No description added.' }}</p>
        </div>

        <div class="panel mb-3">
            <div class="panel-head"><h2><i class="fa-solid fa-barcode"></i> Barcode</h2></div>
            @if($product->sku)
                <div class="text-center py-2">
                    <svg id="detailBarcode"></svg>
                    <div class="help-text mt-1">Scan this code in customer Scan Order</div>
                </div>
            @else
                <div class="alert admin-alert err mb-0">No SKU set — add SKU in edit to generate barcode.</div>
            @endif
        </div>

        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Specs</h2></div>
            <div class="row g-2 small">
                <div class="col-md-6"><strong>Categories:</strong> {{ $product->categories->pluck('name')->join(', ') ?: '—' }}</div>
                <div class="col-md-6"><strong>Gender:</strong> {{ $product->genders->pluck('name')->join(', ') ?: '—' }}</div>
                <div class="col-md-6"><strong>Styles:</strong> {{ $product->styles->pluck('name')->join(', ') ?: '—' }}</div>
                <div class="col-md-6"><strong>Sizes:</strong> {{ $product->sizeOptions->pluck('name')->join(', ') ?: '—' }}</div>
                <div class="col-md-6"><strong>Colors:</strong> {{ $product->colorOptions->pluck('name')->join(', ') ?: '—' }}</div>
                <div class="col-md-6"><strong>Stock:</strong> {{ $product->stock }}</div>
                <div class="col-md-6"><strong>Price:</strong> ₹{{ number_format($product->price, 0) }}</div>
                <div class="col-md-6"><strong>Sale price:</strong> {{ $product->sale_price ? '₹'.number_format($product->sale_price, 0) : '—' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.product-detail-image {
  aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: #eef4ff;
  display: grid; place-items: center;
}
.product-detail-image img { width: 100%; height: 100%; object-fit: cover; }
.product-detail-image .no-img { color: #93c5fd; font-size: 2.5rem; }
</style>
@endpush

@push('scripts')
@if($product->sku)
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
JsBarcode('#detailBarcode', @json($product->sku), {
  format: 'CODE128', width: 2, height: 70, displayValue: true, fontSize: 14, margin: 8
});
</script>
@endif
@endpush
