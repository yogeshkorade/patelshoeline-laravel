@extends('layouts.frontend')
@section('title', 'My Orders')
@section('content')
<section class="page-hero">
    <div class="container orders-hero">
        <div>
            <h1>My Orders</h1>
            <p>Search, filter and track every order in one place.</p>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <a href="{{ route('account.scan') }}" class="btn btn-primary"><i class="fa-solid fa-qrcode"></i> Scan to order</a>
            <a href="{{ route('account.orders.create') }}" class="btn btn-outline"><i class="fa-solid fa-plus"></i> Manual order</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif

        <div class="order-stats">
            <div class="stat-card"><span>Total</span><strong>{{ $stats['total'] }}</strong></div>
            <div class="stat-card"><span>Pending</span><strong>{{ $stats['pending'] }}</strong></div>
            <div class="stat-card"><span>In progress+</span><strong>{{ $stats['confirmed'] }}</strong></div>
        </div>

        <form class="order-filters panel" method="GET" action="{{ route('account.orders') }}">
            <div class="filter-grid">
                <label>
                    <span>Search</span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no, name, business...">
                </label>
                <label>
                    <span>Status</span>
                    <select name="status">
                        <option value="">All statuses</option>
                        @foreach(['pending','confirmed','shipped','delivered','cancelled'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>From</span>
                    <input type="date" name="from" value="{{ request('from') }}">
                </label>
                <label>
                    <span>To</span>
                    <input type="date" name="to" value="{{ request('to') }}">
                </label>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Apply</button>
                <a class="btn btn-outline btn-sm" href="{{ route('account.orders') }}">Reset</a>
            </div>
        </form>

        <div class="orders-list">
            @forelse($orders as $order)
                @php
                    $status = $order->status ?: 'pending';
                @endphp
                <article class="order-card panel">
                    <div class="order-card-top">
                        <div>
                            <div class="order-no">{{ $order->order_number }}</div>
                            <div class="order-meta">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                        </div>
                        <span class="status-pill status-{{ $status }}">{{ ucfirst(str_replace('_',' ', $status)) }}</span>
                    </div>
                    <div class="order-card-body">
                        <div><span>Items</span><strong>{{ $order->items->count() }}</strong></div>
                        <div><span>Qty</span><strong>{{ $order->items->sum('quantity') }} {{ $order->items->first()?->product?->unit ?? 'Pairs' }}</strong></div>
                        <div><span>Status</span><strong>{{ ucfirst($order->status ?? 'pending') }}</strong></div>
                        @if($order->shop_name)
                            <div><span>Shop</span><strong>{{ $order->shop_name }}</strong></div>
                        @endif
                    </div>
                    <div class="order-card-actions">
                        <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline btn-sm">View details</a>
                    </div>
                </article>
            @empty
                <div class="panel empty-orders">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <h3>No orders found</h3>
                    <p>Try clearing filters or place a new order.</p>
                    <a href="{{ route('account.scan') }}" class="btn btn-primary">Scan to order</a>
                </div>
            @endforelse
        </div>

        <div class="pager-wrap">{{ $orders->links('vendor.pagination.frontend') }}</div>
    </div>
</section>
@endsection
