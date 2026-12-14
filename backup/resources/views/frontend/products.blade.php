@extends('layouts.frontend')
@section('title', 'Products')
@section('content')
@php
    $hasActiveFilters = $activeCount > 0 || ($filters['sort'] ?? 'latest') !== 'latest';
@endphp
<section class="page-hero"><div class="container"><h1>Products</h1><p>Browse models and place orders as a registered shop or individual.</p></div></section>
<section class="section"><div class="container">
    <div class="products-toolbar">
        <div class="products-toolbar-left">
            <strong>{{ $products->total() }}</strong> product{{ $products->total() === 1 ? '' : 's' }}
            @if($activeCount > 0)
                <span class="filter-active-pill">{{ $activeCount }} filter{{ $activeCount === 1 ? '' : 's' }} on</span>
            @endif
        </div>
        <div class="products-toolbar-right">
            <button type="button" class="btn btn-outline btn-sm" id="toggleFiltersBtn" aria-expanded="false" aria-controls="productsFilterPanel">
                <i class="fa-solid fa-sliders me-1"></i> Filters
                @if($activeCount > 0)<span class="filter-count">{{ $activeCount }}</span>@endif
            </button>
            @if($hasActiveFilters)
                <a href="{{ route('products') }}" class="btn btn-sm btn-secondary">Clear</a>
            @endif
        </div>
    </div>

    <div class="brand-quick-picks">
        <div class="brand-quick-head">
            <span class="brand-filter-label">Shop by brand</span>
            @if($filters['brand'] !== '')
                <a href="{{ route('products', request()->except('brand', 'page')) }}" class="brand-clear-link">Clear brand</a>
            @endif
        </div>
        <div class="brand-filter-buttons" role="list">
            <a href="{{ route('products', request()->except('brand', 'page')) }}"
               class="brand-btn {{ $filters['brand'] === '' ? 'is-active' : '' }}" role="listitem">
                <i class="fa-solid fa-border-all"></i><span>All brands</span>
            </a>
            @foreach($brands as $brand)
                <a href="{{ route('products', array_merge(request()->except('page'), ['brand' => $brand->slug])) }}"
                   class="brand-btn {{ $filters['brand'] === $brand->slug ? 'is-active' : '' }}" role="listitem">
                    <i class="fa-solid fa-tag"></i><span>{{ $brand->name }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="products-filter-panel" id="productsFilterPanel" hidden>
        <form method="GET" action="{{ route('products') }}" class="products-filter-form">
            <div class="filter-field filter-field-search">
                <label>Search</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Model, article, SKU">
            </div>

            <div class="filter-field">
                <label>Brand</label>
                <select name="brand">
                    <option value="">All brands</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->slug }}" @selected($filters['brand'] === $brand->slug)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Category</label>
                <select name="category">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected($filters['category'] === $cat->slug)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Gender</label>
                <select name="gender">
                    <option value="">All</option>
                    @foreach($genders as $gender)
                        <option value="{{ $gender->slug }}" @selected($filters['gender'] === $gender->slug)>{{ $gender->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Style</label>
                <select name="style">
                    <option value="">All styles</option>
                    @foreach($styles as $style)
                        <option value="{{ $style->slug }}" @selected($filters['style'] === $style->slug)>{{ $style->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Color</label>
                <select name="color">
                    <option value="">All colors</option>
                    @foreach($colors as $color)
                        <option value="{{ $color->slug }}" @selected($filters['color'] === $color->slug)>{{ $color->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Size</label>
                <select name="size">
                    <option value="">All sizes</option>
                    @foreach($sizes as $size)
                        <option value="{{ $size->slug }}" @selected($filters['size'] === $size->slug)>{{ $size->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label>Sort by</label>
                <select name="sort">
                    <option value="latest" @selected($filters['sort'] === 'latest')>Newest</option>
                    <option value="name" @selected($filters['sort'] === 'name')>Name A–Z</option>
                    <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Price: High to Low</option>
                </select>
            </div>

            <div class="filter-actions-row">
                <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-check me-1"></i> Apply</button>
                <a href="{{ route('products') }}" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="grid-4">
        @forelse($products as $product)
            <a href="{{ route('products.show', $product->slug) }}" class="card product-card">
                <div class="thumb">
                    @if($product->primary_image_url)
                        <img src="{{ $product->primary_image_url }}" alt="">
                    @else
                        <div class="product-placeholder"><i class="fa-solid fa-shoe-prints"></i></div>
                    @endif
                </div>
                <div class="body">
                    <h3>{{ $product->model_article ?: $product->name }}</h3>
                    <div class="meta">{{ $product->brands->pluck('name')->join(', ') ?: ($product->brand ?: 'Patel Shoe Line') }}</div>
                    <div class="meta">{{ $product->categories->pluck('name')->join(', ') ?: 'General' }}</div>
                    <div class="price">₹{{ number_format($product->effective_price, 0) }}</div>
                </div>
            </a>
        @empty
            <div class="panel">No products match your filters. <a href="{{ route('products') }}">Clear filters</a></div>
        @endforelse
    </div>
    <div class="pager-wrap">{{ $products->links('vendor.pagination.frontend') }}</div>
</div></section>
@endsection

@push('scripts')
<script>
(() => {
  const btn = document.getElementById('toggleFiltersBtn');
  const panel = document.getElementById('productsFilterPanel');
  if (!btn || !panel) return;
  btn.addEventListener('click', () => {
    const open = panel.classList.toggle('is-open');
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
})();
</script>
@endpush
