@extends('layouts.admin')
@section('title', $order->exists ? 'Edit Order' : 'Add Order')
@section('page_icon', 'fa-solid fa-bag-shopping')
@section('page_title', $order->exists ? 'Edit Order' : 'Add Order')
@section('page_subtitle', 'Shop / retailer order')

@section('content')
<form method="POST" action="{{ $order->exists ? route('admin.orders.update', $order) : route('admin.orders.store') }}" id="orderForm">
    @csrf
    @if($order->exists) @method('PUT') @endif

    <input type="hidden" name="customer_type" id="customer_type" value="{{ old('customer_type', $order->customer_type ?: 'shop') }}">
    <input type="hidden" name="status" value="{{ old('status', $order->status ?: 'pending') }}">
    <input type="hidden" name="payment_status" value="{{ old('payment_status', $order->payment_status ?: 'unpaid') }}">
    <input type="hidden" name="notes" value="{{ old('notes', $order->notes) }}">

    <div class="panel mb-3 order-customer-panel">
        <div class="panel-head">
            <h2><i class="fa-solid fa-store"></i> Retailer details</h2>
            @if(auth()->user()?->canCreateShopUsers())
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCreateShopModal">
                    <i class="fa-solid fa-user-plus me-1"></i>Add retailer / shop
                </button>
            @endif
        </div>
        <div id="customerLockedNote" class="alert alert-light border py-1 px-2 small mb-2 d-none">
            Existing retailer details are locked. Change the linked user to switch profile.
        </div>
        <div class="order-customer-grid">
            <div>
                <label class="form-label">Linked shop / retailer</label>
                <select name="user_id" id="user_id" class="form-select form-select-sm">
                    <option value="">— New details —</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}"
                            data-type="{{ $u->user_type }}"
                            data-name="{{ $u->name }}"
                            data-email="{{ $u->email }}"
                            data-phone="{{ $u->phone }}"
                            data-shop="{{ $u->shop_name }}"
                            data-gst="{{ $u->gst_number }}"
                            data-city="{{ $u->city }}"
                            data-state="{{ $u->state }}"
                            data-address="{{ $u->address }}"
                            @selected(old('user_id', $order->user_id) == $u->id)>
                            {{ $u->shop_name ?: $u->name }}{{ $u->shop_name ? ' · '.$u->name : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Owner name *</label>
                <input type="text" name="customer_name" id="customer_name" class="form-control form-control-sm customer-lock-field" value="{{ old('customer_name', $order->customer_name) }}" required>
            </div>
            <div>
                <label class="form-label">Shop name *</label>
                <input type="text" name="shop_name" id="shop_name" class="form-control form-control-sm customer-lock-field" value="{{ old('shop_name', $order->shop_name) }}" required>
            </div>
            <div>
                <label class="form-label">Phone</label>
                <input type="text" name="customer_phone" id="customer_phone" class="form-control form-control-sm customer-lock-field" value="{{ old('customer_phone', $order->customer_phone) }}">
            </div>
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="customer_email" id="customer_email" class="form-control form-control-sm customer-lock-field" value="{{ old('customer_email', $order->customer_email) }}">
            </div>
            <div>
                <label class="form-label">GST</label>
                <input type="text" name="gst_number" id="gst_number" class="form-control form-control-sm customer-lock-field" value="{{ old('gst_number', $order->gst_number) }}">
            </div>
            <div>
                <label class="form-label">City</label>
                <input type="text" name="city" id="city" class="form-control form-control-sm customer-lock-field" value="{{ old('city', $order->city) }}">
            </div>
            <div>
                <label class="form-label">State</label>
                <input type="text" name="state" id="state" class="form-control form-control-sm customer-lock-field" value="{{ old('state', $order->state) }}">
            </div>
            <div class="order-customer-address">
                <label class="form-label">Shipping / shop address *</label>
                <input type="text" name="shipping_address" id="shipping_address" class="form-control form-control-sm customer-lock-field" value="{{ old('shipping_address', $order->shipping_address) }}" required>
            </div>
        </div>
    </div>

    <div class="panel" id="orderPicker">
        <div class="panel-head">
            <h2><i class="fa-solid fa-boxes-stacked"></i> Add products</h2>
        </div>
        <div class="brand-chip-row mb-2" id="orderBrandChips">
            <button type="button" class="brand-chip is-active" data-brand="0">All</button>
            @foreach($mainBrands as $main)
                <button type="button" class="brand-chip" data-brand="{{ $main->id }}" data-parent="1">{{ $main->name }}@if($main->children->isNotEmpty()) <em>{{ $main->children->count() }}</em>@endif</button>
            @endforeach
        </div>
        <div id="orderSubBrands" class="brand-sub-row mb-2"></div>
        <input type="search" id="productSearch" class="form-control form-control-sm mb-2" placeholder="Search article, then select size and add">
        <div id="productChoices" class="order-product-list"></div>
        <div id="productAddBar" class="order-add-bar" hidden>
            <div>
                <strong id="addName"></strong>
                <div class="small text-muted" id="addMeta"></div>
            </div>
            <select id="addSize" class="form-select form-select-sm"></select>
            <select id="addColor" class="form-select form-select-sm"></select>
            <input type="number" id="addQty" class="form-control form-control-sm" min="6" step="6" value="6">
            <button type="button" class="btn btn-sm btn-primary" id="addLineBtn">Add</button>
        </div>
        <div class="table-responsive mt-2">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Article</th><th>Size</th><th>Color</th><th>Pairs</th><th>Pair price</th><th></th></tr></thead>
                <tbody id="orderLines"></tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
            <div class="small fw-semibold" id="orderTotals"></div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>{{ $order->exists ? 'Update order' : 'Submit order' }}</button>
            </div>
        </div>
    </div>
</form>

@if(auth()->user()?->canCreateShopUsers())
<div class="modal fade" id="quickCreateShopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.shops.quick-create') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-user-plus me-2 text-primary"></i>Add retailer / shop</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Creates a login. Username and password are shown once, then this order form opens.</p>
                    <div class="row g-2">
                        <input type="hidden" name="user_type" value="shop">
                        <div class="col-md-6">
                            <label class="form-label">Owner name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Shop name *</label>
                            <input type="text" name="shop_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">GST</label>
                            <input type="text" name="gst_number" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address *</label>
                            <textarea name="address" rows="2" class="form-control" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm password *</label>
                            <input type="password" name="password_confirmation" class="form-control" required minlength="6">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Create & continue to order</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('styles')
<style>
.order-customer-panel .panel-head { margin-bottom: .55rem; }
.order-customer-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: .55rem .65rem;
}
.order-customer-grid .form-label { margin-bottom: .15rem; font-size: .72rem; font-weight: 700; color: #64748b; }
.order-customer-address { grid-column: 1 / -1; }
.order-product-list { display: grid; gap: .35rem; max-height: 220px; overflow: auto; }
.order-product-choice {
  display: flex; justify-content: space-between; gap: .75rem; align-items: center;
  border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; padding: .4rem .6rem;
  text-align: left; width: 100%;
}
.order-product-choice.is-on { border-color: #3b82f6; background: #eff6ff; }
.order-add-bar { display: grid; grid-template-columns: 1.4fr .8fr .8fr 80px auto; gap: .4rem; align-items: center; margin-top: .5rem; }
@media (max-width: 1100px) { .order-customer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 900px) { .order-add-bar { grid-template-columns: 1fr 1fr; } }
@media (max-width: 576px) { .order-customer-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@php
    $orderCatalog = $products->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->model_article ?: $p->name,
        'price' => (float) $p->effective_price,
        'style' => $p->styles->pluck('name')->join(', '),
        'brands' => $p->brands->map(fn ($b) => ['id' => (int) $b->id, 'parent_id' => (int) ($b->parent_id ?: 0)])->values(),
        'sizes' => $p->sizeOptions->pluck('name')->values(),
        'colors' => $p->availableColorNames(),
        'unavailable_colors' => $p->unavailableColorNames(),
    ])->values();
    $orderSubs = $mainBrands->mapWithKeys(fn ($m) => [
        $m->id => $m->children->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
    ]);
    $orderSeed = collect(old('items', $order->exists ? $order->items->map(fn ($i) => [
        'product_id' => $i->product_id,
        'quantity' => $i->quantity,
        'size' => $i->size,
        'color' => $i->color,
        'price' => (float) $i->price,
    ])->all() : []))->values();
@endphp
@push('scripts')
<script>
(() => {
  const lockFields = () => [...document.querySelectorAll('.customer-lock-field')];
  const note = document.getElementById('customerLockedNote');
  const typeField = document.getElementById('customer_type');

  const setLocked = (locked) => {
    lockFields().forEach((el) => {
      el.readOnly = locked;
      el.classList.toggle('bg-light', locked);
    });
    note?.classList.toggle('d-none', !locked);
  };

  const fillFromUserOption = (opt) => {
    if (!opt || !opt.value) {
      setLocked(false);
      if (typeField) typeField.value = 'shop';
      return;
    }
    if (typeField) typeField.value = opt.dataset.type || 'shop';
    document.getElementById('customer_name').value = opt.dataset.name || '';
    document.getElementById('customer_email').value = opt.dataset.email || '';
    document.getElementById('customer_phone').value = opt.dataset.phone || '';
    document.getElementById('shop_name').value = opt.dataset.shop || '';
    document.getElementById('gst_number').value = opt.dataset.gst || '';
    document.getElementById('city').value = opt.dataset.city || '';
    document.getElementById('state').value = opt.dataset.state || '';
    document.getElementById('shipping_address').value = opt.dataset.address || '';
    setLocked(true);
  };

  const userSelect = document.getElementById('user_id');
  userSelect?.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    if (!opt?.value) {
      setLocked(false);
      return;
    }
    fillFromUserOption(opt);
  });

  if (userSelect?.value) {
    fillFromUserOption(userSelect.selectedOptions[0]);
  } else {
    const hasExisting = @json($order->exists && filled($order->customer_name));
    if (hasExisting) setLocked(true);
  }

  document.getElementById('orderForm')?.addEventListener('submit', (e) => {
    if (!lines.length) {
      e.preventDefault();
      alert('Add at least one product.');
    }
  });

  const catalog = @json($orderCatalog);
  const subBrands = @json($orderSubs);
  const seed = @json($orderSeed);
  const money = (n) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(Number(n) || 0);
  let brandId = 0;
  let parentMode = false;
  let selected = null;
  let lines = (seed || []).map((row) => {
    const product = catalog.find((p) => Number(p.id) === Number(row.product_id));
    return {
      product_id: Number(row.product_id),
      name: product?.name || 'Product',
      size: row.size || '',
      color: row.color || '',
      quantity: Math.max(6, Number(row.quantity) || 6),
      price: row.price !== '' && row.price != null ? Number(row.price) : Number(product?.price || 0),
    };
  }).filter((row) => row.product_id);

  const brandMatch = (product) => {
    if (!brandId) return true;
    return product.brands.some((b) => parentMode ? (b.id === brandId || b.parent_id === brandId) : b.id === brandId);
  };

  const renderChoices = () => {
    const q = (document.getElementById('productSearch').value || '').trim().toLowerCase();
    const list = catalog.filter((p) => brandMatch(p) && (!q || p.name.toLowerCase().includes(q))).slice(0, 40);
    const box = document.getElementById('productChoices');
    box.innerHTML = list.map((p) => `
      <button type="button" class="order-product-choice ${selected?.id === p.id ? 'is-on' : ''}" data-id="${p.id}">
        <span><strong>${p.name}</strong><br><span class="small text-muted">${p.style || 'Pair'}</span></span>
        <strong>${money(p.price)}</strong>
      </button>`).join('') || '<div class="text-muted small">No articles for this brand.</div>';
  };

  const fillSelect = (el, values, current, unavailable = []) => {
    const opts = values.length ? values : [''];
    const na = (unavailable || []).map((v) => String(v));
    const availableHtml = opts.map((v) => `<option value="${String(v).replaceAll('"', '&quot;')}">${v || 'Any'}</option>`).join('');
    const unavailableHtml = na.map((v) => `<option value="" disabled>${String(v).replaceAll('<', '&lt;')} (NA)</option>`).join('');
    el.innerHTML = availableHtml + unavailableHtml;
    if (current) el.value = current;
  };

  const showAdd = (product) => {
    selected = product;
    const bar = document.getElementById('productAddBar');
    bar.hidden = !product;
    if (!product) return;
    document.getElementById('addName').textContent = product.name;
    document.getElementById('addMeta').textContent = money(product.price) + ' / pair';
    fillSelect(document.getElementById('addSize'), product.sizes, '');
    fillSelect(document.getElementById('addColor'), product.colors, '', product.unavailable_colors || []);
    document.getElementById('addQty').value = 6;
    renderChoices();
  };

  const renderLines = () => {
    const body = document.getElementById('orderLines');
    body.innerHTML = lines.map((line, i) => `
      <tr>
        <td>${line.name}
          <input type="hidden" name="items[${i}][product_id]" value="${line.product_id}">
          <input type="hidden" name="items[${i}][price]" value="${line.price}">
          <input type="hidden" name="items[${i}][size]" value="${line.size}">
          <input type="hidden" name="items[${i}][color]" value="${line.color}">
        </td>
        <td>${line.size || '-'}</td>
        <td>${line.color || '-'}</td>
        <td><input class="form-control form-control-sm line-qty" data-i="${i}" type="number" min="6" step="6" name="items[${i}][quantity]" value="${line.quantity}"></td>
        <td>${money(line.price)}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger line-remove" data-i="${i}"><i class="fa-solid fa-trash"></i></button></td>
      </tr>`).join('') || '<tr><td colspan="6" class="text-muted">Select a product and add it.</td></tr>';
    const pairs = lines.reduce((sum, line) => sum + Number(line.quantity), 0);
    const total = lines.reduce((sum, line) => sum + (Number(line.price) * Number(line.quantity)), 0);
    document.getElementById('orderTotals').textContent = lines.length ? `${pairs} pairs · ${money(total)}` : '';
  };

  document.getElementById('orderBrandChips')?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-brand]');
    if (!btn) return;
    brandId = Number(btn.dataset.brand) || 0;
    parentMode = btn.dataset.parent === '1';
    document.querySelectorAll('#orderBrandChips .brand-chip').forEach((chip) => chip.classList.toggle('is-active', chip === btn));
    const subs = subBrands[brandId] || [];
    const row = document.getElementById('orderSubBrands');
    row.innerHTML = parentMode ? subs.map((sub) => `<button type="button" class="brand-subchip" data-sub="${sub.id}">${sub.name}</button>`).join('') : '';
    renderChoices();
  });
  document.getElementById('orderSubBrands')?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-sub]');
    if (!btn) return;
    brandId = Number(btn.dataset.sub);
    parentMode = false;
    document.querySelectorAll('#orderSubBrands .brand-subchip').forEach((chip) => chip.classList.toggle('is-active', chip === btn));
    renderChoices();
  });
  document.getElementById('productSearch')?.addEventListener('input', renderChoices);
  document.getElementById('productChoices')?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-id]');
    if (!btn) return;
    showAdd(catalog.find((p) => Number(p.id) === Number(btn.dataset.id)));
  });
  document.getElementById('addLineBtn')?.addEventListener('click', () => {
    if (!selected) return;
    lines.push({
      product_id: selected.id,
      name: selected.name,
      size: document.getElementById('addSize').value,
      color: document.getElementById('addColor').value,
      quantity: Math.max(6, Number(document.getElementById('addQty').value) || 6),
      price: selected.price,
    });
    renderLines();
  });
  document.getElementById('orderLines')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.line-remove');
    if (!btn) return;
    lines.splice(Number(btn.dataset.i), 1);
    renderLines();
  });
  document.getElementById('orderLines')?.addEventListener('change', (e) => {
    if (!e.target.classList.contains('line-qty')) return;
    const line = lines[Number(e.target.dataset.i)];
    if (line) line.quantity = Math.max(6, Number(e.target.value) || 6);
    renderLines();
  });
  renderChoices();
  renderLines();
})();
</script>
@endpush
