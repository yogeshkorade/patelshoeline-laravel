@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_icon', 'fa-solid fa-gauge-high')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Overview of Patel Shoe Line')

@section('content')
<div class="row g-2 mb-3">
    <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-shoe-prints"></i></div><div><span>Products</span><strong>{{ $totalProducts }}</strong><small>{{ $activeProducts }} active</small></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-layer-group"></i></div><div><span>Categories</span><strong>{{ $totalCategories }}</strong><small>catalog groups</small></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-bag-shopping"></i></div><div><span>Orders</span><strong>{{ $totalOrders }}</strong><small>{{ $pendingOrders }} pending</small></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div><div><span>Revenue</span><strong>₹{{ number_format($revenue, 0) }}</strong><small>{{ $lowStock }} low stock</small></div></div></div>
</div>

<div class="row g-2">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-chart-line"></i> Orders (7 days)</h2></div>
            <canvas id="ordersChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-clock-rotate-left"></i> Recent products</h2></div>
            <ul class="list-unstyled mb-0">
                @forelse($recentProducts as $p)
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span><i class="fa-solid fa-shoe-prints text-secondary me-1"></i>{{ $p->name }}</span>
                        <strong>₹{{ number_format($p->price, 0) }}</strong>
                    </li>
                @empty
                    <li class="text-muted">No products yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="panel mt-2">
    <div class="panel-head"><h2><i class="fa-solid fa-receipt"></i> Recent orders</h2></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($recentOrders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                    <td>{{ $order->customer_name }}</td>
                    <td>₹{{ number_format($order->total, 0) }}</td>
                    <td><span class="badge text-bg-secondary">{{ $order->status }}</span></td>
                    <td>{{ $order->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('ordersChart'), {
    type: 'line',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Orders',
            data: @json($chartOrders),
            borderColor: '#2f7fe0',
            backgroundColor: 'rgba(47,127,224,.12)',
            fill: true,
            tension: .35
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
@endpush
