@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('page_icon', 'fa-solid fa-receipt')
@section('page_title', 'Order '.$order->order_number)
@section('page_subtitle', ucfirst($order->customer_type ?? 'individual').' · '.$order->created_at->format('d M Y H:i'))

@php
    $orderStatuses = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'dispatched' => 'Dispatched',
        'in_transit' => 'In transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
    $invoiceShopName = old('shop_name', $order->shop_name ?: ($order->user?->shop_name ?: ''));
    $invoiceOwnerName = old('owner_name', $order->customer_name ?: ($order->user?->name ?: ''));
    $invoiceAddress = old('address', $order->shipping_address);
@endphp

@section('content')
<div class="page-actions no-print">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>All orders</a>
    <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-pen me-1"></i>Edit</a>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Invoice</button>
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadInvoiceModal"><i class="fa-solid fa-file-invoice me-1"></i>Upload invoice</button>
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addTrackingModal"><i class="fa-solid fa-truck me-1"></i>Add tracking</button>
    <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Delete this order?')">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i>Delete</button>
    </form>
</div>

{{-- Screen UI --}}
<div class="no-print">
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
    <div class="panel order-customer-hero mb-3">
        <div class="order-customer-top">
            <div class="order-customer-avatar">{{ strtoupper(substr($order->customer_name ?: ($order->shop_name ?: 'C'), 0, 1)) }}</div>
            <div class="order-customer-main">
                <div class="order-customer-name">
                    {{ $order->shop_name ?: ($order->user?->shop_name ?: $order->customer_name ?: 'Retailer') }}
                    <span class="badge text-bg-{{ ($order->customer_type ?? '') === 'shop' ? 'primary' : 'secondary' }}">{{ ucfirst($order->customer_type ?? 'individual') }}</span>
                </div>
                <div class="order-customer-sub">
                    {{ collect([
                        $order->customer_name && $order->shop_name ? 'Owner: '.$order->customer_name : null,
                        $order->customer_phone,
                        $order->customer_email,
                        $order->gst_number ? 'GST '.$order->gst_number : null,
                    ])->filter()->implode(' · ') }}
                </div>
            </div>
            <div class="order-customer-side">
                <div class="order-customer-label">Location</div>
                <div class="order-customer-value">{{ collect([$order->city, $order->state])->filter()->join(', ') ?: '—' }}</div>
            </div>
        </div>
        <div class="order-customer-footer">
            <div class="order-customer-address">
                <i class="fa-solid fa-location-dot"></i>
                <span>{{ $order->shipping_address ?: 'No shipping address' }}</span>
            </div>
            <div class="order-by-chip">
                <span class="order-by-label">Order by</span>
                <span class="order-by-role">{{ $byRole }}</span>
                <strong>{{ $byName }}</strong>
            </div>
        </div>
    </div>

    <div class="panel orders-table-panel mb-3">
        <div class="panel-head d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mb-0"><i class="fa-solid fa-boxes-stacked"></i> Order items · availability</h2>
        </div>
        <form method="GET" action="{{ route('admin.orders.show', $order) }}" class="orders-filter border-bottom">
            <div class="orders-filter-grid">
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
                <div class="orders-filter-actions">
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                    <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                </div>
            </div>
        </form>
        <div class="admin-qty-table-wrap p-3">
            <div class="table-responsive">
                <table class="admin-qty-table table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:44px">#</th>
                            <th>Article</th>
                            <th>Brand</th>
                            <th>Category</th>
                            <th>Color</th>
                            <th>Size</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">MRP</th>
                            <th>Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $idx => $item)
                            @php
                                $p = $item->product;
                                $article = $p?->model_article ?: ($p?->sku ?: $item->product_name);
                                $category = $p?->categories?->pluck('name')->filter()->join(', ')
                                    ?: ($p?->category?->name ?: '—');
                                $brand = $p?->brands?->pluck('name')->filter()->join(', ')
                                    ?: ($p?->brand ?: '—');
                                $status = \App\Models\OrderItem::normalizeApprovalStatus($item->approval_status);
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold">{{ $article }}</div>
                                    @if($p?->name && $p->name !== $article)
                                        <div class="small text-muted">{{ $p->name }}</div>
                                    @endif
                                </td>
                                <td>{{ $brand }}</td>
                                <td>{{ $category }}</td>
                                <td>{{ $item->color ?: '—' }}</td>
                                <td>{{ $item->size ?: '—' }}</td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="text-end fw-semibold">{{ \App\Support\Money::inr($item->price, 2) }}</td>
                                <td>
                                    <div class="avail-toggle">
                                        @foreach(['available' => 'Available', 'not_available' => 'Not available'] as $value => $label)
                                            <form method="POST" action="{{ route('admin.orders.items.status', [$order, $item]) }}" class="item-status-form">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="approval_status" value="{{ $value }}">
                                                <button
                                                    type="submit"
                                                    class="avail-btn {{ $status === $value ? ($value === 'available' ? 'on-ok' : 'on-bad') : '' }}"
                                                    @disabled($status === $value)
                                                >{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-muted text-center py-3">No items match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="panel h-100 order-info-card">
                <div class="panel-head"><h2><i class="fa-solid fa-circle-info"></i> Summary</h2></div>
                <div class="p-2 order-summary-grid order-summary-grid-wide">
                    <div><span class="text-muted">Order</span><strong>{{ $order->order_number }}</strong></div>
                    <div><span class="text-muted">Items</span><strong>{{ $order->items->count() }}</strong></div>
                    <div><span class="text-muted">Subtotal</span><strong>₹{{ number_format($order->subtotal ?? $order->total, 2) }}</strong></div>
                    <div><span class="text-muted">Total</span><strong>₹{{ number_format($order->total, 2) }}</strong></div>
                    <div><span class="text-muted">Created</span><strong>{{ $order->created_at->format('d M Y H:i') }}</strong></div>
                    <div><span class="text-muted">Updated</span><strong>{{ $order->updated_at->format('d M Y H:i') }}</strong></div>
                    @if($order->notes)
                        <div class="order-notes"><span class="text-muted">Notes</span><strong>{{ $order->notes }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel h-100 order-info-card">
                <div class="panel-head"><h2><i class="fa-solid fa-clipboard-check"></i> Update status</h2></div>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="p-2">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="form-label small mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                @foreach($orderStatuses as $value => $label)
                                    <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small mb-1">Payment</label>
                            <select name="payment_status" class="form-select form-select-sm">
                                @foreach(['unpaid','paid','refunded'] as $pay)
                                    <option value="{{ $pay }}" @selected($order->payment_status === $pay)>{{ ucfirst($pay) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary btn-sm w-100 mt-1">Save status</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Upload invoice popup --}}
<div class="modal fade no-print" id="uploadInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.invoices.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <input type="hidden" name="user_id" value="{{ $order->user_id }}">
                <input type="hidden" name="return_to_order" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-file-invoice me-2 text-primary"></i>Upload invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Invoice number</label>
                            <input type="text" name="invoice_number" class="form-control" value="{{ old('invoice_number') }}" placeholder="Auto if blank">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Invoice date</label>
                            <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Shop name</label>
                            <input type="text" name="shop_name" class="form-control" value="{{ $invoiceShopName }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Owner name</label>
                            <input type="text" name="owner_name" class="form-control" value="{{ $invoiceOwnerName }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', 'Invoice for '.$order->order_number) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control">{{ $invoiceAddress }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">File *</label>
                            <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add tracking popup --}}
<div class="modal fade no-print" id="addTrackingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.trackings.store') }}">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <input type="hidden" name="user_id" value="{{ $order->user_id }}">
                <input type="hidden" name="return_to_order" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-truck me-2 text-primary"></i>Add tracking</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @php
                        $orderTransports = $transports ?? collect();
                        $orderTransportList = $orderTransports->map(fn ($t) => [
                            'id' => $t->id,
                            'name' => $t->name,
                            'contact' => $t->contact,
                            'vehicle_number' => $t->vehicle_number,
                            'driver_name' => $t->driver_name,
                            'driver_phone' => $t->driver_phone,
                        ])->values();
                    @endphp
                    <p class="small text-muted mb-3">Order status is managed in the Update status card (includes dispatched / in transit / out for delivery).</p>
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Transport</label>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <label class="chip"><input type="radio" name="transport_mode" value="pick" id="ordModePick" checked> <span>Select existing</span></label>
                                <label class="chip"><input type="radio" name="transport_mode" value="new" id="ordModeNew"> <span>Add new</span></label>
                                <a href="{{ route('admin.transports.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Manage</a>
                            </div>
                            <div id="ordPickBlock">
                                <select id="ordTransportSelect" class="form-select">
                                    <option value="">Choose transport…</option>
                                    @foreach($orderTransports as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Transport name</label>
                            <input type="text" name="transport_name" id="ord_transport_name" class="form-control" value="{{ old('transport_name', $lastTransport->name ?? $lastTransport->transport_name ?? '') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Transport number</label>
                            <input type="text" name="transport_contact" id="ord_transport_contact" class="form-control" value="{{ old('transport_contact', $lastTransport->contact ?? $lastTransport->transport_contact ?? '') }}" placeholder="Transport phone / number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">LR / PR number</label>
                            <input type="text" name="lr_number" class="form-control" value="{{ old('lr_number') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dispatch date</label>
                            <input type="date" name="dispatch_date" class="form-control" value="{{ old('dispatch_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $order->shipping_address) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Vehicle number</label>
                            <input type="text" name="vehicle_number" id="ord_vehicle_number" class="form-control" value="{{ old('vehicle_number', $lastTransport->vehicle_number ?? '') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Driver name</label>
                            <input type="text" name="driver_name" id="ord_driver_name" class="form-control" value="{{ old('driver_name', $lastTransport->driver_name ?? '') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Driver phone</label>
                            <input type="text" name="driver_phone" id="ord_driver_phone" class="form-control" value="{{ old('driver_phone', $lastTransport->driver_phone ?? '') }}">
                        </div>
                        <div class="col-12" id="ordSaveTransportWrap" style="display:none">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="save_transport" value="1" id="ord_save_transport" checked>
                                <label class="form-check-label" for="ord_save_transport">Also save to transport list</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save tracking</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Invoice print layout (all items) --}}
<div id="orderInvoicePrint" class="order-invoice">
    <div class="inv-header">
        <div class="inv-brand">
            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="inv-logo">
            <div>
                <h1>{{ config('brand.name') }}</h1>
                <p>{{ config('brand.tagline') }}</p>
            </div>
        </div>
        <div class="inv-meta">
            <div class="inv-title">INVOICE</div>
            <div class="inv-meta-card">
                <div><span>Invoice #</span><strong>{{ $order->order_number }}</strong></div>
                <div><span>Date</span><strong>{{ $order->created_at->format('d M Y') }}</strong></div>
                <div><span>Time</span><strong>{{ $order->created_at->format('h:i A') }}</strong></div>
                <div><span>Status</span><strong>{{ $orderStatuses[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</strong></div>
                <div><span>Payment</span><strong>{{ ucfirst($order->payment_status) }}</strong></div>
                <div><span>Retailer</span><strong>{{ $order->shop_name ?: $order->customer_name }}</strong></div>
                <div><span>Phone</span><strong>{{ $order->customer_phone ?: '—' }}</strong></div>
                <div><span>City</span><strong>{{ collect([$order->city, $order->state])->filter()->join(', ') ?: '—' }}</strong></div>
            </div>
        </div>
    </div>

    <div class="inv-parties">
        <div class="inv-box">
            <h3>{{ config('brand.name') }}</h3>
            <div>{{ config('brand.address') }}</div>
            @if(config('brand.phone'))<div>Ph: {{ config('brand.phone') }}</div>@endif
            @if(config('brand.email'))<div>{{ config('brand.email') }}</div>@endif
        </div>
        <div class="inv-box">
            <h3>Bill To</h3>
            <strong>{{ $order->shop_name ?: $order->customer_name }}</strong>
            @if($order->shop_name && $order->customer_name && $order->shop_name !== $order->customer_name)
                <div>{{ $order->customer_name }}</div>
            @endif
            <div>{{ $order->shipping_address }}</div>
            <div>{{ collect([$order->city, $order->state])->filter()->join(', ') }}</div>
            @if($order->gst_number)<div>GST: {{ $order->gst_number }}</div>@endif
            <div>{{ $order->customer_phone ?: '—' }}</div>
            @if($order->customer_email)<div>{{ $order->customer_email }}</div>@endif
        </div>
    </div>

    <table class="inv-table">
        <thead>
            <tr>
                <th>Order name</th>
                <th>Brand</th>
                <th>Color</th>
                <th>Size</th>
                <th class="num">Quantity</th>
                <th class="num">MRP</th>
            </tr>
        </thead>
        <tbody>
        @foreach($order->items as $item)
            @php
                $p = $item->product;
                $article = $p?->model_article ?: ($item->product_name ?: '—');
                $brand = $item->brand_name
                    ?: ($item->brand ?? null)
                    ?: ($p?->brands?->pluck('name')->filter()->implode(', ') ?: ($p?->brand ?: '—'));
            @endphp
            <tr>
                <td>{{ $article }}</td>
                <td>{{ $brand }}</td>
                <td>{{ $item->color ?: '—' }}</td>
                <td>{{ $item->size ?: '—' }}</td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ \App\Support\Money::inr($item->price, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="inv-footer">
        <div class="inv-notes">
            @if($order->notes)
                <h3>Notes</h3>
                <p>{{ $order->notes }}</p>
            @else
                <p class="inv-thanks">Thank you for your business.</p>
            @endif
        </div>
        <div class="inv-totals">
            <div class="inv-grand"><span>Total pairs</span><strong>{{ $order->items->sum('quantity') }}</strong></div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.order-customer-hero{
  padding:.85rem 1rem;border:1px solid #dbe7f5;border-radius:12px;background:linear-gradient(180deg,#f8fbff,#fff);
}
.order-customer-top{display:flex;gap:.85rem;align-items:center;flex-wrap:wrap}
.order-customer-avatar{
  width:46px;height:46px;border-radius:12px;background:#1a4fb8;color:#fff;display:grid;place-items:center;
  font-weight:800;font-size:1.1rem;flex:none;
}
.order-customer-main{flex:1;min-width:220px}
.order-customer-name{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;font-size:1.05rem;font-weight:800;color:#0f172a}
.order-customer-sub{margin-top:.2rem;color:#64748b;font-size:.82rem;font-weight:600;line-height:1.35}
.order-customer-side{min-width:120px}
.order-customer-label{font-size:.68rem;font-weight:700;text-transform:uppercase;color:#94a3b8;letter-spacing:.03em}
.order-customer-value{font-weight:800;color:#0f172a;font-size:.9rem}
.order-customer-footer{
  margin-top:.7rem;padding-top:.65rem;border-top:1px dashed #d7e3f2;
  display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;
}
.order-by-chip{
  display:inline-flex;align-items:center;gap:.45rem;flex-wrap:wrap;flex:none;
  background:#eef4ff;border:1px solid #d6e4ff;border-radius:999px;padding:.28rem .7rem .28rem .35rem;
}
.order-by-label{
  background:#1a4fb8;color:#fff;font-size:.66rem;font-weight:800;text-transform:uppercase;
  letter-spacing:.03em;border-radius:999px;padding:.2rem .5rem;
}
.order-by-role{color:#64748b;font-size:.78rem;font-weight:700}
.order-by-chip strong{color:#0f172a;font-size:.86rem}
.order-customer-address{
  display:flex;gap:.45rem;align-items:flex-start;flex:1;min-width:180px;
  color:#334155;font-size:.84rem;font-weight:600;
}
.order-customer-address i{color:#1a4fb8;margin-top:.15rem}
.admin-qty-table-wrap{padding-top:.75rem}
.admin-qty-table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #cfe0f5;border-radius:12px;overflow:hidden;background:#fff}
.admin-qty-table thead th{background:#d9ebff;color:#0f172a;font-weight:800;font-size:.88rem;padding:.7rem .85rem;border-bottom:1px solid #c5daf5;text-align:left;white-space:nowrap}
.admin-qty-table tbody td{padding:.65rem .85rem;border-bottom:1px solid #e8eef8;color:#111827;font-weight:600;font-size:.9rem;vertical-align:middle}
.admin-qty-table tbody tr:last-child td{border-bottom:0}
.item-status-form{margin:0}
.avail-toggle{display:flex;gap:.35rem;flex-wrap:wrap}
.avail-btn{border:1px solid #dbe3ef;background:#f8fafc;color:#64748b;font-weight:800;font-size:.78rem;border-radius:8px;padding:.35rem .65rem;cursor:pointer}
.avail-btn.on-ok{background:#ecfdf3;border-color:#86efac;color:#15803d}
.avail-btn.on-bad{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.avail-btn:disabled{cursor:default;opacity:1}
.order-invoice { display: none; }
@media print {
  @page { size: A4; margin: 8mm; }
  html, body, .admin-shell, .admin-main {
    background: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
  }
  .admin-sidebar, .admin-header, .admin-footer, .admin-overlay, .no-print { display: none !important; }
  .admin-main > *:not(#orderInvoicePrint) { display: none !important; }
  #orderInvoicePrint {
    display: block !important;
    position: static !important;
    width: 100%;
    color: #111;
    font-size: 11px;
    line-height: 1.3;
  }
  .inv-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    border-bottom: 2px solid #1a4fb8;
    padding: 0 0 8px;
    margin: 0 0 8px;
  }
  .inv-brand { display: flex; gap: 8px; align-items: flex-start; }
  .inv-logo {
    width: 72px; height: 48px; padding: 4px; box-sizing: border-box;
    object-fit: contain; background: #fff; border-radius: 6px;
  }
  .inv-brand h1 { margin: 0; font-size: 20px; color: #1a4fb8; }
  .inv-brand p { margin: 2px 0 0; color: #555; font-size: 11px; }
  .inv-meta { text-align: right; min-width: 210px; }
  .inv-title {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: .08em;
    color: #1a4fb8;
    margin-bottom: 8px;
  }
  .inv-meta-card {
    border: 1px solid #d7e0ef;
    border-radius: 8px;
    background: #f8fbff;
    padding: 8px 10px;
    text-align: left;
  }
  .inv-meta-card div { display: flex; justify-content: space-between; gap: 12px; margin: 3px 0; }
  .inv-meta-card span { color: #64748b; min-width: 70px; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; }
  .inv-meta-card strong { color: #0f172a; font-size: 11px; text-align: right; }
  .inv-parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin: 0 0 8px;
    align-items: start;
  }
  .inv-box {
    border: 1px solid #d7e0ef;
    border-radius: 8px;
    padding: 10px 12px;
    background: #f8fbff;
  }
  .inv-box h3 {
    margin: 0 0 6px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #1a4fb8;
  }
  .inv-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
  }
  .inv-table thead { display: table-header-group; }
  .inv-table tfoot { display: table-footer-group; }
  .inv-table tr { page-break-inside: avoid; break-inside: avoid; }
  .inv-table th, .inv-table td {
    border: 1px solid #cfd8e6;
    padding: 7px 8px;
    vertical-align: top;
    word-wrap: break-word;
  }
  .inv-table th {
    background: #1a4fb8;
    color: #fff;
    font-size: 11px;
    text-align: left;
  }
  .inv-table .num { text-align: right; white-space: nowrap; }
  .inv-table td { font-size: 11px; }
  .inv-footer {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    margin-top: 14px;
    page-break-inside: avoid;
  }
  .inv-notes { flex: 1; }
  .inv-notes h3 { margin: 0 0 4px; font-size: 11px; color: #1a4fb8; text-transform: uppercase; }
  .inv-notes p, .inv-thanks { margin: 0; color: #444; }
  .inv-totals {
    min-width: 220px;
    border: 1px solid #cfd8e6;
    border-radius: 8px;
    overflow: hidden;
  }
  .inv-totals div {
    display: flex;
    justify-content: space-between;
    padding: 8px 10px;
    border-bottom: 1px solid #e6ebf3;
  }
  .inv-totals div:last-child { border-bottom: 0; }
  .inv-grand { background: #1a4fb8; color: #fff; font-size: 14px; }
  .inv-grand span, .inv-grand strong { color: #fff; }
}
</style>
@endpush

@push('scripts')
@php
    $jsOrderTransports = ($transports ?? collect())->map(fn ($t) => [
        'id' => $t->id,
        'name' => $t->name,
        'contact' => $t->contact,
        'vehicle_number' => $t->vehicle_number,
        'driver_name' => $t->driver_name,
        'driver_phone' => $t->driver_phone,
    ])->values();
@endphp
<script>
(() => {
  const list = @json($jsOrderTransports);
  const byId = Object.fromEntries(list.map((t) => [String(t.id), t]));
  const sel = document.getElementById('ordTransportSelect');
  const pickBlock = document.getElementById('ordPickBlock');
  const saveWrap = document.getElementById('ordSaveTransportWrap');
  const fields = {
    name: document.getElementById('ord_transport_name'),
    contact: document.getElementById('ord_transport_contact'),
    vehicle_number: document.getElementById('ord_vehicle_number'),
    driver_name: document.getElementById('ord_driver_name'),
    driver_phone: document.getElementById('ord_driver_phone'),
  };

  function applyTransport(t) {
    if (!t) return;
    fields.name.value = t.name || '';
    fields.contact.value = t.contact || '';
    fields.vehicle_number.value = t.vehicle_number || '';
    fields.driver_name.value = t.driver_name || '';
    fields.driver_phone.value = t.driver_phone || '';
  }

  function setMode(mode) {
    const pick = mode === 'pick';
    if (pickBlock) pickBlock.style.display = pick ? '' : 'none';
    if (saveWrap) saveWrap.style.display = pick ? 'none' : '';
    Object.values(fields).forEach((el) => { if (el) el.readOnly = pick; });
    if (!pick) {
      Object.values(fields).forEach((el) => { if (el) el.value = ''; });
      if (sel) sel.value = '';
    } else if (sel?.value && byId[sel.value]) {
      applyTransport(byId[sel.value]);
    }
  }

  sel?.addEventListener('change', () => applyTransport(byId[sel.value]));
  document.getElementById('ordModePick')?.addEventListener('change', () => setMode('pick'));
  document.getElementById('ordModeNew')?.addEventListener('change', () => setMode('new'));

  if (list.length) {
    if (sel && !sel.value) sel.selectedIndex = 1;
    if (sel?.value) applyTransport(byId[sel.value]);
    setMode('pick');
  } else {
    document.getElementById('ordModeNew') && (document.getElementById('ordModeNew').checked = true);
    setMode('new');
  }
})();
</script>
@endpush
