@extends('layouts.admin')
@section('title', 'Orders')
@section('page_icon', 'fa-solid fa-bag-shopping')
@section('page_title', 'Orders')
@section('page_subtitle', 'All retailer / shop orders')
@section('content')
@php
    $hasActiveFilters = $activeCount > 0;
    $chipQuery = fn (array $extra = []) => array_filter(array_merge([
        'q' => $filters['q'] ?: null,
        'product_id' => $filters['product_id'] ?: null,
        'status' => $filters['status'] ?: null,
        'payment_status' => $filters['payment_status'] ?: null,
        'customer_type' => $filters['customer_type'] ?: null,
        'from' => $filters['from'] ?: null,
        'to' => $filters['to'] ?: null,
    ], $extra));
@endphp

<div class="panel orders-toolbar mb-3">
    <div class="orders-toolbar-row">
        <div class="orders-toolbar-left">
            <strong>{{ $orders->count() }}</strong> order{{ $orders->count() === 1 ? '' : 's' }}
            @if($hasActiveFilters)
                <span class="orders-filter-pill">{{ $activeCount }} filter{{ $activeCount === 1 ? '' : 's' }} on</span>
            @endif
        </div>
        <div class="orders-toolbar-right">
            <a href="{{ route('admin.orders.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add Order</a>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleOrderFiltersBtn" aria-expanded="false" aria-controls="ordersFilterPanel">
                <i class="fa-solid fa-sliders me-1"></i> Filters
                @if($hasActiveFilters)<span class="orders-filter-count">{{ $activeCount }}</span>@endif
            </button>
            @if($hasActiveFilters)
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-secondary">Clear</a>
            @endif
        </div>
    </div>
</div>

<div class="panel brand-picker mb-2" id="shopByBrand">
    <div class="brand-picker-head">
        <div class="brand-picker-title"><i class="fa-solid fa-building"></i> Shop by brand</div>
        @if($brandId > 0)
            <a href="{{ route('admin.orders.index', $chipQuery(['brand_id' => null])) }}" class="brand-clear-link">Clear</a>
        @endif
    </div>
    <div class="brand-chip-row">
        <a href="{{ route('admin.orders.index', $chipQuery(['brand_id' => null])) }}" class="brand-chip {{ $brandId === 0 ? 'is-active' : '' }}">All</a>
        @foreach($mainBrands as $main)
            @if($main->children->isNotEmpty())
                <button type="button" class="brand-chip brand-expand-btn {{ $expandedBrandId === (int) $main->id ? 'is-open is-active' : '' }}" data-brand-id="{{ $main->id }}">
                    {{ $main->name }} <em>{{ $main->children->count() }}</em> <i class="fa-solid fa-chevron-down brand-caret"></i>
                </button>
            @else
                <a href="{{ route('admin.orders.index', $chipQuery(['brand_id' => $main->id])) }}" class="brand-chip {{ $brandId === (int) $main->id ? 'is-active' : '' }}">{{ $main->name }}</a>
            @endif
        @endforeach
    </div>
    @foreach($mainBrands as $main)
        @continue($main->children->isEmpty())
        <div class="brand-subpanel {{ $expandedBrandId === (int) $main->id ? 'is-open' : '' }}" data-parent-id="{{ $main->id }}" @if($expandedBrandId !== (int) $main->id) hidden @endif>
            <div class="brand-sub-row">
                <a href="{{ route('admin.orders.index', $chipQuery(['brand_id' => $main->id])) }}" class="brand-subchip is-all {{ $brandId === (int) $main->id ? 'is-active' : '' }}">All {{ $main->name }}</a>
                @foreach($main->children as $sub)
                    <a href="{{ route('admin.orders.index', $chipQuery(['brand_id' => $sub->id])) }}" class="brand-subchip {{ $brandId === (int) $sub->id ? 'is-active' : '' }}">{{ $sub->name }}</a>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

<div class="panel orders-filter-panel mb-3" id="ordersFilterPanel" hidden>
    <form method="GET" action="{{ route('admin.orders.index') }}" class="orders-filter">
        <div class="orders-filter-grid orders-filter-grid-all">
            <div>
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Order #, name, phone, shop, city">
            </div>
            <div>
                <label class="form-label small mb-1">Product</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">All products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" @selected($productId === (int) $p->id)>
                            {{ $p->model_article ?: $p->name }}{{ $p->sku ? ' ('.$p->sku.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Brand</label>
                <select name="brand_id" class="form-select form-select-sm">
                    <option value="">All brands</option>
                    @foreach($brands as $b)
                        <option value="{{ $b->id }}" @selected($brandId === (int) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach(['pending','confirmed','shipped','dispatched','in_transit','out_for_delivery','delivered','cancelled'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['status'] === $opt)>{{ ucfirst(str_replace('_',' ',$opt)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Payment</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach(['unpaid','paid','refunded'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['payment_status'] === $opt)>{{ ucfirst($opt) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Type</label>
                <select name="customer_type" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="individual" @selected($filters['customer_type'] === 'individual')>Individual</option>
                    <option value="shop" @selected($filters['customer_type'] === 'shop')>Shop</option>
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">From</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label class="form-label small mb-1">To</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control form-control-sm">
            </div>
            <div class="orders-filter-actions">
                <button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-check me-1"></i>Apply</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>
</div>

<div class="panel orders-table-panel">
    <div class="table-responsive orders-table-wrap">
        <table class="table table-hover align-middle mb-0 w-100" id="ordersTable">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Created</th>
                    <th>Type</th>
                    <th>Retailer / Shop</th>
                    <th>Products</th>
                    <th>Brand</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Order by</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($orders as $order)
                @php
                    $productLabels = $order->items->map(fn ($i) => $i->product?->model_article ?: $i->product_name)->filter()->unique()->values();
                    $brandLabels = $order->items->flatMap(function ($i) {
                        $names = collect($i->product?->brands?->pluck('name') ?? [])->filter();
                        if ($names->isEmpty() && filled($i->product?->brand)) {
                            $names = collect([$i->product->brand]);
                        }
                        return $names;
                    })->filter()->unique()->values();
                    $statusClass = match($order->status) {
                        'confirmed' => 'text-bg-info',
                        'shipped' => 'text-bg-primary',
                        'delivered' => 'text-bg-success',
                        'cancelled' => 'text-bg-danger',
                        default => 'text-bg-warning',
                    };
                    $payClass = match($order->payment_status) {
                        'paid' => 'text-bg-success',
                        'refunded' => 'text-bg-secondary',
                        default => 'text-bg-warning',
                    };
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold d-block text-decoration-none">{{ $order->order_number }}</a>
                    </td>
                    <td data-order="{{ $order->created_at?->timestamp }}">{{ $order->created_at?->format('d M Y H:i') }}</td>
                    <td><span class="badge text-bg-{{ $order->customer_type === 'shop' ? 'primary' : 'secondary' }}">{{ ucfirst($order->customer_type ?? 'individual') }}</span></td>
                    <td>
                        <strong class="d-block">{{ $order->customer_name }}</strong>
                        @if($order->shop_name)
                            <span class="small text-muted d-block"><i class="fa-solid fa-store me-1"></i>{{ $order->shop_name }}</span>
                        @endif
                        <span class="small text-muted d-block">{{ $order->customer_phone }}</span>
                        <span class="small text-muted">{{ collect([$order->city, $order->state])->filter()->join(', ') }}</span>
                    </td>
                    <td><span class="orders-cell-clamp">{{ $productLabels->join(', ') ?: '—' }}</span></td>
                    <td><span class="orders-cell-clamp">{{ $brandLabels->join(', ') ?: '—' }}</span></td>
                    <td><span class="fw-semibold">{{ $order->items_count }}</span></td>
                    <td><span class="fw-semibold">{{ \App\Support\Money::inr($order->total) }}</span></td>
                    <td><span class="badge {{ $statusClass }}">{{ ucfirst($order->status) }}</span></td>
                    <td><span class="badge {{ $payClass }}">{{ ucfirst($order->payment_status) }}</span></td>
                    <td>
                        @php
                            $byUser = $order->placedBy ?: $order->user;
                            if ($byUser) {
                                $byRole = $byUser->isSalesExecutive()
                                    ? 'Sales manager'
                                    : ($byUser->role === 'customer' ? 'Retailer' : $byUser->roleLabel());
                                $byName = $byUser->name;
                            } else {
                                $byRole = 'Retailer';
                                $byName = $order->customer_name ?: '—';
                            }
                        @endphp
                        <span class="text-muted">{{ $byRole }}</span> · {{ $byName }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                        <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this order?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
  const root = document.getElementById('shopByBrand');
  if (!root) return;
  const buttons = [...root.querySelectorAll('.brand-expand-btn')];
  const panels = [...root.querySelectorAll('.brand-subpanel')];
  const openPanel = (brandId) => {
    buttons.forEach((btn) => {
      const open = String(btn.dataset.brandId) === String(brandId);
      btn.classList.toggle('is-open', open);
      btn.classList.toggle('is-active', open);
    });
    panels.forEach((panel) => {
      const open = String(panel.dataset.parentId) === String(brandId);
      panel.classList.toggle('is-open', open);
      panel.hidden = !open;
    });
  };
  buttons.forEach((btn) => btn.addEventListener('click', () => {
    openPanel(btn.classList.contains('is-open') ? null : btn.dataset.brandId);
  }));
})();
initDataTable('#ordersTable', {
  scrollX: true,
  autoWidth: false,
  pageLength: 25,
  order: [[1, 'desc']],
  columnDefs: [{ orderable: false, targets: -1 }]
});
(() => {
  const btn = document.getElementById('toggleOrderFiltersBtn');
  const panel = document.getElementById('ordersFilterPanel');
  if (!btn || !panel) return;
  btn.addEventListener('click', () => {
    const open = panel.classList.toggle('is-open');
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
})();
</script>
@endpush
