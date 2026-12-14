@extends('layouts.frontend')
@section('title', $product->model_article ?: $product->name)
@section('content')
@php
    $sizes = $product->sizeOptions->pluck('name')->filter()->values();
    $colors = $product->colorOptions->pluck('name')->filter()->values();
    $canOrder = auth()->check() && auth()->user()->role === 'customer';
@endphp
<section class="section"><div class="container grid-2">
    <div class="panel">
        <div class="thumb" style="aspect-ratio:1;background:#eef4ff;border-radius:12px;overflow:hidden;display:grid;place-items:center">
            @if($product->primary_image_url)
                <img src="{{ $product->primary_image_url }}" alt="" style="width:100%;height:100%;object-fit:cover">
            @else
                <div class="product-placeholder lg" style="width:100%;height:100%"><i class="fa-solid fa-shoe-prints"></i></div>
            @endif
        </div>
        @if($product->images->count() > 1)
            <div style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap">
                @foreach($product->images as $img)
                    <img src="{{ $img->url }}" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb">
                @endforeach
            </div>
        @endif
    </div>
    <div class="panel">
        <div class="badge">{{ $product->brands->pluck('name')->join(', ') ?: 'Patel Shoe Line' }}</div>
        <h1 style="margin:.5rem 0">{{ $product->model_article ?: $product->name }}</h1>
        <p class="price" style="font-size:1.4rem;margin:0 0 .8rem">₹{{ number_format($product->effective_price, 0) }} <span style="font-size:.9rem;color:#64748b;font-weight:600">per pair</span></p>
        <p>{{ $product->description ?: 'Quality footwear for retail and shop partners.' }}</p>
        <p><strong>SKU:</strong> {{ $product->sku ?: '—' }}</p>
        <p><strong>Categories:</strong> {{ $product->categories->pluck('name')->join(', ') ?: '—' }}</p>
        <p><strong>Gender:</strong> {{ $product->genders->pluck('name')->join(', ') ?: '—' }}</p>
        <p><strong>Styles:</strong> {{ $product->styles->pluck('name')->join(', ') ?: '—' }}</p>
        @if($product->sku)
            <div class="panel" style="margin:1rem 0;padding:.9rem;text-align:center;background:#f8fbff">
                <svg id="productBarcode"></svg>
                <div style="font-size:.8rem;color:#6c757d;margin-top:.25rem">Scan this barcode in Scan Order</div>
            </div>
        @endif

        @if($canOrder)
            <div class="variant-box" id="variantBox"
                 data-product-id="{{ $product->id }}"
                 data-price="{{ (float) $product->effective_price }}"
                 data-min-qty="6"
                 data-sizes='@json($sizes)'
                 data-colors='@json($colors)'>
                <h3 style="margin:0 0 .35rem">Build by size groups</h3>
                <p class="variant-help">Example: Size 5 with 1 colour, Size 6 with 2 colours — one size per group (min qty 6 each).</p>
                <div id="sizeDupMsg" class="size-dup-msg" hidden></div>
                <div id="sizeGroups"></div>
                <button type="button" class="btn btn-outline btn-sm" id="addGroupBtn" style="margin-top:.55rem"><i class="fa-solid fa-plus"></i> Add size group</button>

                <form method="GET" action="{{ route('account.orders.create') }}" id="variantForm">
                    <input type="hidden" name="product" value="{{ $product->id }}">
                    <input type="hidden" name="variants" id="variantsField" value="">
                    <div class="variant-footer">
                        <div>
                            <div class="variant-total-label" id="pairsLabel">0 pairs</div>
                            <div class="variant-total-value" id="amountLabel">₹0</div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="continueBtn" disabled>Continue to order</button>
                    </div>
                </form>
            </div>
        @else
            <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem">
                @auth
                    <a href="{{ route('account.scan') }}" class="btn btn-primary"><i class="fa-solid fa-barcode"></i> Scan to order</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-primary">Register shop to order</a>
                    <a href="{{ route('login') }}" class="btn btn-outline">Login</a>
                @endauth
            </div>
        @endif
    </div>
</div></section>
<style>
.variant-box{margin-top:1rem;padding:1rem;border:1px solid #dbe7ff;border-radius:14px;background:#f8fbff}
.variant-help{margin:0 0 .9rem;color:#64748b;font-size:.88rem}
.size-dup-msg{margin:0 0 .75rem;padding:.55rem .7rem;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:.85rem;font-weight:700}
.size-group{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:.8rem;margin-bottom:.65rem}
.size-group-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem}
.size-group-top strong{color:#0f2a5c}
.size-group-top button{border:0;background:transparent;color:#dc2626;font-weight:800;cursor:pointer}
.chip-row{display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:.45rem}
.mini-label{font-size:.78rem;font-weight:800;color:#334155;margin:.35rem 0}
.v-chip{border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.35rem .7rem;font-size:.82rem;font-weight:700;color:#334155;cursor:pointer}
.v-chip.on{background:#0f2a5c;border-color:#0f2a5c;color:#fff}
.v-chip.used{opacity:.38;background:#f1f5f9;cursor:not-allowed}
.variant-line{display:flex;align-items:center;justify-content:space-between;gap:.75rem;background:#f8fbff;border:1px solid #e5e7eb;border-radius:12px;padding:.55rem .7rem;margin-top:.4rem}
.variant-line strong{display:block;color:#0f172a;font-size:.88rem}
.variant-line .sub{color:#1a4fb8;font-size:.78rem;font-weight:700}
.qty-ctrl{display:flex;align-items:center;border:1px solid #dbe7ff;border-radius:10px;overflow:hidden}
.qty-ctrl button{width:34px;height:34px;border:0;background:#e8f1ff;color:#1a4fb8;font-weight:800;cursor:pointer}
.qty-ctrl span{min-width:34px;text-align:center;font-weight:800}
.variant-footer{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-top:1rem;flex-wrap:wrap}
.variant-total-label{font-size:.78rem;font-weight:700;color:#64748b}
.variant-total-value{font-size:1.15rem;font-weight:800;color:#1a4fb8}
</style>
@endsection
@push('scripts')
@if($product->sku)
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
JsBarcode('#productBarcode', @json($product->sku), { format: 'CODE128', width: 2, height: 56, displayValue: true, fontSize: 14, margin: 8 });
</script>
@endif
@if($canOrder)
<script>
(function(){
  const box = document.getElementById('variantBox');
  if (!box) return;
  const price = Number(box.dataset.price || 0);
  const minQty = Number(box.dataset.minQty || 6);
  const sizes = JSON.parse(box.dataset.sizes || '[]');
  const colors = JSON.parse(box.dataset.colors || '[]');
  let gid = 1;
  const groupsEl = document.getElementById('sizeGroups');
  const pairsLabel = document.getElementById('pairsLabel');
  const amountLabel = document.getElementById('amountLabel');
  const variantsField = document.getElementById('variantsField');
  const continueBtn = document.getElementById('continueBtn');
  const dupMsg = document.getElementById('sizeDupMsg');
  let dupTimer = null;

  function money(n){ return '₹' + Math.round(n).toLocaleString('en-IN'); }
  function label(size, color){
    const parts = [];
    if (size) parts.push('Size ' + size);
    if (color) parts.push(color);
    return parts.join(' · ') || 'Standard';
  }
  function showDup(msg){
    if (!dupMsg) return;
    dupMsg.textContent = msg;
    dupMsg.hidden = false;
    clearTimeout(dupTimer);
    dupTimer = setTimeout(() => { dupMsg.hidden = true; }, 3200);
  }
  function usedSizes(exceptId){
    return new Set(groups.filter(g => g.id !== exceptId && String(g.size||'') !== '').map(g => String(g.size)));
  }
  function nextFreeSize(){
    const taken = usedSizes();
    return sizes.find(s => !taken.has(String(s))) || null;
  }
  function makeGroup(preferredSize){
    const size = preferredSize != null ? preferredSize : (sizes[0] || '');
    const color = colors[0] || '';
    const qty = {};
    if (color) qty[color] = minQty; else qty[''] = minQty;
    return { id: 'g'+(gid++), size, colors: color ? [color] : [], qty };
  }
  let groups = [makeGroup()];

  function flatten(){
    const rows = [];
    groups.forEach(g => {
      const cols = g.colors.length ? g.colors : [''];
      cols.forEach(color => {
        rows.push({
          size: g.size || '',
          color: color || '',
          quantity: Math.max(minQty, Number(g.qty[color || ''] || minQty)),
        });
      });
    });
    return rows;
  }

  function render(){
    groupsEl.innerHTML = '';
    groups.forEach((g, index) => {
      const wrap = document.createElement('div');
      wrap.className = 'size-group';
      const taken = usedSizes(g.id);
      const sizeChips = sizes.map(s => {
        const isUsed = taken.has(String(s));
        const on = g.size===s ? ' on' : '';
        const used = isUsed ? ' used' : '';
        return `<button type="button" class="v-chip${on}${used}" data-size="${s}" ${isUsed ? 'disabled' : ''}>${s}</button>`;
      }).join('') || '<span style="color:#64748b;font-size:.85rem">Standard size</span>';
      const colorChips = colors.map(c => `<button type="button" class="v-chip${g.colors.includes(c)?' on':''}" data-color="${c}">${c}</button>`).join('')
        || '<span style="color:#64748b;font-size:.85rem">Standard colour</span>';
      const colorRows = (g.colors.length ? g.colors : ['']).map(color => {
        const qty = Math.max(minQty, Number(g.qty[color || ''] || minQty));
        return `<div class="variant-line" data-color-key="${color}">
          <div><strong>${label(g.size, color || null)}</strong><div class="sub">${money(qty * price)}</div></div>
          <div class="qty-ctrl">
            <button type="button" data-act="dec">−</button>
            <span>${qty}</span>
            <button type="button" data-act="inc">+</button>
          </div>
        </div>`;
      }).join('');
      wrap.innerHTML = `
        <div class="size-group-top">
          <strong>Group ${index+1}${g.size ? ' · Size '+g.size : ''}</strong>
          ${groups.length > 1 ? `<button type="button" data-remove>Remove</button>` : ''}
        </div>
        <div class="mini-label">Size (one size per group)</div>
        <div class="chip-row" data-sizes>${sizeChips}</div>
        <div class="mini-label">Colours for this size</div>
        <div class="chip-row" data-colors>${colorChips}</div>
        ${colorRows}`;
      wrap.querySelectorAll('[data-size]').forEach(btn => btn.addEventListener('click', () => {
        const next = btn.dataset.size;
        if (usedSizes(g.id).has(String(next))) {
          showDup('Size ' + next + ' is already in another group. Pick a different size.');
          return;
        }
        g.size = next;
        render();
      }));
      wrap.querySelectorAll('[data-color]').forEach(btn => {
        btn.addEventListener('click', () => {
          const c = btn.dataset.color;
          if (g.colors.includes(c)) g.colors = g.colors.filter(x => x !== c);
          else { g.colors.push(c); g.qty[c] = g.qty[c] || minQty; }
          render();
        });
      });
      wrap.querySelectorAll('.variant-line').forEach(row => {
        const key = row.dataset.colorKey || '';
        const qty = Math.max(minQty, Number(g.qty[key] || minQty));
        row.querySelector('[data-act="dec"]')?.addEventListener('click', () => { g.qty[key] = Math.max(minQty, qty - 1); render(); });
        row.querySelector('[data-act="inc"]')?.addEventListener('click', () => { g.qty[key] = qty + 1; render(); });
      });
      wrap.querySelector('[data-remove]')?.addEventListener('click', () => {
        groups = groups.filter(x => x.id !== g.id);
        render();
      });
      groupsEl.appendChild(wrap);
    });

    const rows = flatten();
    const pairs = rows.reduce((s, r) => s + r.quantity, 0);
    pairsLabel.textContent = pairs + ' pairs · ' + rows.length + ' lines · ' + groups.length + ' groups';
    amountLabel.textContent = money(pairs * price);
    variantsField.value = JSON.stringify(rows);
    continueBtn.disabled = rows.length === 0 || groups.some(g => colors.length && !g.colors.length);
  }

  document.getElementById('addGroupBtn')?.addEventListener('click', () => {
    if (sizes.length) {
      const free = nextFreeSize();
      if (!free) {
        showDup('Every size already has a group. Remove a group or change a size first.');
        return;
      }
      groups.push(makeGroup(free));
    } else if (groups.length) {
      showDup('Only one size group is needed when there are no size options.');
      return;
    } else {
      groups.push(makeGroup());
    }
    render();
  });
  render();
})();
</script>
@endif
@endpush
