@extends('layouts.frontend')
@section('title', $product->model_article ?: $product->name)
@section('content')
@php
    $sizes = $product->sizeOptions->pluck('name')->filter()->values();
    $colors = $product->availableColorNames();
    $unavailableColors = $product->unavailableColorNames();
    $allColors = $colors->concat($unavailableColors)->values();
    $others = $product->relationLoaded('otherOptions')
        ? $product->otherOptions->pluck('name')->filter()->values()
        : collect();
    $canOrder = ! auth()->check() || (auth()->user()->role === 'customer');
    $unit = $product->unit ?? 'Pairs';
@endphp
@php
    $galleryProduct = $product->images->map(fn ($img) => $img->url)->filter()->values();
    if ($galleryProduct->isEmpty() && $product->primary_image_url) {
        $galleryProduct = collect([$product->primary_image_url]);
    }
    $galleryByColor = $product->colorOptions->mapWithKeys(function ($c) use ($product) {
        $url = $product->imageUrlForColor($c->name);

        return [$c->name => $url ? [$url] : []];
    });
    // Default slider: product images + all colour images.
    $galleryAll = $galleryProduct
        ->concat($galleryByColor->flatten(1))
        ->filter()
        ->unique()
        ->values();
@endphp
<section class="section"><div class="container grid-2">
    <div class="panel">
        <div class="product-slider" id="productImageSlider"
             data-all='@json($galleryAll)'
             data-by-color='@json($galleryByColor)'>
            <div class="product-slider-stage">
                @if($galleryAll->isNotEmpty())
                    <img id="frontProductMainImg" src="{{ $galleryAll->first() }}" alt="" class="product-slider-img">
                @else
                    <div class="product-placeholder lg" id="frontProductPlaceholder" style="width:100%;height:100%"><i class="fa-solid fa-shoe-prints"></i></div>
                    <img id="frontProductMainImg" src="" alt="" class="product-slider-img" hidden>
                @endif
                <button type="button" class="product-slider-nav prev" id="sliderPrev" aria-label="Previous image" hidden><i class="fa-solid fa-chevron-left"></i></button>
                <button type="button" class="product-slider-nav next" id="sliderNext" aria-label="Next image" hidden><i class="fa-solid fa-chevron-right"></i></button>
                <div class="product-slider-count" id="sliderCount" hidden></div>
            </div>
            <div class="front-product-thumbs" id="frontProductThumbs"></div>
            <div class="product-slider-hint small text-muted mt-2" id="sliderHint">All images</div>
        </div>
    </div>
    <div class="panel">
        @php
            $showBrand = $product->brands->pluck('name')->filter()->join(', ')
                ?: \App\Support\CatalogProduct::realBrandLabel($product->brand);
        @endphp
        @if($showBrand !== '')
            <div class="badge">{{ $showBrand }}</div>
        @endif
        <h1 style="margin:.5rem 0">{{ $product->model_article ?: $product->name }}</h1>
        <div class="product-oneline" style="font-size:1.15rem;margin-bottom:.6rem">
            <span>{{ \App\Support\PlainText::line($product->styles->pluck('name')->join(', ') ?: ($product->style ?: ''), 'Style') }} | {{ \App\Support\PlainText::line($sizes->join(', '), 'Sizes') }}</span>
            <strong id="frontProductPrice">{{ \App\Support\Money::inr($product->sale_price ?: $product->price) }} / pair</strong>
        </div>
        <p>{{ $product->description ?: 'Quality footwear for retail and shop partners.' }}</p>

        <div class="detail-grid">
            <div class="detail-row"><span>SKU</span><strong>{{ $product->sku ?: '-' }}</strong></div>
            <div class="detail-row"><span>Brand</span><strong>{{ $product->brands->pluck('name')->join(', ') ?: ($product->brand ?: '-') }}</strong></div>
            <div class="detail-row"><span>Categories</span><strong>{{ $product->categories->pluck('name')->join(', ') ?: '-' }}</strong></div>
            <div class="detail-row"><span>Gender</span><strong>{{ $product->genders->pluck('name')->join(', ') ?: ($product->gender ?: '-') }}</strong></div>
            <div class="detail-row"><span>Styles</span><strong>{{ \App\Support\PlainText::line($product->styles->pluck('name')->join(', ') ?: ($product->style ?: '')) }}</strong></div>
            <div class="detail-row"><span>Unit</span><strong>{{ $unit }}</strong></div>
        </div>

        <div class="spec-block">
            <div class="spec-label">Sizes</div>
            @if($sizes->isNotEmpty())
                <p class="product-oneline"><span>{{ $sizes->map(fn ($size) => \App\Support\PlainText::line($size, ''))->filter(fn ($size) => $size !== '' && $size !== '-')->implode(', ') }}</span></p>
            @else
                <p class="spec-empty">No sizes listed</p>
            @endif
        </div>

        <div class="spec-block">
            <div class="spec-label">Colours <span style="font-weight:600;text-transform:none;letter-spacing:0;color:#94a3b8">(tap to view images)</span></div>
            @if($allColors->isNotEmpty())
                <div class="spec-chips" id="galleryColorChips">
                    <button type="button" class="spec-chip is-gallery-on" data-gallery-color="">All</button>
                    @foreach($colors as $color)
                        <button type="button" class="spec-chip" data-gallery-color="{{ $color }}">{{ $color }}</button>
                    @endforeach
                    @foreach($unavailableColors as $color)
                        <span class="spec-chip spec-chip-na" title="Not available">{{ $color }} · NA</span>
                    @endforeach
                </div>
            @else
                <p class="spec-empty">No colours listed</p>
            @endif
        </div>

        @if($others->isNotEmpty())
        <div class="spec-block">
            <div class="spec-label">Other options</div>
            <div class="spec-chips">
                @foreach($others as $other)
                    <span class="spec-chip">{{ $other }}</span>
                @endforeach
            </div>
        </div>
        @endif

        @php
            $frontQrValue = $product->qrCodeValue();
            $frontQrColor = \App\Support\PlainText::line($product->colorOptions->pluck('name')->join(', '), '');
            $frontQrArticle = trim((string) ($product->model_article ?: $product->name));
            $frontQrSku = trim((string) ($product->sku ?: ''));
            // Caption under QR: article / colours / size / MRP — no trailing "SKU …" (SKU already encodes those).
            $frontQrSize = \App\Support\PlainText::line($product->sizeOptions->pluck('name')->join(', '), '');
            $frontQrLabel = collect([
                $frontQrArticle !== '' ? $frontQrArticle : null,
                $frontQrColor !== '-' && $frontQrColor !== '' ? $frontQrColor : null,
                $frontQrSize !== '-' && $frontQrSize !== '' ? 'Size '.$frontQrSize : null,
                'MRP '.\App\Support\Money::inr($product->price ?: $product->sale_price),
            ])->filter()->unique(fn ($part) => mb_strtolower(trim((string) $part)))->implode(' - ');
            if ($frontQrLabel === '' && $frontQrSku !== '') {
                $frontQrLabel = $frontQrSku;
            }
        @endphp
        <div class="panel" style="margin:1rem 0;padding:.9rem;text-align:center;background:#f8fbff">
            <canvas id="productQr" width="180" height="180"></canvas>
            <div style="font-weight:800;margin-top:.55rem">{{ $frontQrLabel }}</div>
            @unless($product->sku)
                <div style="color:#64748b;font-size:.8rem;margin-top:.25rem">Auto QR (no SKU)</div>
            @endunless
        </div>

        @if($canOrder)
            @php
                $colorVariantPayload = $product->colorOptions->map(function ($c) use ($product) {
                    $img = $product->imageUrlForColor($c->name);

                    return [
                        'name' => $c->name,
                        'available' => $product->isColorAvailable($c),
                        'price' => $product->priceForColor($c->name),
                        'image' => $img,
                        'has_custom_image' => (bool) $img,
                        'images' => $img ? [$img] : [],
                    ];
                })->values();
            @endphp
            <div class="variant-box" id="variantBox"
                 data-product-id="{{ $product->id }}"
                 data-unit="{{ $unit }}"
                 data-min-qty="6"
                 data-base-price="{{ (float) ($product->sale_price ?: $product->price) }}"
                 data-base-image="{{ $product->primary_image_url }}"
                 data-sizes='@json($sizes)'
                 data-colors='@json($colors)'
                 data-unavailable-colors='@json($unavailableColors)'
                 data-color-variants='@json($colorVariantPayload)'>
                <h3 style="margin:0 0 .35rem">Add to order</h3>
                <p class="variant-help">Choose a size, select one or more colours, then set quantity (pairs step 6; Unit size steps 1).@guest Login is required to place the order.@endguest</p>
                <div class="mini-label">Size</div>
                <div class="chip-row" id="sizeChips"></div>
                <div class="mini-label">Colours <span style="font-weight:600;color:#64748b">(multi-select)</span></div>
                <div class="chip-row" id="colorChips"></div>
                <div id="colorLines"></div>

                <form method="GET" action="{{ route('account.orders.create') }}" id="variantForm">
                    <input type="hidden" name="product" value="{{ $product->id }}">
                    <input type="hidden" name="variants" id="variantsField" value="">
                    <div class="variant-footer">
                        <div>
                            <div class="variant-total-label" id="pairsLabel">0 {{ $unit }}</div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="continueBtn" disabled>
                            {{ auth()->check() ? 'Continue to order' : 'Login to place order' }}
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem">
                <a href="{{ route('account.scan') }}" class="btn btn-primary"><i class="fa-solid fa-qrcode"></i> Scan to order</a>
            </div>
        @endif
    </div>
</div></section>
<style>
.detail-grid{display:grid;gap:.45rem;margin:1rem 0;padding:.85rem;border:1px solid #e5e7eb;border-radius:12px;background:#f8fafc}
.detail-row{display:flex;justify-content:space-between;gap:1rem;align-items:baseline}
.detail-row span{color:#64748b;font-size:.85rem;font-weight:700}
.detail-row strong{color:#0f172a;font-size:.92rem;text-align:right}
.spec-block{margin:1rem 0 .35rem}
.spec-label{font-size:.78rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.45rem}
.spec-chips{display:flex;flex-wrap:wrap;gap:.4rem}
.spec-chip{display:inline-flex;align-items:center;padding:.35rem .7rem;border-radius:999px;background:#e8f1ff;border:1px solid #c7dbff;color:#0f2a5c;font-size:.85rem;font-weight:700}
.spec-chip-na{background:#fef2f2;border-color:#fecaca;color:#991b1b;opacity:.9}
.spec-empty{margin:0;color:#94a3b8;font-size:.88rem;font-weight:600}
.v-chip.na{opacity:.55;background:#f8fafc;border-color:#e2e8f0;color:#94a3b8;cursor:not-allowed;text-decoration:line-through}
.variant-box{margin-top:1rem;padding:1rem;border:1px solid #dbe7ff;border-radius:14px;background:#f8fbff}
.variant-help{margin:0 0 .9rem;color:#64748b;font-size:.88rem}
.chip-row{display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:.55rem}
.mini-label{font-size:.78rem;font-weight:800;color:#334155;margin:.55rem 0 .35rem;text-transform:uppercase;letter-spacing:.03em}
.v-chip{border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .75rem;font-size:.84rem;font-weight:700;color:#334155;cursor:pointer}
.v-chip.on{background:#0f2a5c;border-color:#0f2a5c;color:#fff}
.variant-line{display:flex;align-items:center;justify-content:space-between;gap:.75rem;background:#f8fbff;border:1px solid #e5e7eb;border-radius:12px;padding:.55rem .7rem;margin-top:.4rem}
.variant-line strong{display:block;color:#0f172a;font-size:.88rem}
.variant-line .sub{color:#1a4fb8;font-size:.78rem;font-weight:700}
.qty-ctrl{display:flex;align-items:center;border:1px solid #dbe7ff;border-radius:10px;overflow:hidden}
.qty-ctrl button{width:34px;height:34px;border:0;background:#e8f1ff;color:#1a4fb8;font-weight:800;cursor:pointer}
.qty-ctrl span{min-width:34px;text-align:center;font-weight:800}
.variant-footer{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-top:1rem;flex-wrap:wrap}
.variant-total-label{font-size:.78rem;font-weight:700;color:#64748b}
.variant-total-value{font-size:1.15rem;font-weight:800;color:#1a4fb8}
.product-slider-stage{position:relative;aspect-ratio:1;background:#eef4ff;border-radius:12px;overflow:hidden;display:grid;place-items:center}
.product-slider-img{width:100%;height:100%;object-fit:cover;display:block}
.product-slider-nav{position:absolute;top:50%;transform:translateY(-50%);width:36px;height:36px;border:0;border-radius:999px;background:rgba(15,42,92,.82);color:#fff;cursor:pointer;display:grid;place-items:center}
.product-slider-nav.prev{left:10px}
.product-slider-nav.next{right:10px}
.product-slider-count{position:absolute;right:10px;bottom:10px;background:rgba(15,42,92,.8);color:#fff;font-size:.75rem;font-weight:700;padding:.2rem .5rem;border-radius:999px}
.front-product-thumbs{display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap}
.front-thumb-btn{padding:0;border:2px solid #e5e7eb;border-radius:10px;background:#fff;cursor:pointer;line-height:0;overflow:hidden}
.front-thumb-btn.is-active{border-color:#1a4fb8}
.front-thumb-btn img{width:64px;height:64px;object-fit:cover;display:block;border-radius:8px}
.spec-chip{border:0;cursor:pointer}
.spec-chip.is-gallery-on{background:#0f2a5c;border-color:#0f2a5c;color:#fff}
</style>
@endsection
@push('scripts')
<script>
window.ProductGallery = (function () {
  const root = document.getElementById('productImageSlider');
  if (!root) return { setColor() {} };
  const all = JSON.parse(root.dataset.all || '[]');
  const byColor = JSON.parse(root.dataset.byColor || '{}');
  const main = document.getElementById('frontProductMainImg');
  const placeholder = document.getElementById('frontProductPlaceholder');
  const thumbs = document.getElementById('frontProductThumbs');
  const prevBtn = document.getElementById('sliderPrev');
  const nextBtn = document.getElementById('sliderNext');
  const countEl = document.getElementById('sliderCount');
  const hint = document.getElementById('sliderHint');
  let photos = all.slice();
  let index = 0;
  let activeColor = '';

  function listForColor(name) {
    const key = String(name || '');
    if (!key) return all.slice();
    const custom = byColor[key];
    if (Array.isArray(custom) && custom.length) return custom.slice();
    return all.slice();
  }

  function render() {
    if (!photos.length) {
      if (main) { main.hidden = true; main.removeAttribute('src'); }
      if (placeholder) placeholder.hidden = false;
      if (thumbs) thumbs.innerHTML = '';
      prevBtn.hidden = true; nextBtn.hidden = true; countEl.hidden = true;
      return;
    }
    if (placeholder) placeholder.hidden = true;
    if (main) {
      main.hidden = false;
      main.src = photos[index] || photos[0];
    }
    const multi = photos.length > 1;
    prevBtn.hidden = !multi;
    nextBtn.hidden = !multi;
    countEl.hidden = !multi;
    if (multi) countEl.textContent = (index + 1) + ' / ' + photos.length;
    if (thumbs) {
      thumbs.innerHTML = photos.map((src, i) =>
        `<button type="button" class="front-thumb-btn${i === index ? ' is-active' : ''}" data-index="${i}" aria-label="Show image ${i + 1}">
          <img src="${src}" alt="">
        </button>`
      ).join('');
      thumbs.querySelectorAll('.front-thumb-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          index = Number(btn.dataset.index) || 0;
          render();
        });
      });
    }
    if (hint) hint.textContent = activeColor ? ('Images · ' + activeColor) : 'All images';
    document.querySelectorAll('#galleryColorChips [data-gallery-color]').forEach((chip) => {
      chip.classList.toggle('is-gallery-on', String(chip.dataset.galleryColor || '') === String(activeColor || ''));
    });
  }

  function setColor(name, { syncChips = true } = {}) {
    activeColor = name ? String(name) : '';
    photos = listForColor(activeColor);
    index = 0;
    render();
    if (syncChips) {
      document.querySelectorAll('#galleryColorChips [data-gallery-color]').forEach((chip) => {
        chip.classList.toggle('is-gallery-on', String(chip.dataset.galleryColor || '') === activeColor);
      });
    }
  }

  prevBtn?.addEventListener('click', () => {
    if (photos.length < 2) return;
    index = (index - 1 + photos.length) % photos.length;
    render();
  });
  nextBtn?.addEventListener('click', () => {
    if (photos.length < 2) return;
    index = (index + 1) % photos.length;
    render();
  });
  document.getElementById('galleryColorChips')?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-gallery-color]');
    if (!btn) return;
    setColor(btn.dataset.galleryColor || '');
  });

  let touchX = null;
  root.querySelector('.product-slider-stage')?.addEventListener('touchstart', (e) => {
    touchX = e.changedTouches?.[0]?.clientX ?? null;
  }, { passive: true });
  root.querySelector('.product-slider-stage')?.addEventListener('touchend', (e) => {
    if (touchX == null || photos.length < 2) return;
    const dx = (e.changedTouches?.[0]?.clientX ?? touchX) - touchX;
    if (Math.abs(dx) < 40) return;
    index = dx < 0 ? (index + 1) % photos.length : (index - 1 + photos.length) % photos.length;
    render();
    touchX = null;
  }, { passive: true });

  render();
  return { setColor };
})();
</script>
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function () {
  const canvas = document.getElementById('productQr');
  const value = @json($frontQrValue);
  if (!canvas || !value || typeof QRCode === 'undefined') return;
  QRCode.toCanvas(canvas, value, { width: 180, margin: 1, errorCorrectionLevel: 'M' }, (err) => {
    if (err) console.error('QR render failed', err);
  });
})();
</script>
@if($canOrder)
<script>
(function(){
  const box = document.getElementById('variantBox');
  if (!box) return;
  const unit = box.dataset.unit || 'Pairs';
  const sizes = JSON.parse(box.dataset.sizes || '[]');
  const colors = JSON.parse(box.dataset.colors || '[]');
  const unavailableColors = JSON.parse(box.dataset.unavailableColors || '[]');
  const colorVariants = JSON.parse(box.dataset.colorVariants || '[]');
  const basePrice = Number(box.dataset.basePrice || 0);
  const baseImage = box.dataset.baseImage || '';
  const sizeChips = document.getElementById('sizeChips');
  const colorChips = document.getElementById('colorChips');
  const colorLines = document.getElementById('colorLines');
  const pairsLabel = document.getElementById('pairsLabel');
  const variantsField = document.getElementById('variantsField');
  const continueBtn = document.getElementById('continueBtn');
  const priceEl = document.getElementById('frontProductPrice');
  const mainImg = document.getElementById('frontProductMainImg');
  const variantByName = Object.fromEntries((colorVariants || []).map((v) => [String(v.name), v]));
  function inr(n){ return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }); }
  function colorMeta(name){
    const row = variantByName[String(name)] || {};
    return {
      price: row.price != null ? Number(row.price) : basePrice,
      image: row.image || '',
      hasCustomImage: !!row.has_custom_image,
    };
  }
  function applyFocusColor(name, { updateGallery = false } = {}){
    const meta = colorMeta(name);
    if (priceEl) priceEl.textContent = inr(meta.price) + ' / pair';
    if (updateGallery && window.ProductGallery) {
      window.ProductGallery.setColor(name || '');
    }
  }

  function qtyStep(sz){
    const s = String(sz || '').trim().toLowerCase();
    return (s === 'unit' || s === 'units') ? 1 : 6;
  }
  function clampQty(n, sz){
    const step = qtyStep(sz);
    const v = Number(n);
    if (!Number.isFinite(v) || v < step) return step;
    return Math.max(step, Math.round(v / step) * step);
  }

  let size = sizes[0] || '';
  let selected = colors[0] ? [colors[0]] : [];
  const qty = {};
  if (colors[0]) qty[colors[0]] = qtyStep(size); else qty[''] = qtyStep(size);

  function label(sz, color){
    const parts = [];
    if (sz) parts.push('Size ' + sz);
    if (color) parts.push(color);
    return parts.join('  |  ') || 'Standard';
  }
  function activeColors(){ return selected.length ? selected : (colors.length ? [] : ['']); }
  function flatten(){
    return activeColors().map(color => ({
      size: size || '',
      color: color || '',
      quantity: clampQty(qty[color || ''], size),
    }));
  }

  function render(){
    const step = qtyStep(size);
    sizeChips.innerHTML = sizes.length
      ? sizes.map(s => `<button type="button" class="v-chip${String(size)===String(s)?' on':''}" data-size="${s}">${s}</button>`).join('')
      : '<span style="color:#64748b;font-size:.85rem">Standard size</span>';
    const availableHtml = colors.length
      ? colors.map(c => `<button type="button" class="v-chip${selected.includes(c)?' on':''}" data-color="${c}">${c}</button>`).join('')
      : '';
    const unavailableHtml = (unavailableColors || []).map(c => `<button type="button" class="v-chip na" disabled title="Not available">${c} · NA</button>`).join('');
    colorChips.innerHTML = (availableHtml || unavailableHtml)
      ? availableHtml + unavailableHtml
      : '<span style="color:#64748b;font-size:.85rem">Standard colour</span>';

    colorLines.innerHTML = activeColors().map(color => {
      const q = clampQty(qty[color || ''], size);
      const meta = colorMeta(color || '');
      return `<div class="variant-line" data-color-key="${color}">
        <div><strong>${label(size, color || null)}</strong><div class="sub">${q} ${unit} · ${inr(meta.price)}</div></div>
        <div class="qty-ctrl">
          <button type="button" data-act="dec" aria-label="Decrease">-</button>
          <span>${q}</span>
          <button type="button" data-act="inc" aria-label="Increase">+</button>
        </div>
      </div>`;
    }).join('');
    const focus = selected[selected.length - 1] || '';
    if (focus) applyFocusColor(focus);

    sizeChips.querySelectorAll('[data-size]').forEach(btn => btn.addEventListener('click', () => {
      size = btn.dataset.size;
      Object.keys(qty).forEach(k => { qty[k] = clampQty(qty[k], size); });
      render();
    }));
    colorChips.querySelectorAll('[data-color]').forEach(btn => btn.addEventListener('click', () => {
      const c = btn.dataset.color;
      const wasSelected = selected.includes(c);
      if (wasSelected) selected = selected.filter(x => x !== c);
      else { selected.push(c); qty[c] = qty[c] || step; }
      render();
      // Color click updates gallery to that color (or all if deselected last).
      const galleryColor = wasSelected
        ? (selected[selected.length - 1] || '')
        : c;
      applyFocusColor(galleryColor, { updateGallery: true });
    }));
    colorLines.querySelectorAll('.variant-line').forEach(row => {
      const key = row.dataset.colorKey || '';
      const q = clampQty(qty[key], size);
      row.querySelector('[data-act="dec"]')?.addEventListener('click', () => { qty[key] = clampQty(q - step, size); render(); });
      row.querySelector('[data-act="inc"]')?.addEventListener('click', () => { qty[key] = q + step; render(); });
    });

    const rows = flatten();
    const pairs = rows.reduce((s, r) => s + r.quantity, 0);
    pairsLabel.textContent = pairs + ' ' + unit + '  |  ' + rows.length + ' colour' + (rows.length === 1 ? '' : 's');
    variantsField.value = JSON.stringify(rows);
    continueBtn.disabled = rows.length === 0 || (colors.length > 0 && selected.length === 0);
  }

  render();
})();
</script>
@endif
@endpush
