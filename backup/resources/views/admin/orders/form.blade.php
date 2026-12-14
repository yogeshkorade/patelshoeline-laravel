@extends('layouts.admin')
@section('title', $order->exists ? 'Edit Order' : 'Add Order')
@section('page_icon', 'fa-solid fa-bag-shopping')
@section('page_title', $order->exists ? 'Edit Order' : 'Add Order')
@section('page_subtitle', 'Shop or individual customer order')

@section('content')
<form method="POST" action="{{ $order->exists ? route('admin.orders.update', $order) : route('admin.orders.store') }}" id="orderForm">
    @csrf
    @if($order->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-user"></i> Customer details</h2></div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Order for</label>
                        <div class="d-flex gap-3">
                            <label class="chip"><input type="radio" name="customer_type" value="individual" @checked(old('customer_type', $order->customer_type ?? 'individual') === 'individual')> <span>Individual</span></label>
                            <label class="chip"><input type="radio" name="customer_type" value="shop" @checked(old('customer_type', $order->customer_type) === 'shop')> <span>Shop</span></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Linked registered user</label>
                        <select name="user_id" id="user_id" class="form-select">
                            <option value="">— Optional —</option>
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
                                    {{ $u->name }} ({{ $u->user_type }}) {{ $u->shop_name ? '- '.$u->shop_name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Customer name *</label>
                        <input type="text" name="customer_name" id="customer_name" class="form-control" value="{{ old('customer_name', $order->customer_name) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="customer_email" id="customer_email" class="form-control" value="{{ old('customer_email', $order->customer_email) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="customer_phone" id="customer_phone" class="form-control" value="{{ old('customer_phone', $order->customer_phone) }}">
                    </div>
                </div>

                <div id="shopFields" class="row g-2 mt-1 {{ old('customer_type', $order->customer_type ?? 'individual') === 'shop' ? '' : 'd-none' }}">
                    <div class="col-md-6">
                        <label class="form-label">Shop name *</label>
                        <input type="text" name="shop_name" id="shop_name" class="form-control" value="{{ old('shop_name', $order->shop_name) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">GST number</label>
                        <input type="text" name="gst_number" id="gst_number" class="form-control" value="{{ old('gst_number', $order->gst_number) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">City</label>
                        <input type="text" name="city" id="city" class="form-control" value="{{ old('city', $order->city) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">State</label>
                        <input type="text" name="state" id="state" class="form-control" value="{{ old('state', $order->state) }}">
                    </div>
                </div>

                <div class="mt-2">
                    <label class="form-label">Shipping / shop address *</label>
                    <textarea name="shipping_address" id="shipping_address" rows="2" class="form-control" required>{{ old('shipping_address', $order->shipping_address) }}</textarea>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2><i class="fa-solid fa-boxes-stacked"></i> Order items</h2>
                    <button type="button" class="btn btn-sm btn-primary" id="addItemRow"><i class="fa-solid fa-plus"></i> Add item</button>
                </div>
                <div id="itemsWrap">
                    @php
                        $oldItems = old('items');
                        if (!$oldItems) {
                            $oldItems = $order->exists ? $order->items->map(fn($i) => [
                                'product_id' => $i->product_id,
                                'quantity' => $i->quantity,
                                'size' => $i->size,
                                'color' => $i->color,
                                'price' => $i->price,
                            ])->all() : [['product_id' => '', 'quantity' => 1, 'size' => '', 'color' => '', 'price' => '']];
                        }
                    @endphp
                    @foreach($oldItems as $idx => $item)
                        <div class="item-row row g-2 align-items-end mb-2">
                            <div class="col-md-4">
                                <label class="form-label">Product</label>
                                <select name="items[{{ $idx }}][product_id]" class="form-select product-select" required>
                                    <option value="">Select</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" data-price="{{ $p->effective_price }}" @selected(($item['product_id'] ?? '') == $p->id)>
                                            {{ $p->model_article ?: $p->name }} — ₹{{ number_format($p->effective_price, 0) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Qty</label>
                                <input type="number" min="1" name="items[{{ $idx }}][quantity]" class="form-control" value="{{ $item['quantity'] ?? 1 }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Size</label>
                                <input type="text" name="items[{{ $idx }}][size]" class="form-control" value="{{ $item['size'] ?? '' }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Color</label>
                                <input type="text" name="items[{{ $idx }}][color]" class="form-control" value="{{ $item['color'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Price</label>
                                <input type="number" step="0.01" name="items[{{ $idx }}][price]" class="form-control item-price" value="{{ $item['price'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger w-100 remove-item"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel mb-3">
                <div class="panel-head"><h2><i class="fa-solid fa-clipboard-check"></i> Status</h2></div>
                <div class="mb-2">
                    <label class="form-label">Order status</label>
                    <select name="status" class="form-select">
                        @foreach(['pending','confirmed','shipped','delivered','cancelled'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $order->status ?? 'pending') === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Payment</label>
                    <select name="payment_status" class="form-select">
                        @foreach(['unpaid','paid','refunded'] as $p)
                            <option value="{{ $p }}" @selected(old('payment_status', $order->payment_status ?? 'unpaid') === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $order->notes) }}</textarea>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk me-1"></i>{{ $order->exists ? 'Update order' : 'Create order' }}</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>

<template id="itemRowTpl">
    <div class="item-row row g-2 align-items-end mb-2">
        <div class="col-md-4">
            <label class="form-label">Product</label>
            <select name="items[__i__][product_id]" class="form-select product-select" required>
                <option value="">Select</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" data-price="{{ $p->effective_price }}">{{ $p->model_article ?: $p->name }} — ₹{{ number_format($p->effective_price, 0) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Qty</label><input type="number" min="1" name="items[__i__][quantity]" class="form-control" value="1" required></div>
        <div class="col-md-2"><label class="form-label">Size</label><input type="text" name="items[__i__][size]" class="form-control"></div>
        <div class="col-md-2"><label class="form-label">Color</label><input type="text" name="items[__i__][color]" class="form-control"></div>
        <div class="col-md-1"><label class="form-label">Price</label><input type="number" step="0.01" name="items[__i__][price]" class="form-control item-price"></div>
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-item"><i class="fa-solid fa-trash"></i></button></div>
    </div>
</template>
@endsection

@push('scripts')
<script>
(() => {
  const wrap = document.getElementById('itemsWrap');
  let idx = wrap.querySelectorAll('.item-row').length;

  const toggleShop = () => {
    const type = document.querySelector('input[name="customer_type"]:checked')?.value;
    document.getElementById('shopFields').classList.toggle('d-none', type !== 'shop');
  };
  document.querySelectorAll('input[name="customer_type"]').forEach(r => r.addEventListener('change', toggleShop));
  toggleShop();

  document.getElementById('user_id')?.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    if (!opt || !opt.value) return;
    const type = opt.dataset.type || 'individual';
    document.querySelector(`input[name="customer_type"][value="${type}"]`)?.click();
    document.getElementById('customer_name').value = opt.dataset.name || '';
    document.getElementById('customer_email').value = opt.dataset.email || '';
    document.getElementById('customer_phone').value = opt.dataset.phone || '';
    document.getElementById('shop_name').value = opt.dataset.shop || '';
    document.getElementById('gst_number').value = opt.dataset.gst || '';
    document.getElementById('city').value = opt.dataset.city || '';
    document.getElementById('state').value = opt.dataset.state || '';
    document.getElementById('shipping_address').value = opt.dataset.address || '';
  });

  document.getElementById('addItemRow')?.addEventListener('click', () => {
    const html = document.getElementById('itemRowTpl').innerHTML.replaceAll('__i__', idx++);
    wrap.insertAdjacentHTML('beforeend', html);
  });

  wrap.addEventListener('click', (e) => {
    if (e.target.closest('.remove-item')) {
      const rows = wrap.querySelectorAll('.item-row');
      if (rows.length > 1) e.target.closest('.item-row').remove();
    }
  });

  wrap.addEventListener('change', (e) => {
    if (e.target.classList.contains('product-select')) {
      const price = e.target.selectedOptions[0]?.dataset.price || '';
      e.target.closest('.item-row').querySelector('.item-price').value = price;
    }
  });
})();
</script>
@endpush
