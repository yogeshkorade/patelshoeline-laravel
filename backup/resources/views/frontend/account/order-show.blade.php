@extends('layouts.frontend')
@section('title', 'Order '.$order->order_number)
@section('content')
@php
    $grouped = $order->items->groupBy(fn ($item) => $item->product_id ?: ($item->product_name ?: 'item-'.$item->id));
    $pairs = $order->items->sum('quantity');
    $articleCount = $grouped->count();
@endphp
<section class="page-hero no-print">
    <div class="container">
        <h1>Order {{ $order->order_number }}</h1>
        <p>{{ ucfirst(str_replace('_', ' ', $order->status)) }} · {{ ucfirst($order->payment_status ?: 'unpaid') }} · {{ $pairs }} pairs · {{ $articleCount }} product{{ $articleCount === 1 ? '' : 's' }}</p>
    </div>
</section>
<section class="section no-print"><div class="container grid-2">
    <div class="panel">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        <div class="order-panel-head">
            <h2 style="margin:0">Products in this order</h2>
            <button type="button" class="btn btn-outline btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Print invoice</button>
        </div>
        <div class="order-items-list">
            @foreach($grouped as $lines)
                @php
                    $first = $lines->first();
                    $p = $first->product;
                    $brand = $first->brand_name
                        ?: $first->brand
                        ?: ($p?->brands?->pluck('name')->filter()->join(', ') ?: null)
                        ?: ($p?->brand ?: null);
                    $article = $first->product_name ?: ($p?->model_article ?: 'Product');
                    $sizeGroups = $lines->groupBy(fn ($item) => (string) ($item->size ?? ''));
                    $linePairs = $lines->sum('quantity');
                    $lineTotal = $lines->sum(fn ($item) => $item->total ?? ($item->quantity * $item->price));
                    $image = $p?->primary_image_url;
                @endphp
                <article class="order-item-group">
                    <div class="order-item-head">
                        <div class="order-item-thumb">
                            @if($image)
                                <img src="{{ $image }}" alt="">
                            @else
                                {{ strtoupper(substr($article, 0, 1)) }}
                            @endif
                        </div>
                        <div class="order-item-copy">
                            @if($brand)<span class="order-brand-tag">{{ $brand }}</span>@endif
                            <div class="order-item-name">{{ $article }}</div>
                            <div class="order-item-sub">
                                {{ $p?->sku ? 'SKU '.$p->sku.' · ' : '' }}{{ $sizeGroups->count() }} size group{{ $sizeGroups->count() === 1 ? '' : 's' }} · {{ $linePairs }} pairs
                            </div>
                        </div>
                        <div class="order-item-amount">₹{{ number_format($lineTotal, 0) }}</div>
                    </div>
                    <div class="order-variant-list">
                        @foreach($sizeGroups as $sizeKey => $sizeLines)
                            <div class="order-size-block">
                                <div class="order-size-title">
                                    {{ $sizeKey !== '' ? 'Size '.$sizeKey : 'Standard size' }}
                                    <span>· {{ $sizeLines->count() }} colour{{ $sizeLines->count() === 1 ? '' : 's' }}</span>
                                </div>
                                @foreach($sizeLines as $item)
                                    <div class="order-variant-row">
                                        <span class="order-option-pill">{{ $item->color ?: 'Standard colour' }}</span>
                                        <span class="order-item-qty">{{ $item->quantity }} pairs · ₹{{ number_format($item->price ?? 0, 0) }}</span>
                                        <strong class="order-item-total">₹{{ number_format($item->total ?? 0, 0) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    <div class="panel order-summary-panel">
        <h2 style="margin-top:0">Order summary</h2>
        <div class="summary-total-box">
            <span>Grand total</span>
            <strong>₹{{ number_format($order->total ?? 0, 0) }}</strong>
        </div>
        <div class="summary-rows">
            <div><span>Shop / Business</span><strong>{{ $order->shop_name ?: '—' }}</strong></div>
            <div><span>Contact</span><strong>{{ $order->customer_name ?: '—' }}</strong></div>
            <div><span>Phone</span><strong>{{ $order->customer_phone ?: '—' }}</strong></div>
            <div><span>GST</span><strong>{{ $order->gst_number ?: '—' }}</strong></div>
            <div><span>Ship to</span><strong>{{ $order->shipping_address ?: '—' }}</strong></div>
            <div><span>Notes</span><strong>{{ $order->notes ?: '—' }}</strong></div>
            <div><span>Placed</span><strong>{{ $order->created_at?->format('d M Y, h:i A') }}</strong></div>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem">
            <a href="{{ route('account.orders') }}" class="btn btn-outline">Back to orders</a>
            <a href="{{ route('account.orders.create') }}" class="btn btn-primary">Place another</a>
        </div>
    </div>
</div></section>

{{-- Print invoice --}}
<div id="orderInvoicePrint" class="order-invoice">
    <div class="inv-header">
        <div class="inv-brand">
            <div>
                <h1>Patel Shoe Line</h1>
                <p>Footwear wholesale &amp; retail partner</p>
            </div>
        </div>
        <div class="inv-meta">
            <div class="inv-title">INVOICE</div>
            <div><span>Invoice #</span><strong>{{ $order->order_number }}</strong></div>
            <div><span>Date</span><strong>{{ $order->created_at?->format('d M Y') }}</strong></div>
            <div><span>Status</span><strong>{{ ucfirst($order->status) }}</strong></div>
            <div><span>Payment</span><strong>{{ ucfirst($order->payment_status ?: 'unpaid') }}</strong></div>
        </div>
    </div>
    <div class="inv-parties">
        <div class="inv-box">
            <h3>Bill To</h3>
            <strong>{{ $order->shop_name ?: $order->customer_name }}</strong>
            @if($order->shop_name && $order->customer_name)<div>{{ $order->customer_name }}</div>@endif
            @if($order->gst_number)<div>GST: {{ $order->gst_number }}</div>@endif
            <div>{{ $order->customer_phone ?: '—' }}</div>
        </div>
        <div class="inv-box">
            <h3>Ship To</h3>
            <div>{{ $order->shipping_address ?: '—' }}</div>
            <div>{{ collect([$order->city, $order->state])->filter()->join(', ') }}</div>
        </div>
    </div>
    @php $invIndex = 0; @endphp
    <table class="inv-table">
        <thead>
            <tr>
                <th style="width:36px">#</th>
                <th>Product / Details</th>
                <th class="num">Qty</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
        @foreach($grouped as $lines)
            @php
                $invIndex++;
                $first = $lines->first();
                $p = $first->product;
                $article = $first->product_name ?: ($p?->model_article ?: 'Product');
                $brand = $first->brand_name ?: ($p?->brands?->pluck('name')->filter()->join(', ') ?: ($p?->brand ?: ''));
                $sizeGroups = $lines->groupBy(fn ($item) => (string) ($item->size ?? ''));
                $linePairs = $lines->sum('quantity');
                $lineTotal = $lines->sum(fn ($item) => $item->total ?? ($item->quantity * $item->price));
            @endphp
            <tr>
                <td>{{ $invIndex }}</td>
                <td>
                    @if($brand)<div class="inv-brand-tag">{{ $brand }}</div>@endif
                    <strong>{{ $article }}</strong>
                    @if($p?->sku)<div class="inv-sub">SKU {{ $p->sku }}</div>@endif
                    <div class="inv-size-wrap">
                        @foreach($sizeGroups as $sizeKey => $sizeLines)
                            <div class="inv-size-block">
                                <div class="inv-size-label">{{ $sizeKey !== '' ? 'Size '.$sizeKey : 'Standard size' }} · {{ $sizeLines->count() }} colour{{ $sizeLines->count() === 1 ? '' : 's' }}</div>
                                @foreach($sizeLines as $item)
                                    <div class="inv-color-line">
                                        <span>{{ $item->color ?: 'Standard colour' }}</span>
                                        <span>{{ $item->quantity }} × ₹{{ number_format($item->price ?? 0, 0) }}</span>
                                        <strong>₹{{ number_format($item->total ?? 0, 0) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </td>
                <td class="num">{{ $linePairs }}</td>
                <td class="num"><strong>₹{{ number_format($lineTotal, 0) }}</strong></td>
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
                <p class="inv-thanks">Thank you for ordering with Patel Shoe Line.</p>
            @endif
        </div>
        <div class="inv-totals">
            <div><span>Products</span><strong>{{ $articleCount }}</strong></div>
            <div><span>Pairs</span><strong>{{ $pairs }}</strong></div>
            <div class="inv-grand"><span>Grand Total</span><strong>₹{{ number_format($order->total ?? 0, 0) }}</strong></div>
        </div>
    </div>
</div>

<style>
.order-panel-head{display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.85rem}
.order-items-list{display:flex;flex-direction:column;gap:.85rem}
.order-item-group{padding:.9rem;border:1px solid #e5e7eb;border-radius:14px;background:#f8fbff}
.order-item-head{display:flex;gap:.75rem;align-items:flex-start;margin-bottom:.55rem}
.order-item-thumb{width:52px;height:52px;border-radius:12px;background:#e8f1ff;color:#1a4fb8;font-weight:800;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
.order-item-thumb img{width:100%;height:100%;object-fit:cover}
.order-item-copy{flex:1;min-width:0}
.order-brand-tag{display:inline-block;background:#e8f1ff;color:#0f2a5c;font-size:.72rem;font-weight:800;letter-spacing:.02em;padding:.2rem .45rem;border-radius:7px;margin-bottom:.3rem}
.order-item-name{font-weight:800;color:#111827;line-height:1.25}
.order-item-sub{margin-top:.15rem;color:#64748b;font-size:.78rem;font-weight:700}
.order-item-amount{color:#1a4fb8;font-weight:800;font-size:1rem;white-space:nowrap}
.order-variant-list{display:flex;flex-direction:column;gap:.55rem;padding-left:3.9rem}
.order-size-block{background:#fff;border:1px solid #e8eef8;border-radius:12px;padding:.55rem .65rem}
.order-size-title{font-weight:800;color:#0f2a5c;font-size:.88rem;margin-bottom:.35rem}
.order-size-title span{color:#64748b;font-weight:700;font-size:.75rem}
.order-variant-row{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;border-top:1px solid #f1f5f9;padding:.4rem 0}
.order-variant-row:first-of-type{border-top:0;padding-top:0}
.order-option-pill{display:inline-flex;align-items:center;background:#e8f1ff;border:1px solid #dbe7ff;color:#0f2a5c;font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:999px}
.order-item-qty{color:#64748b;font-size:.82rem;font-weight:600;flex:1}
.order-item-total{color:#1a4fb8;font-size:.92rem;white-space:nowrap}
.order-summary-panel .summary-total-box{display:flex;justify-content:space-between;align-items:center;background:#0f2a5c;color:#fff;border-radius:12px;padding:.9rem 1rem;margin-bottom:.85rem}
.order-summary-panel .summary-total-box span{opacity:.8;font-weight:700}
.order-summary-panel .summary-total-box strong{font-size:1.35rem}
.summary-rows{display:flex;flex-direction:column;gap:.55rem}
.summary-rows > div{display:flex;justify-content:space-between;gap:.75rem;border-bottom:1px solid #f1f5f9;padding-bottom:.45rem}
.summary-rows span{color:#64748b;font-size:.85rem;font-weight:600}
.summary-rows strong{color:#111827;font-size:.9rem;text-align:right}
.order-invoice{display:none}
@media (max-width:640px){.order-variant-list{padding-left:0}}
@media print {
  @page { size: A4; margin: 12mm; }
  body * { visibility: hidden !important; }
  .no-print { display: none !important; }
  #orderInvoicePrint, #orderInvoicePrint * { visibility: visible !important; }
  #orderInvoicePrint {
    display: block !important;
    position: absolute; left: 0; top: 0; width: 100%;
    color: #111; font-size: 12px; line-height: 1.35;
  }
  .inv-header{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #1a4fb8;padding-bottom:12px;margin-bottom:14px}
  .inv-brand h1{margin:0;font-size:20px;color:#1a4fb8}
  .inv-brand p{margin:2px 0 0;color:#555;font-size:11px}
  .inv-meta{text-align:right;min-width:180px}
  .inv-title{font-size:22px;font-weight:800;letter-spacing:.08em;color:#1a4fb8;margin-bottom:6px}
  .inv-meta div{display:flex;justify-content:flex-end;gap:10px;margin:2px 0}
  .inv-meta span{color:#666;min-width:70px;text-align:left}
  .inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px}
  .inv-box{border:1px solid #d7e0ef;border-radius:8px;padding:10px 12px;background:#f8fbff}
  .inv-box h3{margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#1a4fb8}
  .inv-table{width:100%;border-collapse:collapse}
  .inv-table th,.inv-table td{border:1px solid #cfd8e6;padding:7px 8px;vertical-align:top}
  .inv-table th{background:#1a4fb8;color:#fff;font-size:11px;text-align:left}
  .inv-table .num{text-align:right;white-space:nowrap}
  .inv-brand-tag{font-size:10px;font-weight:800;color:#1a4fb8;text-transform:uppercase;margin-bottom:2px}
  .inv-sub{color:#666;font-size:10px;margin-top:2px}
  .inv-size-wrap{margin-top:6px}
  .inv-size-block{background:#f8fbff;border:1px solid #dbe7ff;border-radius:6px;padding:5px 7px;margin-top:4px}
  .inv-size-label{font-weight:800;color:#0f2a5c;font-size:10px;margin-bottom:2px}
  .inv-color-line{display:flex;justify-content:space-between;gap:8px;font-size:10px;border-top:1px solid #e8eef8;padding:2px 0}
  .inv-color-line:first-of-type{border-top:0}
  .inv-footer{display:flex;justify-content:space-between;gap:16px;margin-top:14px}
  .inv-notes h3{margin:0 0 4px;font-size:11px;color:#1a4fb8;text-transform:uppercase}
  .inv-notes p,.inv-thanks{margin:0;color:#444}
  .inv-totals{min-width:220px;border:1px solid #cfd8e6;border-radius:8px;overflow:hidden}
  .inv-totals div{display:flex;justify-content:space-between;padding:8px 10px;border-bottom:1px solid #e6ebf3}
  .inv-totals div:last-child{border-bottom:0}
  .inv-grand{background:#1a4fb8;color:#fff;font-size:14px}
  .inv-grand span,.inv-grand strong{color:#fff}
}
</style>
@endsection
