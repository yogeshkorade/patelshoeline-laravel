@extends('layouts.frontend')
@section('title', 'Order '.$order->order_number)
@section('content')
@php
    $grouped = $order->items->groupBy(fn ($item) => $item->product_id ?: ($item->product_name ?: 'item-'.$item->id));
    $pairs = $order->items->sum('quantity');
    $articleCount = $grouped->count();
    $defaultUnit = $order->items->first()?->product?->unit ?: 'Pairs';
@endphp
<section class="page-hero no-print">
    <div class="container">
        <h1>Order {{ $order->order_number }}</h1>
        <p>{{ ucfirst(str_replace('_', ' ', $order->status)) }} · {{ $pairs }} {{ $defaultUnit }} · {{ $articleCount }} product{{ $articleCount === 1 ? '' : 's' }}</p>
    </div>
</section>
<section class="section no-print"><div class="container grid-2">
    <div class="panel">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        <div class="order-panel-head">
            <h2 style="margin:0">Products in this order</h2>
        </div>
        <div class="order-items-list">
            @foreach($grouped as $lines)
                @php
                    $first = $lines->first();
                    $p = $first->product;
                    $unit = $p->unit ?? $defaultUnit;
                    $brand = $first->brand_name
                        ?: $first->brand
                        ?: ($p?->brands?->pluck('name')->filter()->join(', ') ?: null)
                        ?: ($p?->brand ?: null);
                    $article = $first->product_name ?: ($p?->model_article ?: 'Product');
                    $sizeGroups = $lines->groupBy(fn ($item) => (string) ($item->size ?? ''));
                    $linePairs = $lines->sum('quantity');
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
                                {{ collect([$p?->sku ? 'SKU '.$p->sku : null, $sizeGroups->count().' size'.($sizeGroups->count() === 1 ? '' : 's'), $linePairs.' '.$unit, $lines->count().' colour'.($lines->count() === 1 ? '' : 's')])->filter()->implode(' · ') }}
                            </div>
                        </div>
                        <div class="order-item-amount">{{ $linePairs }} {{ $unit }}</div>
                    </div>
                    <div class="order-variant-list">
                        @foreach($sizeGroups as $sizeKey => $sizeLines)
                            <div class="order-size-block">
                                <div class="order-size-title">
                                    {{ $sizeKey !== '' ? 'Size '.$sizeKey : 'Standard size' }}
                                    <span>· {{ $sizeLines->count() }} colour{{ $sizeLines->count() === 1 ? '' : 's' }}</span>
                                </div>
                                @foreach($sizeLines as $item)
                                    @php
                                        $status = \App\Models\OrderItem::normalizeApprovalStatus($item->approval_status ?? null);
                                    @endphp
                                    <div class="order-variant-row">
                                        <span class="order-option-pill">{{ $item->color ?: 'Standard colour' }}</span>
                                        <span class="order-item-qty">{{ $item->quantity }} {{ $unit }}</span>
                                        <span class="order-status {{ $status === 'available' ? 'ok' : 'bad' }}">{{ $status === 'available' ? 'Available' : 'Not available' }}</span>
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
            <span>Total quantity</span>
            <strong>{{ $pairs }} {{ $defaultUnit }}</strong>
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

<style>
.order-panel-head{display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.7rem}
.order-items-list{display:flex;flex-direction:column;gap:.7rem}
.order-item-group{padding:.75rem;border:1px solid #e5e7eb;border-radius:12px;background:#f8fbff}
.order-item-head{display:flex;gap:.65rem;align-items:flex-start;margin-bottom:.45rem}
.order-item-thumb{width:46px;height:46px;border-radius:10px;background:#e8f1ff;color:#1a4fb8;font-weight:800;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
.order-item-thumb img{width:100%;height:100%;object-fit:cover}
.order-item-copy{flex:1;min-width:0}
.order-brand-tag{display:inline-block;background:#e8f1ff;color:#0f2a5c;font-size:.7rem;font-weight:800;letter-spacing:.02em;padding:.15rem .4rem;border-radius:6px;margin-bottom:.2rem}
.order-item-name{font-weight:800;color:#111827;line-height:1.25;font-size:.95rem}
.order-item-sub{margin-top:.12rem;color:#64748b;font-size:.76rem;font-weight:700}
.order-item-amount{color:#1a4fb8;font-weight:800;font-size:.95rem;white-space:nowrap}
.order-variant-list{display:flex;flex-direction:column;gap:.4rem;padding-left:3.5rem}
.order-size-block{background:#fff;border:1px solid #e8eef8;border-radius:10px;padding:.45rem .6rem}
.order-size-title{font-weight:800;color:#0f2a5c;font-size:.84rem;margin-bottom:.25rem}
.order-size-title span{color:#64748b;font-weight:700;font-size:.72rem}
.order-variant-row{display:flex;align-items:center;gap:.5rem;flex-wrap:nowrap;border-top:1px solid #f1f5f9;padding:.32rem 0}
.order-variant-row:first-of-type{border-top:0;padding-top:0}
.order-option-pill{display:inline-flex;align-items:center;background:#e8f1ff;border:1px solid #dbe7ff;color:#0f2a5c;font-size:.76rem;font-weight:700;padding:.15rem .45rem;border-radius:999px;max-width:42%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.order-item-qty{color:#0f2a5c;font-size:.8rem;font-weight:800;flex:1;min-width:0;white-space:nowrap}
.order-status{display:inline-flex;align-items:center;border-radius:7px;padding:.2rem .45rem;font-size:.72rem;font-weight:800;white-space:nowrap}
.order-status.ok{background:#ecfdf3;color:#15803d}
.order-status.bad{background:#fef2f2;color:#b91c1c}
.order-summary-panel .summary-total-box{display:flex;justify-content:space-between;align-items:center;background:#0f2a5c;color:#fff;border-radius:12px;padding:.85rem 1rem;margin-bottom:.75rem}
.order-summary-panel .summary-total-box span{opacity:.8;font-weight:700}
.order-summary-panel .summary-total-box strong{font-size:1.3rem}
.summary-rows{display:flex;flex-direction:column;gap:.5rem}
.summary-rows > div{display:flex;justify-content:space-between;gap:.75rem;border-bottom:1px solid #f1f5f9;padding-bottom:.4rem}
.summary-rows span{color:#64748b;font-size:.85rem;font-weight:600}
.summary-rows strong{color:#111827;font-size:.9rem;text-align:right}
@media (max-width:640px){.order-variant-list{padding-left:0}}
</style>
@endsection
