@extends('layouts.admin')
@section('title', 'Products')
@section('page_icon', 'fa-solid fa-shoe-prints')
@section('page_title', 'Products')
@section('page_subtitle', 'Catalog with barcode and full details')
@section('content')
@php
    $hasActiveFilters = $activeCount > 0;
    $chipQuery = fn (array $extra = []) => array_filter(array_merge([
        'q' => $filters['q'] ?: null,
        'category_id' => $filters['category_id'] ?: null,
        'gender_id' => $filters['gender_id'] ?: null,
        'style_id' => $filters['style_id'] ?: null,
        'color_id' => $filters['color_id'] ?: null,
        'size_id' => $filters['size_id'] ?: null,
        'status' => $filters['status'] ?: null,
    ], $extra));
@endphp

<div class="panel orders-toolbar mb-3">
    <div class="orders-toolbar-row">
        <div class="orders-toolbar-left">
            <strong>{{ $products->count() }}</strong> product{{ $products->count() === 1 ? '' : 's' }}
            @if($hasActiveFilters)
                <span class="orders-filter-pill">{{ $activeCount }} filter{{ $activeCount === 1 ? '' : 's' }} on</span>
            @endif
        </div>
        <div class="orders-toolbar-right">
            <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add Product</a>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleProductFiltersBtn" aria-expanded="false" aria-controls="productsFilterPanel">
                <i class="fa-solid fa-sliders me-1"></i> Filters
                @if($hasActiveFilters)<span class="orders-filter-count">{{ $activeCount }}</span>@endif
            </button>
            @if($hasActiveFilters)
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-secondary">Clear</a>
            @endif
        </div>
    </div>
</div>

<div class="panel orders-brand-bar mb-3">
    <div class="orders-brand-head">
        <span class="small text-uppercase fw-semibold text-muted">Shop by brand</span>
        @if($brandId > 0)
            <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => null])) }}" class="small">Clear brand</a>
        @endif
    </div>
    <div class="orders-brand-chips">
        <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => null])) }}"
           class="orders-brand-chip {{ $brandId === 0 ? 'is-active' : '' }}">All brands</a>
        @foreach($brands as $b)
            <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => $b->id])) }}"
               class="orders-brand-chip {{ $brandId === (int) $b->id ? 'is-active' : '' }}">{{ $b->name }}</a>
        @endforeach
    </div>
</div>

<div class="panel orders-filter-panel mb-3" id="productsFilterPanel" hidden>
    <form method="GET" action="{{ route('admin.products.index') }}" class="orders-filter">
        <div class="orders-filter-grid orders-filter-grid-all">
            <div>
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Model, article, SKU">
            </div>
            <div>
                <label class="form-label small mb-1">Brand</label>
                <select name="brand_id" class="form-select form-select-sm">
                    <option value="">All brands</option>
                    @foreach($brands as $b)
                        <option value="{{ $b->id }}" @selected($brandId === (int) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected($filters['category_id'] === (int) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Gender</label>
                <select name="gender_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($genders as $g)
                        <option value="{{ $g->id }}" @selected($filters['gender_id'] === (int) $g->id)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Style</label>
                <select name="style_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($styles as $s)
                        <option value="{{ $s->id }}" @selected($filters['style_id'] === (int) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Color</label>
                <select name="color_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($colors as $c)
                        <option value="{{ $c->id }}" @selected($filters['color_id'] === (int) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Size</label>
                <select name="size_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($sizes as $s)
                        <option value="{{ $s->id }}" @selected($filters['size_id'] === (int) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="hidden" @selected($filters['status'] === 'hidden')>Hidden</option>
                </select>
            </div>
            <div class="orders-filter-actions">
                <button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-check me-1"></i>Apply</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>
</div>

<div class="panel products-list-panel orders-table-panel">
    <div class="table-responsive orders-table-wrap">
        <table class="table table-hover align-middle mb-0 w-100" id="productsTable">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Model / Article</th>
                    <th>Barcode</th>
                    <th>Brand</th>
                    <th>Categories</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($products as $product)
                <tr>
                    <td>
                        @if($product->primary_image_url)
                            <img src="{{ $product->primary_image_url }}" alt="" class="list-thumb">
                        @else
                            <div class="list-thumb d-grid place-items-center" style="place-items:center;background:linear-gradient(145deg,#e8f1ff,#fff1eb);color:#1a4fb8"><i class="fa-solid fa-shoe-prints"></i></div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $product->model_article ?: $product->name }}</strong>
                        <div class="small text-muted">{{ $product->sku ?: 'No SKU' }}</div>
                    </td>
                    <td>
                        @if($product->sku)
                            <div class="barcode-cell">
                                <svg class="product-barcode" data-sku="{{ $product->sku }}"></svg>
                            </div>
                        @else
                            <span class="badge text-bg-light text-muted">No barcode</span>
                        @endif
                    </td>
                    <td class="small">{{ $product->brands->pluck('name')->join(', ') ?: ($product->brand ?: '—') }}</td>
                    <td class="small">{{ $product->categories->pluck('name')->join(', ') ?: ($product->category?->name ?: '—') }}</td>
                    <td>₹{{ number_format($product->price, 0) }}</td>
                    <td>{{ $product->stock }}</td>
                    <td>
                        @if($product->is_active)
                            <span class="badge text-bg-success">Active</span>
                        @else
                            <span class="badge text-bg-secondary">Hidden</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.products.show', $product) }}" class="btn btn-sm btn-outline-primary" title="View details"><i class="fa-solid fa-eye"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-info btn-view-barcode"
                            title="View barcode"
                            data-sku="{{ $product->sku }}"
                            data-name="{{ $product->model_article ?: $product->name }}"
                            {{ $product->sku ? '' : 'disabled' }}>
                            <i class="fa-solid fa-barcode"></i>
                        </button>
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete product?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Barcode modal --}}
<div class="modal fade" id="barcodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-barcode me-2 text-primary"></i><span id="barcodeModalTitle">Barcode</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <svg id="barcodeModalSvg"></svg>
                <div class="text-muted small mt-2" id="barcodeModalSku"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.products-list-panel { width: 100%; max-width: none; padding: 1rem; }
.products-list-panel .table { width: 100% !important; }
.barcode-cell { min-width: 180px; }
.barcode-cell svg { max-width: 190px; height: 48px; }
#barcodeModalSvg { max-width: 100%; }
@media print {
  body * { visibility: hidden !important; }
  #barcodeModal, #barcodeModal * { visibility: visible !important; }
  #barcodeModal { position: absolute; left: 0; top: 0; width: 100%; }
  .modal-footer, .btn-close, .modal-header .btn-close { display: none !important; }
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
initDataTable('#productsTable', {
  scrollX: true,
  autoWidth: false,
  columnDefs: [{ orderable: false, targets: [0, 2, -1] }],
});

(() => {
  const btn = document.getElementById('toggleProductFiltersBtn');
  const panel = document.getElementById('productsFilterPanel');
  if (!btn || !panel) return;
  btn.addEventListener('click', () => {
    const open = panel.classList.toggle('is-open');
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
})();

document.querySelectorAll('.product-barcode').forEach((el) => {
  const sku = el.dataset.sku;
  if (!sku) return;
  try {
    JsBarcode(el, sku, { format: 'CODE128', width: 1.5, height: 44, displayValue: true, fontSize: 11, margin: 0 });
  } catch (e) {}
});

const modalEl = document.getElementById('barcodeModal');
const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
document.querySelectorAll('.btn-view-barcode').forEach((btn) => {
  btn.addEventListener('click', () => {
    const sku = btn.dataset.sku;
    if (!sku) return;
    document.getElementById('barcodeModalTitle').textContent = btn.dataset.name || 'Barcode';
    document.getElementById('barcodeModalSku').textContent = sku;
    try {
      JsBarcode('#barcodeModalSvg', sku, { format: 'CODE128', width: 2.2, height: 80, displayValue: true, fontSize: 16, margin: 10 });
    } catch (e) {}
    modal?.show();
  });
});
</script>
@endpush
