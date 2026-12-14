@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('page_icon', 'fa-solid fa-receipt')
@section('page_title', 'Order '.$order->order_number)
@section('page_subtitle', ucfirst($order->customer_type ?? 'individual').' · '.$order->created_at->format('d M Y H:i'))

@section('content')
<div class="page-actions no-print">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>All orders</a>
    <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-pen me-1"></i>Edit</a>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Invoice</button>
    <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Delete this order?')">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i>Delete</button>
    </form>
</div>

{{-- Screen UI --}}
<div class="no-print">
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="panel h-100 order-info-card">
                <div class="panel-head"><h2><i class="fa-solid fa-user"></i> Customer</h2></div>
                <div class="p-2">
                    <span class="badge text-bg-{{ ($order->customer_type ?? '') === 'shop' ? 'primary' : 'secondary' }} mb-2">{{ ucfirst($order->customer_type ?? 'individual') }}</span>
                    <div class="fw-semibold">{{ $order->customer_name }}</div>
                    @if($order->shop_name)<div class="small text-muted"><i class="fa-solid fa-store me-1"></i>{{ $order->shop_name }}</div>@endif
                    @if($order->gst_number)<div class="small">GST: {{ $order->gst_number }}</div>@endif
                    <div class="small mt-1">{{ $order->customer_email ?: '—' }} · {{ $order->customer_phone ?: '—' }}</div>
                    <div class="small text-muted">{{ collect([$order->city, $order->state])->filter()->join(', ') ?: '—' }}</div>
                    <div class="small mt-1">{{ $order->shipping_address }}</div>
                    @if($order->user)
                        <div class="small mt-2 pt-2 border-top">Linked: <strong>{{ $order->user->name }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="panel h-100 order-info-card">
                <div class="panel-head"><h2><i class="fa-solid fa-circle-info"></i> Summary</h2></div>
                <div class="p-2 order-summary-grid">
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
        <div class="col-lg-4">
            <div class="panel h-100 order-info-card">
                <div class="panel-head"><h2><i class="fa-solid fa-clipboard-check"></i> Update status</h2></div>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="p-2">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                @foreach(['pending','confirmed','shipped','delivered','cancelled'] as $status)
                                    <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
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

    @php
        $screenGrouped = collect($items)->groupBy(fn ($item) => $item->product_id ?: ($item->product_name ?: 'item-'.$item->id));
    @endphp
    <div class="panel orders-table-panel">
        <div class="panel-head d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mb-0"><i class="fa-solid fa-boxes-stacked"></i> Order items by product</h2>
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
        <div class="admin-order-groups p-3">
            @forelse($screenGrouped as $lines)
                @php
                    $first = $lines->first();
                    $p = $first->product;
                    $article = $p?->model_article ?: $first->product_name;
                    $brand = $p?->brands?->pluck('name')->filter()->join(', ') ?: ($p?->brand ?: ($first->brand_name ?: '—'));
                    $sizeGroups = $lines->groupBy(fn ($item) => (string) ($item->size ?? ''));
                    $pairs = $lines->sum('quantity');
                    $amount = $lines->sum('total');
                @endphp
                <article class="admin-product-card">
                    <div class="admin-product-head">
                        <div class="admin-product-thumb">
                            @if($p?->primary_image_url)
                                <img src="{{ $p->primary_image_url }}" alt="">
                            @else
                                <i class="fa-solid fa-shoe-prints"></i>
                            @endif
                        </div>
                        <div class="flex-grow-1">
                            <div class="admin-brand">{{ $brand }}</div>
                            <div class="admin-product-name">{{ $article }}</div>
                            <div class="admin-product-meta">
                                {{ $p?->sku ? 'SKU '.$p->sku.' · ' : '' }}{{ $sizeGroups->count() }} size group{{ $sizeGroups->count() === 1 ? '' : 's' }} · {{ $pairs }} pairs · ₹{{ number_format($amount, 0) }}
                            </div>
                            @if($p)
                                <a href="{{ route('admin.products.show', $p) }}" class="small">View product</a>
                            @endif
                        </div>
                    </div>
                    @foreach($sizeGroups as $sizeKey => $sizeLines)
                        <div class="admin-size-block">
                            <div class="admin-size-title">
                                {{ $sizeKey !== '' ? 'Size '.$sizeKey : 'Standard size' }}
                                <span>· {{ $sizeLines->count() }} colour{{ $sizeLines->count() === 1 ? '' : 's' }}</span>
                            </div>
                            @foreach($sizeLines as $item)
                                <div class="admin-variant-row">
                                    <span class="admin-pill">{{ $item->color ?: 'Standard colour' }}</span>
                                    <span class="text-muted">{{ $item->quantity }} pairs · ₹{{ number_format($item->price, 0) }}</span>
                                    <strong>₹{{ number_format($item->total, 0) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </article>
            @empty
                <div class="text-muted p-2">No items match this filter.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Invoice print layout (all items) --}}
<div id="orderInvoicePrint" class="order-invoice">
    <div class="inv-header">
        <div class="inv-brand">
            <img src="{{ asset('images/patel-shoe-line-logo.jpg') }}" alt="Patel Shoe Line" class="inv-logo">
            <div>
                <h1>Patel Shoe Line</h1>
                <p>Footwear wholesale &amp; retail partner</p>
            </div>
        </div>
        <div class="inv-meta">
            <div class="inv-title">INVOICE</div>
            <div><span>Invoice #</span><strong>{{ $order->order_number }}</strong></div>
            <div><span>Date</span><strong>{{ $order->created_at->format('d M Y') }}</strong></div>
            <div><span>Time</span><strong>{{ $order->created_at->format('h:i A') }}</strong></div>
            <div><span>Status</span><strong>{{ ucfirst($order->status) }}</strong></div>
            <div><span>Payment</span><strong>{{ ucfirst($order->payment_status) }}</strong></div>
        </div>
    </div>

    <div class="inv-parties">
        <div class="inv-box">
            <h3>Bill To</h3>
            <strong>{{ $order->customer_name }}</strong>
            @if($order->shop_name)<div>{{ $order->shop_name }}</div>@endif
            @if($order->gst_number)<div>GST: {{ $order->gst_number }}</div>@endif
            <div>{{ $order->customer_phone ?: '—' }}</div>
            <div>{{ $order->customer_email ?: '' }}</div>
            <div>{{ ucfirst($order->customer_type ?? 'individual') }} customer</div>
        </div>
        <div class="inv-box">
            <h3>Ship To</h3>
            <div>{{ $order->shipping_address }}</div>
            <div>{{ collect([$order->city, $order->state])->filter()->join(', ') }}</div>
        </div>
    </div>

    @php
        $invoiceGrouped = $order->items->groupBy(fn ($item) => $item->product_id ?: ($item->product_name ?: 'item-'.$item->id));
        $invIndex = 0;
    @endphp
    <table class="inv-table">
        <thead>
            <tr>
                <th style="width:36px">#</th>
                <th>Product / Details</th>
                <th>Brand</th>
                <th>SKU</th>
                <th class="num">Qty</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
        @foreach($invoiceGrouped as $lines)
            @php
                $invIndex++;
                $first = $lines->first();
                $p = $first->product;
                $article = $p?->model_article ?: $first->product_name;
                $brand = $p?->brands?->pluck('name')->filter()->join(', ') ?: ($p?->brand ?: ($first->brand_name ?: '—'));
                $sizeGroups = $lines->groupBy(fn ($item) => (string) ($item->size ?? ''));
                $pairs = $lines->sum('quantity');
                $amount = $lines->sum('total');
            @endphp
            <tr class="inv-product-row">
                <td>{{ $invIndex }}</td>
                <td>
                    <strong>{{ $article }}</strong>
                    @if($p?->categories?->count())
                        <div class="inv-sub">{{ $p->categories->pluck('name')->join(', ') }}</div>
                    @endif
                    <div class="inv-size-wrap">
                        @foreach($sizeGroups as $sizeKey => $sizeLines)
                            <div class="inv-size-block">
                                <div class="inv-size-label">{{ $sizeKey !== '' ? 'Size '.$sizeKey : 'Standard size' }} · {{ $sizeLines->count() }} colour{{ $sizeLines->count() === 1 ? '' : 's' }}</div>
                                @foreach($sizeLines as $item)
                                    <div class="inv-color-line">
                                        <span>{{ $item->color ?: 'Standard colour' }}</span>
                                        <span>{{ $item->quantity }} × ₹{{ number_format($item->price, 0) }}</span>
                                        <strong>₹{{ number_format($item->total, 0) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </td>
                <td>{{ $brand }}</td>
                <td>{{ $p?->sku ?: '—' }}</td>
                <td class="num">{{ $pairs }}</td>
                <td class="num"><strong>₹{{ number_format($amount, 2) }}</strong></td>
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
            <div><span>Items</span><strong>{{ $order->items->sum('quantity') }}</strong></div>
            <div><span>Subtotal</span><strong>₹{{ number_format($order->subtotal ?? $order->total, 2) }}</strong></div>
            <div class="inv-grand"><span>Grand Total</span><strong>₹{{ number_format($order->total, 2) }}</strong></div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.admin-order-groups{display:flex;flex-direction:column;gap:.85rem}
.admin-product-card{border:1px solid #e5e7eb;border-radius:12px;background:#f8fbff;padding:.9rem}
.admin-product-head{display:flex;gap:.8rem;align-items:flex-start;margin-bottom:.65rem}
.admin-product-thumb{width:52px;height:52px;border-radius:10px;background:#e8f1ff;display:grid;place-items:center;overflow:hidden;color:#1a4fb8;flex-shrink:0}
.admin-product-thumb img{width:100%;height:100%;object-fit:cover}
.admin-brand{display:inline-block;background:#e8f1ff;color:#0f2a5c;font-size:.72rem;font-weight:800;padding:.15rem .45rem;border-radius:6px;margin-bottom:.25rem}
.admin-product-name{font-weight:800;color:#111827}
.admin-product-meta{color:#64748b;font-size:.8rem;font-weight:600;margin-top:.15rem}
.admin-size-block{background:#fff;border:1px solid #e8eef8;border-radius:10px;padding:.55rem .7rem;margin-bottom:.45rem}
.admin-size-title{font-weight:800;color:#0f2a5c;font-size:.88rem;margin-bottom:.3rem}
.admin-size-title span{color:#64748b;font-size:.75rem;font-weight:700}
.admin-variant-row{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;border-top:1px solid #f1f5f9;padding:.35rem 0}
.admin-variant-row:first-of-type{border-top:0;padding-top:0}
.admin-pill{background:#e8f1ff;border:1px solid #dbe7ff;color:#0f2a5c;font-size:.78rem;font-weight:700;padding:.15rem .45rem;border-radius:999px}
.order-invoice { display: none; }
@media print {
  @page { size: A4; margin: 12mm; }
  html, body {
    background: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
  }
  body * { visibility: hidden !important; }
  .no-print { display: none !important; }
  #orderInvoicePrint, #orderInvoicePrint * { visibility: visible !important; }
  #orderInvoicePrint {
    display: block !important;
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    color: #111;
    font-size: 12px;
    line-height: 1.35;
  }
  .inv-header {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    border-bottom: 2px solid #1a4fb8;
    padding-bottom: 12px;
    margin-bottom: 14px;
  }
  .inv-brand { display: flex; gap: 12px; align-items: center; }
  .inv-logo { width: 54px; height: 54px; object-fit: cover; border-radius: 8px; }
  .inv-brand h1 { margin: 0; font-size: 20px; color: #1a4fb8; }
  .inv-brand p { margin: 2px 0 0; color: #555; font-size: 11px; }
  .inv-meta { text-align: right; min-width: 190px; }
  .inv-title {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: .08em;
    color: #1a4fb8;
    margin-bottom: 6px;
  }
  .inv-meta div { display: flex; justify-content: flex-end; gap: 10px; margin: 2px 0; }
  .inv-meta span { color: #666; min-width: 70px; text-align: left; }
  .inv-parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 14px;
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
  .inv-sub { color: #666; font-size: 10px; margin-top: 2px; }
  .inv-size-wrap { margin-top: 6px; }
  .inv-size-block {
    background: #f8fbff;
    border: 1px solid #dbe7ff;
    border-radius: 6px;
    padding: 5px 7px;
    margin-top: 4px;
  }
  .inv-size-label { font-weight: 800; color: #0f2a5c; font-size: 10px; margin-bottom: 2px; }
  .inv-color-line {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    font-size: 10px;
    border-top: 1px solid #e8eef8;
    padding: 2px 0;
  }
  .inv-color-line:first-of-type { border-top: 0; }
  .inv-product-row td { background: #fff; }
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
