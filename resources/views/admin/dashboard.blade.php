@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_icon', 'fa-solid fa-gauge-high')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Operations overview · '.$filters['label'])

@php
    $period = $filters['period'];
    $money = fn ($n) => \App\Support\Money::inr($n);
    $statusClass = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'shipped' => 'primary',
        'dispatched' => 'primary',
        'in_transit' => 'primary',
        'out_for_delivery' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'paid' => 'success',
        'unpaid' => 'warning',
        'refunded' => 'secondary',
    ];
@endphp

@section('content')
<div class="dash">
    @include('admin.partials.dash-filters', [
        'filterRoute' => route('admin.dashboard'),
        'resetRoute' => route('admin.dashboard'),
        'metaLink' => [
            'url' => route('admin.reports', request()->only(['period', 'date', 'from', 'to'])),
            'label' => 'Full report',
        ],
    ])

    <div class="dash-kpi-grid mb-2">
        <a href="{{ route('admin.dashboard', ['period' => 'today']) }}" class="dash-kpi {{ $period === 'today' ? 'is-active' : '' }}">
            <div class="dash-kpi-top"><span>Today</span><i class="fa-solid fa-sun"></i></div>
            <div class="dash-kpi-body">
                <strong>{{ $todayStats['orders'] }}</strong>
                <div class="dash-kpi-meta"><span>{{ $todayStats['pairs'] }} pairs</span><span>{{ $money($todayStats['revenue']) }}</span></div>
            </div>
        </a>
        <a href="{{ route('admin.dashboard', ['period' => 'week']) }}" class="dash-kpi {{ $period === 'week' ? 'is-active' : '' }}">
            <div class="dash-kpi-top"><span>Weekly</span><i class="fa-solid fa-calendar-week"></i></div>
            <div class="dash-kpi-body">
                <strong>{{ $weekStats['orders'] }}</strong>
                <div class="dash-kpi-meta"><span>{{ $weekStats['pairs'] }} pairs</span><span>{{ $money($weekStats['revenue']) }}</span></div>
            </div>
        </a>
        <a href="{{ route('admin.dashboard', ['period' => 'month']) }}" class="dash-kpi {{ $period === 'month' ? 'is-active' : '' }}">
            <div class="dash-kpi-top"><span>Monthly</span><i class="fa-solid fa-calendar-days"></i></div>
            <div class="dash-kpi-body">
                <strong>{{ $monthStats['orders'] }}</strong>
                <div class="dash-kpi-meta"><span>{{ $monthStats['pairs'] }} pairs</span><span>{{ $money($monthStats['revenue']) }}</span></div>
            </div>
        </a>
        <a href="{{ route('admin.dashboard', ['period' => 'day', 'date' => $filters['date']]) }}" class="dash-kpi {{ in_array($period, ['day', 'custom'], true) ? 'is-active' : '' }}">
            <div class="dash-kpi-top"><span>{{ $period === 'custom' ? 'Selected' : 'Daily' }}</span><i class="fa-solid fa-filter"></i></div>
            <div class="dash-kpi-body">
                <strong>{{ $rangeStats['orders'] }}</strong>
                <div class="dash-kpi-meta"><span>{{ $rangeStats['pairs'] }} pairs</span><span>{{ $money($rangeStats['revenue']) }}</span></div>
            </div>
        </a>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-12">
            <div class="panel">
                <div class="panel-head">
                    <h2><i class="fa-solid fa-receipt"></i> Recent orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">All orders</a>
                </div>
                <div class="table-responsive dash-table-scroll">
                    <table class="table table-sm align-middle mb-0 dash-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Shop / Retailer</th>
                                <th>Pairs</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td>
                                    <span class="fw-semibold">{{ $order->shop_name ?: $order->customer_name }}</span>
                                    @if($order->shop_name && $order->customer_name)
                                        <span class="dash-muted"> · {{ $order->customer_name }}</span>
                                    @endif
                                </td>
                                <td>{{ $order->items->sum('quantity') }}</td>
                                <td><span class="badge text-bg-{{ $statusClass[$order->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                                <td class="text-nowrap">{{ $order->created_at->format('d M, H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No orders in selected period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-12">
            <div class="panel">
                <div class="panel-head">
                    <h2><i class="fa-solid fa-ranking-star"></i> Top articles</h2>
                    <a href="{{ route('admin.reports', request()->only(['period', 'date', 'from', 'to'])) }}" class="btn btn-sm btn-outline-primary">Full report</a>
                </div>
                <div class="table-responsive dash-table-scroll">
                    <table class="table table-sm align-middle mb-0 dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Article</th>
                                <th>Orders</th>
                                <th>Pairs</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($topArticles as $row)
                            <tr>
                                <td class="dash-rank">{{ $loop->iteration }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $row->article }}</span>
                                    @if($row->brand && $row->brand !== '—')
                                        <span class="dash-muted"> · {{ $row->brand }}</span>
                                    @endif
                                </td>
                                <td>{{ $row->orders }}</td>
                                <td><strong>{{ $row->pairs }}</strong></td>
                                <td>{{ $money($row->value) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No article sales in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-12">
            <div class="panel">
                <div class="panel-head">
                    <h2><i class="fa-solid fa-store"></i> Top retailers</h2>
                    <a href="{{ route('admin.reports', request()->only(['period', 'date', 'from', 'to'])) }}" class="btn btn-sm btn-outline-primary">Full report</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Retailer</th>
                                <th>Orders</th>
                                <th>Pairs</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($topRetailers as $row)
                            <tr>
                                <td class="dash-rank">{{ $loop->iteration }}</td>
                                <td class="fw-semibold">{{ $row->shop_name }}</td>
                                <td>{{ $row->orders }}</td>
                                <td><strong>{{ $row->pairs }}</strong></td>
                                <td>{{ $money($row->value) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No retailer orders in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
@include('admin.partials.dash-styles')
@endpush

