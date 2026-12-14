@extends('layouts.frontend')
@section('title', 'Home')
@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow"><i class="fa-solid fa-store"></i> Built for shop owners first</div>
            <h1>Footwear supply that keeps your shelves moving.</h1>
            <p>Register your shop, browse the latest collection, and place bulk or regular orders online — fast, simple, and reliable.</p>
            <div class="hero-actions">
                <a href="{{ route('register') }}" class="btn btn-primary">Register as Shop Owner</a>
                <a href="{{ route('products') }}" class="btn btn-outline btn-hero-outline">Browse Products</a>
            </div>
        </div>
        <div class="hero-card">
            <strong>Why shops choose us</strong>
            <p style="opacity:.9;margin:.4rem 0 0">Wide range · Quick reorder · Dedicated support</p>
            <div class="hero-stats">
                <div><b>{{ $categories->count() }}+</b><span>Categories</span></div>
                <div><b>{{ $products->count() }}+</b><span>Styles</span></div>
                <div><b>24/7</b><span>Support</span></div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Shop by category</h2>
            <p>From casual to formal, kids to industrial — stock what your customers ask for.</p>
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
                        <div class="meta">{{ $product->brands->pluck('name')->join(', ') ?: 'Patel Shoe Line' }}</div>
                        <div class="price">₹{{ number_format($product->effective_price, 0) }}</div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container grid-3">
        <div class="feature"><i class="fa-solid fa-truck-fast"></i><h3>Reliable supply</h3><p>Consistent stock for shop owners with reorder support.</p></div>
        <div class="feature"><i class="fa-solid fa-tags"></i><h3>Trade-friendly pricing</h3><p>Clear pricing for individual and shop accounts.</p></div>
        <div class="feature"><i class="fa-solid fa-headset"></i><h3>Partner support</h3><p>Help with sizing, styles, and bulk requirements.</p></div>
    </div>
</section>
@endsection
