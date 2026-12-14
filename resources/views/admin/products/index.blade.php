@extends('layouts.admin')
@section('title', 'Products')
@section('page_icon', 'fa-solid fa-shoe-prints')
@section('page_title', 'Products')
@section('page_subtitle', 'Catalog with QR code and full details')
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
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importProductsModal">
                <i class="fa-solid fa-file-import me-1"></i> Import
            </button>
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

@if(session('import_errors') && count(session('import_errors')))
    <div class="panel mb-3" style="border-left: 4px solid #dc2626;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong><i class="fa-solid fa-triangle-exclamation me-1 text-danger"></i>Import log</strong>
            <span class="small text-muted">{{ count(session('import_errors')) }} item(s)</span>
        </div>
        <ul class="mb-0 small" style="max-height: 220px; overflow: auto; padding-left: 1.1rem;">
            @foreach(session('import_errors') as $importError)
                <li>{{ $importError }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $selectedBrand = $brandId > 0 ? $brands->firstWhere('id', $brandId) : null;
    $selectedMain = $selectedBrand
        ? ($selectedBrand->parent_id ? $brands->firstWhere('id', $selectedBrand->parent_id) : $selectedBrand)
        : null;
    $selectedSub = ($selectedBrand && $selectedBrand->parent_id) ? $selectedBrand : null;
@endphp
<div class="panel brand-picker mb-2" id="shopByBrand">
    <div class="brand-picker-head">
        <div class="brand-picker-title"><i class="fa-solid fa-building"></i> Brand
            @if($selectedMain)
                <span class="brand-inline-crumb">
                    <i class="fa-solid fa-chevron-right"></i>{{ $selectedMain->name }}
                    @if($selectedSub)<i class="fa-solid fa-chevron-right"></i>{{ $selectedSub->name }}@endif
                </span>
            @endif
        </div>
        @if($brandId > 0)
            <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => null])) }}" class="brand-clear-link">Clear</a>
        @endif
    </div>

    <div class="brand-chip-row" id="mainBrandChips">
        <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => null])) }}"
           class="brand-chip {{ $brandId === 0 ? 'is-active' : '' }}">All</a>
        @foreach($mainBrands as $main)
            @php $hasSubs = $main->children->isNotEmpty(); @endphp
            @if($hasSubs)
                <button type="button"
                    class="brand-chip brand-expand-btn {{ $expandedBrandId === (int) $main->id ? 'is-open is-active' : '' }}"
                    data-brand-id="{{ $main->id }}"
                    aria-expanded="{{ $expandedBrandId === (int) $main->id ? 'true' : 'false' }}">
                    {{ $main->name }}
                    <em>{{ $main->children->count() }}</em>
                    <i class="fa-solid fa-chevron-down brand-caret"></i>
                </button>
            @else
                <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => $main->id])) }}"
                   class="brand-chip {{ $brandId === (int) $main->id ? 'is-active' : '' }}">{{ $main->name }}</a>
            @endif
        @endforeach
    </div>

    @foreach($mainBrands as $main)
        @continue($main->children->isEmpty())
        <div class="brand-subpanel {{ $expandedBrandId === (int) $main->id ? 'is-open' : '' }}"
             data-parent-id="{{ $main->id }}"
             @if($expandedBrandId !== (int) $main->id) hidden @endif>
            <div class="brand-sub-row">
                <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => $main->id])) }}"
                   class="brand-subchip is-all {{ $brandId === (int) $main->id ? 'is-active' : '' }}">All {{ $main->name }}</a>
                @foreach($main->children as $sub)
                    <a href="{{ route('admin.products.index', $chipQuery(['brand_id' => $sub->id])) }}"
                       class="brand-subchip {{ $brandId === (int) $sub->id ? 'is-active' : '' }}">{{ $sub->name }}</a>
                @endforeach
            </div>
        </div>
    @endforeach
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
                        @php
                            $brandOption = $b->parent_id
                                ? (($b->parent?->name ?: 'Brand').' · '.$b->name)
                                : $b->name;
                        @endphp
                        <option value="{{ $b->id }}" @selected($brandId === (int) $b->id)>{{ $brandOption }}</option>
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

<form method="POST" action="{{ route('admin.products.bulk-status') }}" id="bulkProductsForm" class="d-none">@csrf</form>
    <div class="panel products-list-panel orders-table-panel">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2 bulk-products-bar">
            <span class="small text-muted" id="bulkSelectedCount">0 selected</span>
            <button type="submit" form="bulkProductsForm" name="action" value="activate" class="btn btn-sm btn-success" id="bulkActivateBtn" disabled>
                <i class="fa-solid fa-eye me-1"></i>Activate
            </button>
            <button type="submit" form="bulkProductsForm" name="action" value="deactivate" class="btn btn-sm btn-outline-secondary" id="bulkDeactivateBtn" disabled>
                <i class="fa-solid fa-eye-slash me-1"></i>Deactivate
            </button>
        </div>
        <div class="table-responsive orders-table-wrap">
            <table class="table table-hover align-middle mb-0 w-100" id="productsTable">
                <thead>
                    <tr>
                        <th style="width:36px">
                            <input type="checkbox" class="form-check-input" id="selectAllProducts" title="Select all">
                        </th>
                        <th>Image</th>
                        <th>Model / Article</th>
                        <th>QR code</th>
                        <th>Brand</th>
                        <th>Categories</th>
                        <th>Color</th>
                        <th>Price</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>
                            <input type="checkbox" class="form-check-input product-row-check" name="ids[]" value="{{ $product->id }}" form="bulkProductsForm">
                        </td>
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
                        <div class="qr-cell">
                            <canvas class="product-qr" data-sku="{{ $product->qrCodeValue() }}" width="64" height="64"></canvas>
                        </div>
                    </td>
                    <td class="small">
                        @php
                            $productBrandLabels = $product->brands->map(function ($b) {
                                return $b->parent_id
                                    ? (($b->parent?->name ?: 'Brand').' · '.$b->name)
                                    : $b->name;
                            })->filter()->unique()->values();
                        @endphp
                        {{ $productBrandLabels->join(', ') ?: ($product->brand ?: '—') }}
                    </td>
                    <td class="small">{{ $product->categories->pluck('name')->join(', ') ?: ($product->category?->name ?: '—') }}</td>
                    <td class="small">
                        @if($product->colorOptions->isEmpty())
                            —
                        @else
                            <div class="color-na-list">
                                @foreach($product->colorOptions as $color)
                                    @php
                                        $available = $product->isColorAvailable($color);
                                        $confirmMsg = $available
                                            ? 'Mark '.$color->name.' as NOT available for this product?'
                                            : 'Mark '.$color->name.' as available again for this product?';
                                    @endphp
                                    <button type="button"
                                        class="btn btn-sm color-na-chip {{ $available ? 'is-available' : 'is-na' }} btn-color-na"
                                        title="{{ $available ? 'Click to mark not available' : 'Click to mark available' }}"
                                        data-url="{{ route('admin.products.colors.availability', [$product, $color]) }}"
                                        data-msg="{{ $confirmMsg }}">
                                        {{ $color->name }}{{ $available ? '' : ' · NA' }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ \App\Support\Money::inr($product->price) }}</td>
                    <td>{{ $product->unit ?: 'Pairs' }}</td>
                    <td>
                        <form action="{{ route('admin.products.toggle', $product) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $product->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.products.show', $product) }}" class="btn btn-sm btn-outline-primary" title="View details"><i class="fa-solid fa-eye"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-info btn-view-qr"
                            title="View QR code"
                            data-sku="{{ $product->qrCodeValue() }}"
                            data-code="{{ $product->sku }}"
                            data-size="{{ $product->sizeOptions->pluck('name')->filter()->join(', ') }}">
                            <i class="fa-solid fa-qrcode"></i>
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

{{-- Color availability confirm --}}
<div class="modal fade" id="colorNaConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="colorNaConfirmMsg">Update color availability?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="colorNaConfirmBtn">Yes, update</button>
            </div>
        </div>
    </div>
</div>
<form id="colorNaConfirmForm" method="POST" class="d-none">@csrf</form>

{{-- QR modal --}}
<div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-qrcode me-2 text-primary"></i><span id="qrModalTitle">QR code</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <canvas id="qrModalCanvas" width="220" height="220"></canvas>
                <div class="fw-bold mt-3" id="qrModalLine"></div>
                <div class="text-muted small mt-1" id="qrModalSize" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="qrDownloadBtn"><i class="fa-solid fa-download me-1"></i>Download</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
            </div>
        </div>
    </div>
</div>

{{-- Import modal --}}
<div class="modal fade" id="importProductsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-file-import me-2 text-primary"></i>Import products</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.products.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100 bg-light">
                                <div class="fw-semibold mb-2"><i class="fa-solid fa-list-ol me-1 text-primary"></i>3 easy steps</div>
                                <ol class="small mb-3 ps-3">
                                    <li class="mb-1">Download sample CSV and open in Excel.</li>
                                    <li class="mb-1">Add product rows. Keep header names same.</li>
                                    <li class="mb-1">Put photos in <code>public/uploads/import-images/</code>, then upload CSV.</li>
                                </ol>
                                <a href="{{ route('admin.products.import.sample') }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="fa-solid fa-download me-1"></i>Download sample CSV
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="fw-semibold mb-2"><i class="fa-solid fa-image me-1 text-primary"></i>Product images</div>
                                <p class="small text-muted mb-2">Folder: <code>public/uploads/import-images/</code></p>
                                <div class="small mb-2">
                                    <div class="fw-semibold">Option A — by model + color</div>
                                    <code>Model_Color.jpg</code> = primary<br>
                                    <code>Model_Color_2.jpg</code> = other image
                                </div>
                                <div class="small mb-2">
                                    <div class="fw-semibold">Option B — by SKU</div>
                                    <code>SKU.jpg</code>, <code>SKU_2.jpg</code>
                                </div>
                                <div class="small">
                                    <div class="fw-semibold">Option C — CSV columns</div>
                                    <code>primary_image</code> + <code>other_images</code> (comma-separated filenames)
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive my-3">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-light">
                                <tr><th>Column</th><th>Required</th><th>Details</th></tr>
                            </thead>
                            <tbody>
                                <tr><td><code>model_article</code></td><td>Yes</td><td>Model / article name (same model_article + size updates existing)</td></tr>
                                <tr><td><code>sku</code></td><td>No</td><td>Blank → auto SKU with colors + size + MRP</td></tr>
                                <tr><td><code>price</code></td><td>Yes</td><td>Main price (fallback for all colors)</td></tr>
                                <tr><td><code>colors</code></td><td>No</td><td>Comma-separated colors</td></tr>
                                <tr><td><code>color_prices</code></td><td>No</td><td><code>Black:899,White:850</code> — blank colors get main <code>price</code></td></tr>
                                <tr><td><code>color_images</code></td><td>No</td><td><code>Black:file.jpg,White:file2.jpg</code> from import folder</td></tr>
                                <tr><td><code>sizes</code></td><td>No</td><td>Prefer one size per row for size-wise products</td></tr>
                                <tr><td><code>primary_image</code> / <code>other_images</code></td><td>No</td><td>Main gallery filenames</td></tr>
                                <tr><td><code>brand</code> / <code>category</code></td><td>No</td><td>Created if missing</td></tr>
                                <tr><td><code>is_active</code></td><td>No</td><td>1 = active, 0 = hidden</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <label class="form-label">Upload CSV file</label>
                    <input type="file" name="file" class="form-control" accept=".csv,text/csv,.txt" required>
                    <div class="form-text">Save Excel as CSV UTF-8 before upload. Matching SKU updates; new SKU creates.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary"><i class="fa-solid fa-upload me-1"></i>Import now</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.products-list-panel { width: 100%; max-width: none; padding: 1rem; }
.products-list-panel .table { width: 100% !important; }
.qr-cell { min-width: 72px; }
.qr-cell canvas { width: 64px; height: 64px; }
.color-na-list { display: flex; flex-wrap: wrap; gap: 4px; max-width: 220px; }
.color-na-chip {
  border-radius: 999px !important;
  padding: 0.15rem 0.5rem !important;
  font-size: 0.72rem !important;
  font-weight: 700 !important;
  line-height: 1.2 !important;
  border: 1px solid #dbe7ff !important;
}
.color-na-chip.is-available {
  background: #eef4ff !important;
  color: #0f2a5c !important;
}
.color-na-chip.is-na {
  background: #fef2f2 !important;
  color: #b91c1c !important;
  border-color: #fecaca !important;
  text-decoration: line-through;
}
@media print {
  body * { visibility: hidden !important; }
  #qrModal, #qrModal * { visibility: visible !important; }
  #qrModal { position: absolute; left: 0; top: 0; width: 100%; }
  .modal-footer, .btn-close, .modal-header .btn-close { display: none !important; }
}
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
initDataTable('#productsTable', {
  scrollX: true,
  autoWidth: false,
  columnDefs: [{ orderable: false, targets: [0, 1, 3, -1] }],
  lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
});

(() => {
  const root = document.getElementById('shopByBrand');
  if (!root) return;
  const buttons = [...root.querySelectorAll('.brand-expand-btn')];
  const panels = [...root.querySelectorAll('.brand-subpanel')];

  const openPanel = (brandId) => {
    buttons.forEach((btn) => {
      const open = String(btn.dataset.brandId) === String(brandId);
      btn.classList.toggle('is-open', open);
      btn.classList.toggle('is-active', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    panels.forEach((panel) => {
      const open = String(panel.dataset.parentId) === String(brandId);
      panel.classList.toggle('is-open', open);
      panel.hidden = !open;
      if (open) {
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    });
  };

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.brandId;
      const alreadyOpen = btn.classList.contains('is-open');
      if (alreadyOpen) {
        openPanel(null);
        return;
      }
      openPanel(id);
    });
  });
})();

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

(() => {
  const form = document.getElementById('bulkProductsForm');
  const selectAll = document.getElementById('selectAllProducts');
  const countEl = document.getElementById('bulkSelectedCount');
  const activateBtn = document.getElementById('bulkActivateBtn');
  const deactivateBtn = document.getElementById('bulkDeactivateBtn');
  const checksIn = () => [...document.querySelectorAll('.product-row-check')];
  if (!form) return;

  const sync = () => {
    const checks = checksIn();
    const selected = checks.filter((c) => c.checked);
    countEl.textContent = selected.length + ' selected';
    activateBtn.disabled = selected.length === 0;
    deactivateBtn.disabled = selected.length === 0;
    if (selectAll) {
      selectAll.checked = checks.length > 0 && selected.length === checks.length;
      selectAll.indeterminate = selected.length > 0 && selected.length < checks.length;
    }
  };

  selectAll?.addEventListener('change', () => {
    checksIn().forEach((c) => { c.checked = selectAll.checked; });
    sync();
  });
  document.getElementById('productsTable')?.addEventListener('change', (e) => {
    if (e.target.classList.contains('product-row-check')) sync();
  });
  form.addEventListener('submit', (e) => {
    if (!checksIn().some((c) => c.checked)) {
      e.preventDefault();
      alert('Select at least one product.');
    }
  });
  sync();
})();

function drawQr(canvas, sku, size) {
  if (!canvas || !sku || typeof QRCode === 'undefined') return;
  QRCode.toCanvas(canvas, sku, { width: size, margin: size > 100 ? 2 : 1, errorCorrectionLevel: 'M' }, (err) => {
    if (err) console.error('QR render failed', err);
  });
}

function renderProductQrs() {
  document.querySelectorAll('.product-qr').forEach((el) => drawQr(el, el.dataset.sku, 64));
}
renderProductQrs();

const modalEl = document.getElementById('qrModal');
const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
document.querySelectorAll('.btn-view-qr').forEach((btn) => {
  btn.addEventListener('click', () => {
    const value = (btn.dataset.sku || '').trim();
    if (!value) return;
    document.getElementById('qrModalTitle').textContent = 'QR code';
    const code = (btn.dataset.code || '').trim();
    const size = (btn.dataset.size || '').trim();
    document.getElementById('qrModalLine').textContent = code || 'Auto QR (no SKU)';
    const sizeEl = document.getElementById('qrModalSize');
    if (sizeEl) {
      if (size) {
        sizeEl.textContent = 'Size ' + size;
        sizeEl.hidden = false;
      } else {
        sizeEl.textContent = '';
        sizeEl.hidden = true;
      }
    }
    drawQr(document.getElementById('qrModalCanvas'), value, 220);
    modal?.show();
  });
});

document.getElementById('qrDownloadBtn')?.addEventListener('click', () => {
  const canvas = document.getElementById('qrModalCanvas');
  if (!canvas) return;
  const code = (document.getElementById('qrModalLine')?.textContent || 'qrcode').trim();
  const size = (document.getElementById('qrModalSize')?.textContent || '').trim();
  const link = document.createElement('a');
  link.href = canvas.toDataURL('image/png');
  const safe = [code, size].filter(Boolean).join('-').replace(/[^\w.-]+/g, '_').slice(0, 60) || 'qrcode';
  link.download = safe + '.png';
  link.click();
});

(() => {
  const confirmEl = document.getElementById('colorNaConfirmModal');
  const confirmForm = document.getElementById('colorNaConfirmForm');
  const confirmMsg = document.getElementById('colorNaConfirmMsg');
  const confirmBtn = document.getElementById('colorNaConfirmBtn');
  if (!confirmEl || !confirmForm || !confirmMsg || !confirmBtn) return;
  const confirmModal = new bootstrap.Modal(confirmEl);

  document.getElementById('productsTable')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-color-na');
    if (!btn) return;
    const url = (btn.dataset.url || '').trim();
    if (!url) return;
    confirmForm.action = url;
    confirmMsg.textContent = btn.dataset.msg || 'Update color availability for this product?';
    confirmModal.show();
  });

  confirmBtn.addEventListener('click', () => {
    if (!confirmForm.action) return;
    confirmModal.hide();
    confirmForm.submit();
  });
})();
</script>
@endpush
