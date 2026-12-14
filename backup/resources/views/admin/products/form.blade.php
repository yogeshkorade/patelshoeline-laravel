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
                        <label class="form-label">SKU / Barcode</label>
                        <input type="text" name="sku" id="productSku" class="form-control" value="{{ old('sku', $product->sku) }}" placeholder="Used for scanning">
                        <div class="mt-2 text-center {{ old('sku', $product->sku) ? '' : 'd-none' }}" id="skuBarcodeWrap">
                            <svg id="adminProductBarcode"></svg>
                            <div class="help-text">Print / scan this code on Scan Order</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price *</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="{{ old('price', $product->price) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sale price</label>
                        <input type="number" step="0.01" name="sale_price" class="form-control" value="{{ old('sale_price', $product->sale_price) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stock *</label>
                        <input type="number" name="stock" class="form-control" value="{{ old('stock', $product->stock ?? 0) }}" required>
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
                    @include('admin.products.partials.chip-select', ['title' => 'Brand / Company', 'name' => 'brands', 'type' => 'brands', 'items' => $brands, 'selected' => old('brands', $product->brands->pluck('id')->all())])
                </div>
            </div>

            <div class="panel form-wide mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-palette"></i> Variants</h2></div>
                <div class="row g-3">
                    @include('admin.products.partials.chip-select', ['title' => 'Colors', 'name' => 'colors', 'type' => 'colors', 'items' => $colors, 'selected' => old('colors', $product->colorOptions->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Sizes', 'name' => 'sizes', 'type' => 'sizes', 'items' => $sizes, 'selected' => old('sizes', $product->sizeOptions->pluck('id')->all())])
                    @include('admin.products.partials.chip-select', ['title' => 'Other', 'name' => 'others', 'type' => 'others', 'items' => $others, 'selected' => old('others', $product->otherOptions->pluck('id')->all())])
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
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
(function(){
  const sku = document.getElementById('productSku');
  const wrap = document.getElementById('skuBarcodeWrap');
  const svg = document.getElementById('adminProductBarcode');
  function draw(){
    const val = (sku?.value || '').trim();
    if (!val || !svg) { wrap?.classList.add('d-none'); return; }
    wrap?.classList.remove('d-none');
    try { JsBarcode(svg, val, { format:'CODE128', width:2, height:48, displayValue:true, fontSize:12, margin:4 }); } catch(e) {}
  }
  sku?.addEventListener('input', draw);
  draw();
})();

document.querySelectorAll('[data-quick-add]').forEach((wrap) => {
  const type = wrap.dataset.quickAdd;
  const input = wrap.querySelector('.quick-add-input');
  const btn = wrap.querySelector('.quick-add-btn');
  const box = wrap.querySelector('.chip-box');
  const name = wrap.dataset.inputName;

  btn?.addEventListener('click', async () => {
    const value = (input?.value || '').trim();
    if (!value) return;
    btn.disabled = true;
    try {
      const res = await fetch(`{{ url('/admin/options') }}/${type}/quick-add`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          'Accept': 'application/json',
        },
        body: JSON.stringify({ name: value }),
      });
      const data = await res.json();
      if (data.ok && data.item) {
        const id = `chip_${name}_${data.item.id}`;
        if (!document.getElementById(id)) {
          const label = document.createElement('label');
          label.className = 'chip';
          label.innerHTML = `<input type="checkbox" name="${name}[]" value="${data.item.id}" id="${id}" checked> <span>${data.item.name}</span>`;
          box.appendChild(label);
        } else {
          document.getElementById(id).checked = true;
        }
        input.value = '';
      }
    } catch (e) {}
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
