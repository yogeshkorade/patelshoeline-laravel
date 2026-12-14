@extends('layouts.frontend')
@section('title', 'Home')
@section('content')
@if(($sliders ?? collect())->isNotEmpty())
<section class="home-slider" id="homeSlider" aria-label="Featured banners">
    <div class="home-slider-track">
        @foreach($sliders as $i => $slide)
            @php $href = filled($slide->link_url) ? $slide->link_url : null; @endphp
            <div class="home-slider-slide {{ $i === 0 ? 'is-active' : '' }}" data-index="{{ $i }}">
                @if($href)
                    <a href="{{ $href }}" class="home-slider-link">
                @endif
                    <img
                        src="{{ $slide->image_url }}"
                        alt="{{ $slide->title ?: 'Banner '.($i + 1) }}"
                        loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                        decoding="async"
                    >
                    @if($slide->title || $slide->subtitle)
                        <div class="home-slider-caption">
                            @if($slide->title)<strong>{{ $slide->title }}</strong>@endif
                            @if($slide->subtitle)<span>{{ $slide->subtitle }}</span>@endif
                        </div>
                    @endif
                @if($href)
                    </a>
                @endif
            </div>
        @endforeach
    </div>
    @if($sliders->count() > 1)
        <button type="button" class="home-slider-nav prev" data-dir="-1" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
        <button type="button" class="home-slider-nav next" data-dir="1" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
        <div class="home-slider-dots" role="tablist">
            @foreach($sliders as $i => $slide)
                <button type="button" class="home-slider-dot {{ $i === 0 ? 'is-active' : '' }}" data-index="{{ $i }}" aria-label="Slide {{ $i + 1 }}"></button>
            @endforeach
        </div>
    @endif
</section>
@else
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow"><i class="fa-solid fa-store"></i> Built for shop owners first</div>
            <h1>Footwear supply that keeps your shelves moving.</h1>
            <p>Register your shop, browse the latest collection, and place bulk or regular orders online - fast, simple, and reliable.</p>
            <div class="hero-actions">
                <a href="{{ route('register') }}" class="btn btn-primary">Register as Shop Owner</a>
                <a href="{{ route('products') }}" class="btn btn-outline btn-hero-outline">Browse Products</a>
            </div>
        </div>
        <div class="hero-card">
            <strong>Why shops choose us</strong>
            <p style="opacity:.9;margin:.4rem 0 0">Wide range  |  Quick reorder  |  Dedicated support</p>
            <div class="hero-stats">
                <div><b>{{ $categories->count() }}+</b><span>Categories</span></div>
                <div><b>{{ $products->count() }}+</b><span>Styles</span></div>
                <div><b>24/7</b><span>Support</span></div>
            </div>
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Shop by category</h2>
            <p>From casual to formal, kids to industrial - stock what your customers ask for.</p>
        </div>
        <div class="grid-4">
            @forelse($categories as $cat)
                <a class="feature" href="{{ route('products', ['category' => $cat->slug]) }}">
                    <i class="fa-solid fa-shoe-prints"></i>
                    <h3>{{ $cat->name }}</h3>
                    <p>{{ $cat->description ?: 'Explore collection' }}</p>
                </a>
            @empty
                <div class="feature"><h3>Categories coming soon</h3></div>
            @endforelse
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head"><h2>Shop by brand</h2><p>Choose a brand, then a sub brand.</p></div>
        @include('partials.front-brand-picker', ['filters' => ['brand' => request('brand', '')]])
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head" style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap">
            <div>
                <h2>Featured products</h2>
                <p>Popular models ready for shop ordering.</p>
            </div>
            <a href="{{ route('products') }}" class="btn btn-outline btn-sm">View all</a>
        </div>
        <div class="grid-4">
            @foreach(($featured->count() ? $featured : $products) as $product)
                <a href="{{ route('products.show', $product->slug) }}" class="card product-card">
                    <div class="thumb">
                        @if($product->primary_image_url)
                            <img src="{{ $product->primary_image_url }}" alt="{{ $product->model_article }}">
                        @else
                            <div class="product-placeholder"><i class="fa-solid fa-shoe-prints"></i></div>
                        @endif
                    </div>
                    <div class="body">
                        <h3>{{ $product->model_article ?: $product->name }}</h3>
                        <div class="meta">{{ $product->brands->pluck('name')->filter()->join(', ') ?: \App\Support\CatalogProduct::realBrandLabel($product->brand) ?: '—' }}</div>
                        @include('partials.product-line', ['product' => $product])
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

@if(($topSelling ?? collect())->isNotEmpty())
<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head" style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap">
            <div>
                <h2>Top Sale Articles</h2>
                <p>Most ordered models from partner shops.</p>
            </div>
            <a href="{{ route('products') }}" class="btn btn-outline btn-sm">Browse all</a>
        </div>
        <div class="grid-4">
            @foreach($topSelling as $product)
                <a href="{{ route('products.show', $product->slug) }}" class="card product-card">
                    <div class="thumb">
                        @if($product->primary_image_url)
                            <img src="{{ $product->primary_image_url }}" alt="{{ $product->model_article }}">
                        @else
                            <div class="product-placeholder"><i class="fa-solid fa-shoe-prints"></i></div>
                        @endif
                    </div>
                    <div class="body">
                        <h3>{{ $product->model_article ?: $product->name }}</h3>
                        <div class="meta">{{ $product->brands->pluck('name')->filter()->join(', ') ?: \App\Support\CatalogProduct::realBrandLabel($product->brand) ?: '—' }}</div>
                        @include('partials.product-line', ['product' => $product])
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section" style="padding-top:0">
    <div class="container grid-3">
        <div class="feature"><i class="fa-solid fa-truck-fast"></i><h3>Reliable supply</h3><p>Consistent stock for shop owners with reorder support.</p></div>
        <div class="feature"><i class="fa-solid fa-boxes-stacked"></i><h3>Bulk-ready ordering</h3><p>Order by article, size and colour in shop-friendly units.</p></div>
        <div class="feature"><i class="fa-solid fa-headset"></i><h3>Partner support</h3><p>Help with sizing, styles, and bulk requirements.</p></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
  const root = document.getElementById('homeSlider');
  if (!root) return;
  const slides = Array.from(root.querySelectorAll('.home-slider-slide'));
  const dots = Array.from(root.querySelectorAll('.home-slider-dot'));
  if (slides.length < 2) return;
  let index = 0;
  let timer = null;

  function show(next) {
    index = (next + slides.length) % slides.length;
    slides.forEach((el, i) => el.classList.toggle('is-active', i === index));
    dots.forEach((el, i) => el.classList.toggle('is-active', i === index));
  }

  function start() {
    stop();
    timer = setInterval(() => show(index + 1), 4500);
  }
  function stop() {
    if (timer) clearInterval(timer);
    timer = null;
  }

  root.querySelectorAll('.home-slider-nav').forEach((btn) => {
    btn.addEventListener('click', () => {
      show(index + Number(btn.dataset.dir || 1));
      start();
    });
  });
  dots.forEach((dot) => {
    dot.addEventListener('click', () => {
      show(Number(dot.dataset.index || 0));
      start();
    });
  });
  root.addEventListener('mouseenter', stop);
  root.addEventListener('mouseleave', start);
  start();
})();
</script>
@endpush
