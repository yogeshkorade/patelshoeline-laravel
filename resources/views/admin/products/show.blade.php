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
        @php
            $galleryItems = collect();
            $seenUrls = [];
            foreach ($product->images as $img) {
                $u = $img->url;
                if ($u && ! isset($seenUrls[$u])) {
                    $seenUrls[$u] = true;
                    $galleryItems->push(['url' => $u, 'label' => '']);
                }
            }
            if ($galleryItems->isEmpty() && $product->primary_image_url) {
                $seenUrls[$product->primary_image_url] = true;
                $galleryItems->push(['url' => $product->primary_image_url, 'label' => '']);
            }
            foreach ($product->colorOptions as $c) {
                $u = $product->imageUrlForColor($c->name);
                if ($u && ! isset($seenUrls[$u])) {
                    $seenUrls[$u] = true;
                    $galleryItems->push(['url' => $u, 'label' => $c->name]);
                }
            }
        @endphp
        <div class="panel h-100">
            <div class="product-detail-image" id="adminProductSlider">
                @if($galleryItems->isNotEmpty())
                    <img id="adminProductMainImg" src="{{ $galleryItems->first()['url'] }}" alt="">
                    @if($galleryItems->count() > 1)
                        <button type="button" class="admin-slider-nav prev" id="adminSliderPrev" aria-label="Previous image"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="admin-slider-nav next" id="adminSliderNext" aria-label="Next image"><i class="fa-solid fa-chevron-right"></i></button>
                        <div class="admin-slider-count" id="adminSliderCount">1 / {{ $galleryItems->count() }}</div>
                    @endif
                @else
                    <div class="no-img" id="adminProductNoImg"><i class="fa-solid fa-shoe-prints"></i></div>
                @endif
            </div>
            @if($galleryItems->count() > 1)
                <div class="d-flex gap-2 flex-wrap mt-2 product-thumbs">
                    @foreach($galleryItems as $item)
                        <button type="button" class="product-thumb-btn {{ $loop->first ? 'is-active' : '' }}" data-index="{{ $loop->index }}" data-src="{{ $item['url'] }}" aria-label="Show image {{ $loop->iteration }}">
                            <img src="{{ $item['url'] }}" alt="" class="list-thumb">
                            @if($item['label'] !== '')
                                <span class="thumb-tag">{{ $item['label'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        @php
            $detailBrand = $product->brands->pluck('name')->filter()->join(', ')
                ?: \App\Support\CatalogProduct::realBrandLabel($product->brand);
            $detailStyle = \App\Support\PlainText::line($product->styles->pluck('name')->join(', ') ?: ($product->style ?: ''), '');
            $detailSize = \App\Support\PlainText::line($product->sizeOptions->pluck('name')->join(', '), '');
            $detailColor = \App\Support\PlainText::line(
                $product->colorOptions->map(function ($c) use ($product) {
                    $label = $c->name;
                    if (! $product->isColorAvailable($c)) {
                        $label .= ' (NA)';
                    }
                    $pivotPrice = $c->pivot->price ?? null;
                    if ($pivotPrice !== null && $pivotPrice !== '') {
                        $label .= ' @ '.\App\Support\Money::inr($pivotPrice);
                    }

                    return $label;
                })->filter()->join(', '),
                ''
            );
            $detailCat = $product->categories->pluck('name')->join(', ') ?: ($product->category?->name ?: '');
            $detailGender = $product->genders->pluck('name')->join(', ') ?: ($product->gender ?: '');
            $detailLine1 = collect([
                $detailBrand,
                $detailCat !== '' ? $detailCat : null,
                $detailGender !== '' ? $detailGender : null,
                $detailStyle !== '-' && $detailStyle !== '' ? $detailStyle : null,
            ])->filter()->implode(' · ');
            $detailLine2 = collect([
                $detailSize !== '-' && $detailSize !== '' ? 'Size '.$detailSize : null,
                $detailColor !== '-' && $detailColor !== '' ? 'Color '.$detailColor : null,
                $product->sku ? 'SKU '.$product->sku : null,
                \App\Support\Money::inr($product->effective_price).' / pair',
            ])->filter()->implode(' · ');
        @endphp
        <div class="panel mb-3">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div>
                    <h2 class="h5 mb-1">{{ $product->model_article ?: $product->name }}</h2>
                    <div class="text-muted small">{{ $detailLine1 }}</div>
                    <div class="text-primary fw-bold small mt-1">{{ $detailLine2 }}</div>
                </div>
                <div class="text-end">
                    @if($product->is_active)
                        <span class="badge text-bg-success">Active</span>
                    @else
                        <span class="badge text-bg-secondary">Hidden</span>
                    @endif
                </div>
            </div>
            @if($product->description)
                <p class="mt-2 mb-0 text-muted small">{{ $product->description }}</p>
            @endif
        </div>

        <div class="panel mb-0">
            <div class="panel-head"><h2><i class="fa-solid fa-qrcode"></i> QR code</h2></div>
            @php
                $qrValue = $product->qrCodeValue();
                $qrSku = trim((string) ($product->sku ?: ''));
                $qrLabel = $qrSku !== '' ? $qrSku : 'Auto QR (no SKU)';
                $qrSize = $product->sizeOptions->pluck('name')->filter()->join(', ');
            @endphp
            <div class="text-center py-2">
                <canvas id="detailQr" width="200" height="200"></canvas>
                <div class="fw-bold mt-2">{{ $qrLabel }}</div>
                @if($qrSize !== '')
                    <div class="text-muted small mt-1">Size {{ $qrSize }}</div>
                @endif
                <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="detailQrDownload">
                    <i class="fa-solid fa-download me-1"></i>Download QR
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.product-detail-image {
  position: relative;
  aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: #eef4ff;
  display: grid; place-items: center;
}
.product-detail-image img { width: 100%; height: 100%; object-fit: cover; }
.product-detail-image .no-img { color: #93c5fd; font-size: 2.5rem; }
.admin-slider-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  width: 34px; height: 34px; border-radius: 999px; border: 0;
  background: rgba(15, 23, 42, .65); color: #fff; cursor: pointer;
  display: grid; place-items: center; font-size: .85rem;
}
.admin-slider-nav:hover { background: rgba(15, 23, 42, .85); }
.admin-slider-nav.prev { left: 10px; }
.admin-slider-nav.next { right: 10px; }
.admin-slider-count {
  position: absolute; right: 10px; bottom: 10px;
  padding: 2px 9px; border-radius: 999px;
  background: rgba(15, 23, 42, .7); color: #fff; font-size: 12px; font-weight: 700;
}
.product-thumb-btn {
  position: relative;
  border: 2px solid transparent; border-radius: 10px; padding: 0; background: #fff; cursor: pointer;
  line-height: 0; overflow: hidden;
}
.product-thumb-btn.is-active { border-color: #1a4fb8; }
.product-thumb-btn .list-thumb { width: 64px; height: 64px; object-fit: cover; display: block; }
.product-thumb-btn .thumb-tag {
  position: absolute; left: 0; right: 0; bottom: 0;
  background: rgba(15, 23, 42, .72); color: #fff;
  font-size: 10px; font-weight: 700; line-height: 1.3; padding: 1px 4px;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-align: center;
}
</style>
@endpush

@push('scripts')
<script>
(function () {
  const main = document.getElementById('adminProductMainImg');
  const thumbs = Array.from(document.querySelectorAll('.product-thumb-btn'));
  const prevBtn = document.getElementById('adminSliderPrev');
  const nextBtn = document.getElementById('adminSliderNext');
  const countEl = document.getElementById('adminSliderCount');
  if (!main || !thumbs.length) return;

  let index = 0;
  function show(nextIndex) {
    index = (nextIndex + thumbs.length) % thumbs.length;
    const btn = thumbs[index];
    const src = btn?.getAttribute('data-src');
    if (src) main.src = src;
    thumbs.forEach((b, i) => b.classList.toggle('is-active', i === index));
    if (countEl) countEl.textContent = (index + 1) + ' / ' + thumbs.length;
  }

  thumbs.forEach((btn, i) => btn.addEventListener('click', () => show(i)));
  prevBtn?.addEventListener('click', () => show(index - 1));
  nextBtn?.addEventListener('click', () => show(index + 1));
})();
</script>
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function () {
  const canvas = document.getElementById('detailQr');
  const value = @json($qrValue);
  if (!canvas || !value || typeof QRCode === 'undefined') return;
  QRCode.toCanvas(canvas, value, { width: 200, margin: 2, errorCorrectionLevel: 'M' }, (err) => {
    if (err) console.error('QR render failed', err);
  });
  document.getElementById('detailQrDownload')?.addEventListener('click', () => {
    const code = @json($qrLabel);
    const size = @json($qrSize !== '' ? 'Size '.$qrSize : '');
    const link = document.createElement('a');
    link.href = canvas.toDataURL('image/png');
    const safe = [code, size].filter(Boolean).join('-').replace(/[^\w.-]+/g, '_').slice(0, 60) || 'qrcode';
    link.download = safe + '.png';
    link.click();
  });
})();
</script>
@endpush
