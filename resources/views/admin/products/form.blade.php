@extends('layouts.admin')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('page_icon', 'fa-solid fa-shoe-prints')
@section('page_title', $product->exists ? 'Edit Product' : 'Add Product')
@section('page_subtitle', 'Fast flexible product entry')

@section('content')
<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="product-form">
    @csrf
    @if($product->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel form-wide mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-tag"></i> Basic details</h2></div>
                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label">Model / Article *</label>
                        <input type="text" name="model_article" class="form-control" value="{{ old('model_article', $product->model_article ?? $product->name) }}" required placeholder="e.g. PSL-Runner-X">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SKU / QR code</label>
                        <input type="text" name="sku" id="productSku" class="form-control" value="{{ old('sku', $product->sku) }}" placeholder="Optional · blank uses auto QR">
                        <input type="hidden" id="productArticle" value="{{ old('model_article', $product->model_article ?: $product->name) }}">
                        <input type="hidden" id="productPrice" value="{{ old('price', $product->price) }}">
                        <div class="mt-2 text-center" id="skuQrWrap">
                            <canvas id="adminProductQr" width="140" height="140"></canvas>
                            <div class="small text-muted mt-1" id="skuQrHint"></div>
                            <div class="help-text mt-1">Print / scan this QR on Scan Order</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price *</label>
                        <input type="number" step="0.01" name="price" id="productMainPrice" class="form-control" value="{{ old('price', $product->price) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sale price</label>
                        <input type="number" step="0.01" name="sale_price" class="form-control" value="{{ old('sale_price', $product->sale_price) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unit</label>
                        <input type="text" name="unit" class="form-control" value="{{ old('unit', $product->unit ?? 'Pairs') }}" placeholder="Pairs">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="panel form-wide mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Classification</h2></div>
                <div class="row g-3">
                    @include('admin.products.partials.chip-select', ['title' => 'Categories', 'name' => 'categories', 'type' => 'categories', 'items' => $categories, 'selected' => old('categories', $product->categories->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Gender', 'name' => 'genders', 'type' => 'genders', 'items' => $genders, 'selected' => old('genders', $product->genders->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Styles', 'name' => 'styles', 'type' => 'styles', 'items' => $styles, 'selected' => old('styles', $product->styles->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Brand / Company', 'name' => 'brands', 'type' => 'brands', 'items' => $brands, 'mainBrands' => $mainBrands ?? collect(), 'selected' => old('brands', $product->brands->pluck('id')->all())])
                </div>
            </div>

            <div class="panel form-wide mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-palette"></i> Variants</h2></div>
                <p class="help-text mb-2 px-1">Tip: for size-wise pricing/SKU use <strong>one size per product</strong> with multiple colors. Keep multiple sizes on one product only when price/images are the same for all.</p>
                <div class="row g-3">
                    @include('admin.products.partials.chip-select', [
                        'title' => 'Colors',
                        'name' => 'colors',
                        'type' => 'colors',
                        'items' => $colors,
                        'selected' => old('colors', $product->colorOptions->pluck('id')->all()),
                        'unavailable' => old('unavailable_colors', $product->colorOptions->filter(fn ($c) => ! $product->isColorAvailable($c))->pluck('id')->all()),
                    ])
                    @include('admin.products.partials.chip-select', ['title' => 'Sizes', 'name' => 'sizes', 'type' => 'sizes', 'items' => $sizes, 'selected' => old('sizes', $product->sizeOptions->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Other', 'name' => 'others', 'type' => 'others', 'items' => $others, 'selected' => old('others', $product->otherOptions->pluck('id')->all())])
                </div>

                <div class="color-detail-panel mt-3" id="colorDetailPanel">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <strong><i class="fa-solid fa-swatchbook me-1"></i>Color price &amp; image</strong>
                        <span class="small text-muted">Auto-fills from main price · change only if needed</span>
                    </div>
                    <div class="color-detail-list">
                        @foreach($colors as $color)
                            @php
                                $attached = $product->exists ? $product->colorOptions->firstWhere('id', $color->id) : null;
                                $defaultMain = old('price', $product->price);
                                $oldPrice = old('color_prices.'.$color->id, $attached?->pivot?->price ?? $defaultMain);
                                $imgPath = $attached?->pivot?->image_path;
                                $imgUrl = $imgPath ? \App\Support\MediaUrl::to($imgPath) : null;
                                $isCustom = $attached && $attached->pivot?->price !== null
                                    && (float) $attached->pivot->price !== (float) ($product->price ?? 0);
                            @endphp
                            <div class="color-detail-row" data-color-id="{{ $color->id }}" hidden>
                                <div class="color-detail-name">{{ $color->name }}</div>
                                <div class="color-detail-fields">
                                    <div>
                                        <label class="form-label small mb-0">Price</label>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm color-price-input"
                                               name="color_prices[{{ $color->id }}]"
                                               value="{{ $oldPrice }}"
                                               data-custom="{{ $isCustom || old('color_prices.'.$color->id) !== null ? '1' : '0' }}"
                                               placeholder="Main price">
                                    </div>
                                    <div>
                                        <label class="form-label small mb-0">Color image</label>
                                        <input type="file" class="form-control form-control-sm" name="color_images[{{ $color->id }}]" accept="image/*">
                                    </div>
                                    @if($imgUrl)
                                        <div class="color-detail-preview">
                                            <img src="{{ $imgUrl }}" alt="{{ $color->name }}">
                                            <label class="small mb-0">
                                                <input type="checkbox" name="remove_color_images[]" value="{{ $color->id }}"> Remove
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="small text-muted mb-0 mt-2" id="colorDetailEmpty">Select colors above to set per-color price or image.</p>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-images"></i> Images</h2></div>
                <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                <p class="help-text">Multiple images · auto compressed to small JPEG on upload</p>
                @if($product->exists && $product->images->count())
                    <div class="media-grid mt-2">
                        @foreach($product->images as $media)
                            <label class="media-thumb">
                                <img src="{{ $media->url }}" alt="">
                                <span><input type="checkbox" name="remove_media[]" value="{{ $media->id }}"> Remove</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-video"></i> Video</h2></div>
                <label class="form-label">Upload video</label>
                <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/quicktime">
                <p class="help-text">Compressed to small MP4 when FFmpeg is available on server</p>
                <label class="form-label mt-2">Or video URL</label>
                <input type="url" name="video_url" class="form-control" value="{{ old('video_url', $product->video_url) }}" placeholder="https://...">
                @if($product->exists && $product->videos->count())
                    <div class="mt-2 small">
                        @foreach($product->videos as $media)
                            <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-1">
                                <a href="{{ $media->url }}" target="_blank">{{ $media->original_name ?: 'Video' }}</a>
                                <label class="small mb-0"><input type="checkbox" name="remove_media[]" value="{{ $media->id }}"> Remove</label>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-toggle-on"></i> Status</h2></div>
                <input type="hidden" name="is_active" value="0">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $product->is_active ?? true))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
                <input type="hidden" name="is_featured" value="0">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $product->is_featured))>
                    <label class="form-check-label" for="is_featured">Featured</label>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk me-1"></i>{{ $product->exists ? 'Update product' : 'Save product' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function(){
  const sku = document.getElementById('productSku');
  const article = document.getElementById('productArticle');
  const price = document.getElementById('productPrice');
  const articleInput = document.querySelector('input[name="model_article"]');
  const priceInput = document.getElementById('productMainPrice') || document.querySelector('input[name="price"]');
  const wrap = document.getElementById('skuQrWrap');
  const hint = document.getElementById('skuQrHint');
  const canvas = document.getElementById('adminProductQr');
  function selectedChipLabels(inputName) {
    return [...document.querySelectorAll(`input[name="${inputName}[]"].chip-select:checked`)]
      .map((el) => (el.closest('.chip')?.querySelector('span')?.textContent || '').trim())
      .filter(Boolean);
  }
  function autoValue(){
    const name = (articleInput?.value || article?.value || 'Product').trim() || 'Product';
    const mrp = Math.round(Number(priceInput?.value || price?.value || 0) || 0);
    const colors = selectedChipLabels('colors').join(',');
    const sizes = selectedChipLabels('sizes').join(',');
    const parts = [name];
    if (colors) parts.push(colors);
    if (sizes) parts.push(sizes);
    parts.push(`MRP ${mrp}`);
    return parts.join('-');
  }
  function draw(){
    const val = (sku?.value || '').trim() || autoValue();
    if (!val || !canvas || typeof QRCode === 'undefined') { wrap?.classList.add('d-none'); return; }
    wrap?.classList.remove('d-none');
    if (hint) hint.textContent = (sku?.value || '').trim() ? 'SKU QR' : 'Auto QR (no SKU)';
    QRCode.toCanvas(canvas, val, { width: 140, margin: 1, errorCorrectionLevel: 'M' }, (err) => {
      if (err) console.error('QR render failed', err);
    });
  }
  sku?.addEventListener('input', draw);
  articleInput?.addEventListener('input', draw);
  priceInput?.addEventListener('input', draw);
  document.addEventListener('change', (e) => {
    if (e.target?.matches?.('input[name="colors[]"], input[name="sizes[]"]')) draw();
  });
  draw();
})();

(() => {
  const empty = document.getElementById('colorDetailEmpty');
  const list = document.querySelector('.color-detail-list');
  const mainPriceInput = document.getElementById('productMainPrice') || document.querySelector('input[name="price"]');

  function mainPriceValue() {
    const n = Number(mainPriceInput?.value || 0);
    return Number.isFinite(n) ? n : 0;
  }

  function bindColorPriceInput(input) {
    if (!input || input.dataset.bound === '1') return;
    input.dataset.bound = '1';
    input.addEventListener('input', () => {
      input.dataset.custom = '1';
    });
  }

  function fillColorPriceFromMain(input, { force = false } = {}) {
    if (!input) return;
    bindColorPriceInput(input);
    if (!force && input.dataset.custom === '1') return;
    input.value = mainPriceValue();
    input.dataset.custom = '0';
  }

  function ensureColorDetailRow(id, label) {
    if (!list || document.querySelector(`.color-detail-row[data-color-id="${id}"]`)) return;
    const row = document.createElement('div');
    row.className = 'color-detail-row';
    row.dataset.colorId = String(id);
    row.hidden = true;
    row.innerHTML = `<div class="color-detail-name"></div>
      <div class="color-detail-fields">
        <div>
          <label class="form-label small mb-0">Price</label>
          <input type="number" step="0.01" min="0" class="form-control form-control-sm color-price-input" name="color_prices[${id}]" data-custom="0" placeholder="Main price">
        </div>
        <div>
          <label class="form-label small mb-0">Color image</label>
          <input type="file" class="form-control form-control-sm" name="color_images[${id}]" accept="image/*">
        </div>
      </div>`;
    row.querySelector('.color-detail-name').textContent = label || ('Color #' + id);
    list.appendChild(row);
    fillColorPriceFromMain(row.querySelector('.color-price-input'), { force: true });
  }
  window.__ensureColorDetailRow = ensureColorDetailRow;

  const syncColorDetails = () => {
    const selected = [...document.querySelectorAll('input[name="colors[]"].chip-select:checked')];
    selected.forEach((el) => {
      const label = el.closest('.chip')?.querySelector('span')?.textContent?.trim() || '';
      ensureColorDetailRow(el.value, label);
    });
    const selectedIds = new Set(selected.map((el) => String(el.value)));
    let shown = 0;
    document.querySelectorAll('.color-detail-row').forEach((row) => {
      const on = selectedIds.has(String(row.dataset.colorId));
      row.hidden = !on;
      if (on) {
        shown += 1;
        fillColorPriceFromMain(row.querySelector('.color-price-input'));
      }
    });
    if (empty) empty.hidden = shown > 0;
  };

  document.querySelectorAll('.color-price-input').forEach((input) => bindColorPriceInput(input));
  mainPriceInput?.addEventListener('input', () => {
    document.querySelectorAll('.color-detail-row:not([hidden]) .color-price-input').forEach((input) => {
      fillColorPriceFromMain(input);
    });
  });
  document.addEventListener('change', (e) => {
    if (e.target?.matches?.('input[name="colors[]"].chip-select, input[name="unavailable_colors[]"]')) {
      syncColorDetails();
    }
  });
  syncColorDetails();
})();

document.querySelectorAll('[data-quick-add]').forEach((wrap) => {
  const type = wrap.dataset.quickAdd;
  const input = wrap.querySelector('.quick-add-input');
  const btn = wrap.querySelector('.quick-add-btn');
  const box = wrap.querySelector('.chip-box');
  const name = wrap.dataset.inputName;
  const search = wrap.querySelector('.chip-search-input');
  const empty = wrap.querySelector('.chip-empty');
  const countEl = wrap.querySelector('.chip-count');
  const isBrand = wrap.hasAttribute('data-brand-field');
  const hasColorAvailability = wrap.hasAttribute('data-color-availability');
  const parentSelect = wrap.querySelector('.brand-parent-select');
  const kindRadios = wrap.querySelectorAll('.brand-kind');

  function visibleChips() {
    return [...wrap.querySelectorAll('.chip')].filter((chip) => chip.style.display !== 'none');
  }

  function syncColorChip(chip) {
    if (!hasColorAvailability || !chip) return;
    const select = chip.querySelector('.chip-select');
    const na = chip.querySelector('input[name="unavailable_colors[]"]');
    if (na && na.checked && select && !select.checked) select.checked = true;
    if (select && !select.checked && na) na.checked = false;
    chip.classList.toggle('is-unavailable', !!(na && na.checked));
  }

  function updateCount() {
    if (!countEl) return;
    const total = wrap.querySelectorAll('.chip').length;
    const shown = visibleChips().length;
    const selected = wrap.querySelectorAll('.chip-select:checked').length;
    const unavailable = hasColorAvailability
      ? wrap.querySelectorAll('input[name="unavailable_colors[]"]:checked').length
      : 0;
    countEl.textContent = unavailable
      ? `${selected} selected · ${unavailable} NA · ${shown}/${total}`
      : `${selected} selected · ${shown}/${total}`;
  }

  function filterChips() {
    const q = (search?.value || '').trim().toLowerCase();
    let shown = 0;
    wrap.querySelectorAll('.chip').forEach((chip) => {
      const text = chip.getAttribute('data-chip-text') || chip.textContent.toLowerCase();
      const match = !q || text.includes(q);
      chip.style.display = match ? '' : 'none';
      if (match) shown += 1;
    });
    if (empty) empty.hidden = shown > 0;
    updateCount();
  }

  function syncBrandKind() {
    if (!isBrand || !parentSelect) return;
    const kind = wrap.querySelector('.brand-kind:checked')?.value || 'main';
    parentSelect.disabled = kind !== 'sub';
    if (kind !== 'sub') parentSelect.value = '';
  }

  kindRadios.forEach((radio) => radio.addEventListener('change', syncBrandKind));
  syncBrandKind();
  search?.addEventListener('input', filterChips);
  wrap.addEventListener('change', (e) => {
    if (!e.target.matches('input[type="checkbox"]')) return;
    syncColorChip(e.target.closest('.chip'));
    updateCount();
  });
  wrap.querySelectorAll('.chip').forEach(syncColorChip);
  filterChips();

  btn?.addEventListener('click', async () => {
    const value = (input?.value || '').trim();
    if (!value) return;

    const payload = { name: value };
    if (isBrand) {
      const kind = wrap.querySelector('.brand-kind:checked')?.value || 'main';
      payload.brand_kind = kind;
      if (kind === 'sub') {
        const parentId = parentSelect?.value || '';
        if (!parentId) {
          alert('Select a main brand for the sub brand.');
          return;
        }
        payload.parent_id = Number(parentId);
      }
    }

    btn.disabled = true;
    try {
      const res = await fetch(`{{ url('/admin/options') }}/${type}/quick-add`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!data.ok) {
        alert(data.message || 'Could not add option.');
      } else if (data.item) {
        const id = `chip_${name}_${data.item.id}`;
        const labelText = data.item.label || data.item.name;
        if (!document.getElementById(id)) {
          const chip = document.createElement(hasColorAvailability ? 'div' : 'label');
          chip.className = 'chip';
          chip.setAttribute('data-chip-text', String(labelText).toLowerCase());
          if (hasColorAvailability) {
            chip.innerHTML = `<label class="chip-main" for="${id}"><input type="checkbox" class="chip-select" name="${name}[]" value="${data.item.id}" id="${id}" checked> <span></span></label><label class="chip-na" title="Mark color not available"><input type="checkbox" name="unavailable_colors[]" value="${data.item.id}"><em>NA</em></label>`;
            chip.querySelector('.chip-main span').textContent = labelText;
          } else {
            chip.setAttribute('for', id);
            chip.innerHTML = `<input type="checkbox" class="chip-select" name="${name}[]" value="${data.item.id}" id="${id}" checked> <span></span>`;
            chip.querySelector('span').textContent = labelText;
          }
          const emptyNode = box.querySelector('.chip-empty');
          if (emptyNode) box.insertBefore(chip, emptyNode);
          else box.appendChild(chip);
          syncColorChip(chip);
          if (hasColorAvailability && window.__ensureColorDetailRow) {
            window.__ensureColorDetailRow(data.item.id, labelText);
          }
          if (isBrand && !data.item.parent_id && parentSelect && ![...parentSelect.options].some((o) => o.value === String(data.item.id))) {
            const opt = document.createElement('option');
            opt.value = data.item.id;
            opt.textContent = data.item.name;
            parentSelect.appendChild(opt);
          }
        } else {
          document.getElementById(id).checked = true;
          syncColorChip(document.getElementById(id)?.closest('.chip'));
        }
        input.value = '';
        if (search) search.value = '';
        filterChips();
      }
    } catch (e) {
      alert('Could not add option.');
    }
    btn.disabled = false;
  });

  input?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      btn.click();
    }
  });
});
</script>
@endpush

@push('styles')
<style>
.color-detail-panel {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: .85rem 1rem;
  background: #f8fafc;
}
.color-detail-row {
  display: grid;
  grid-template-columns: 110px 1fr;
  gap: .75rem;
  align-items: start;
  padding: .65rem 0;
  border-top: 1px solid #e5e7eb;
}
.color-detail-row:first-child { border-top: 0; padding-top: 0; }
.color-detail-name { font-weight: 800; color: #0f2a5c; padding-top: 1.35rem; }
.color-detail-fields {
  display: grid;
  grid-template-columns: minmax(110px, 140px) minmax(160px, 1fr) auto;
  gap: .65rem;
  align-items: end;
}
.color-detail-preview { display: flex; align-items: center; gap: .5rem; }
.color-detail-preview img {
  width: 48px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb;
}
@media (max-width: 768px) {
  .color-detail-row { grid-template-columns: 1fr; }
  .color-detail-name { padding-top: 0; }
  .color-detail-fields { grid-template-columns: 1fr; }
}
</style>
@endpush
