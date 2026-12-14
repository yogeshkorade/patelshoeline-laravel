@extends('layouts.frontend')
@section('title', 'Scan to Order')
@section('content')
<section class="page-hero">
    <div class="container scan-hero">
        <div>
            <h1><i class="fa-solid fa-qrcode"></i> Scan to order</h1>
            <p>Scan product QR code — details appear instantly and items are added to your order (pairs min 6; Unit size min 1).</p>
        </div>
        <a href="{{ route('account.orders.create') }}" class="btn btn-outline btn-sm">Manual order form</a>
    </div>
</section>

<section class="section scan-section">
    <div class="container scan-layout">
        <div class="scan-left">
            <div class="panel scan-camera-panel">
                <div class="scan-toolbar">
                    <h3><i class="fa-solid fa-camera"></i> Camera scanner</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="toggleCam">Start camera</button>
                </div>
                <div id="reader" class="scan-reader"></div>
                <p class="scan-hint">Point at the QR code. USB scanners: click the box below and scan.</p>
                <div class="manual-scan">
                    <input type="text" id="manualCode" placeholder="Type / scan SKU or QR here" autocomplete="off">
                    <button type="button" class="btn btn-primary" id="lookupBtn"><i class="fa-solid fa-magnifying-glass"></i> Add</button>
                </div>
            </div>

            <div class="panel scan-preview" id="previewCard" hidden>
                <div class="preview-grid">
                    <div class="preview-img" id="previewImg"></div>
                    <div>
                        <div class="preview-sku" id="previewSku"></div>
                        <h3 id="previewName"></h3>
                        <p id="previewMeta" class="muted"></p>
                        <p class="price" id="previewPrice" hidden></p>
                        <p id="previewDesc" class="muted small"></p>
                        <div class="toast-ok" id="addedToast" hidden><i class="fa-solid fa-circle-check"></i> Added to order</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="scan-right">
            <form method="POST" action="{{ route('account.orders.store') }}" id="scanOrderForm">
                @csrf
                <div class="panel cart-panel">
                    <div class="cart-head">
                        <h3><i class="fa-solid fa-bag-shopping"></i> Order cart</h3>
                        <span class="badge" id="cartCount">0 items</span>
                    </div>
                    <div id="cartEmpty" class="cart-empty">
                        <i class="fa-solid fa-qrcode"></i>
                        <p>Scan products to build your order</p>
                    </div>
                    <div id="cartList" class="cart-list"></div>
                    <div class="cart-total">Quantity <strong id="cartTotal">0 Pairs</strong></div>
                </div>

                <div class="panel" style="margin-top:.8rem">
                    <h3 style="margin-top:0">Shop delivery details</h3>
                    <input type="hidden" name="customer_type" value="shop">
                    <div class="form-grid">
                        <div class="grid-2" style="gap:.75rem">
                            <label><span>Contact name</span><input type="text" name="customer_name" value="{{ old('customer_name', $user->name) }}" required></label>
                            <label><span>Phone</span><input type="text" name="customer_phone" value="{{ old('customer_phone', $user->phone) }}"></label>
                        </div>
                        <label><span>Email</span><input type="email" name="customer_email" value="{{ old('customer_email', $user->email) }}"></label>
                        <div id="shopBlock" class="form-grid" style="gap:.75rem;padding:.75rem;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
                            <label><span>Shop / Business name *</span><input type="text" name="shop_name" value="{{ old('shop_name', $user->shop_name) }}" required></label>
                            <label><span>GST number</span><input type="text" name="gst_number" value="{{ old('gst_number', $user->gst_number) }}"></label>
                            <div class="grid-2" style="gap:.75rem">
                                <label><span>City</span><input type="text" name="city" value="{{ old('city', $user->city) }}"></label>
                                <label><span>State</span><input type="text" name="state" value="{{ old('state', $user->state) }}"></label>
                            </div>
                        </div>
                        <label><span>Delivery address *</span><textarea name="shipping_address" rows="3" required>{{ old('shipping_address', $user->address) }}</textarea></label>
                        <label><span>Notes</span><textarea name="notes" rows="2">{{ old('notes') }}</textarea></label>
                    </div>
                    <button class="btn btn-primary" type="submit" id="placeOrderBtn" style="width:100%;margin-top:1rem" disabled>
                        <i class="fa-solid fa-check"></i> Place order
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<div id="scanToast" class="scan-toast" hidden></div>
@endsection

@push('styles')
<style>
.scan-hero{display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap}
.scan-hero h1{display:flex;align-items:center;gap:.5rem;margin:0 0 .35rem}
.scan-hero h1 i{color:var(--bs-primary)}
.scan-layout{display:grid;grid-template-columns:1.15fr .85fr;gap:1rem;align-items:start}
.scan-toolbar{display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:.75rem}
.scan-toolbar h3{margin:0;display:flex;align-items:center;gap:.4rem;font-size:1rem}
.scan-toolbar h3 i{color:var(--bs-primary)}
.scan-reader{min-height:260px;border-radius:12px;overflow:hidden;background:#0f2a5c;border:1px solid rgba(26,79,184,.15)}
.scan-reader video{width:100%!important;border-radius:12px}
.scan-hint{color:var(--muted);font-size:.82rem;margin:.7rem 0}
.manual-scan{display:flex;gap:.5rem}
.manual-scan input{flex:1}
.preview-grid{display:grid;grid-template-columns:110px 1fr;gap:1rem;align-items:start}
.preview-img{width:110px;height:110px;border-radius:12px;background:#eef4ff;display:grid;place-items:center;overflow:hidden}
.preview-img img{width:100%;height:100%;object-fit:cover}
.preview-sku{font-size:.75rem;font-weight:700;color:var(--bs-primary);letter-spacing:.04em}
.muted{color:var(--muted)}.small{font-size:.85rem}
.toast-ok{margin-top:.6rem;color:#0f5132;background:#d1e7dd;border:1px solid #a3cfbb;border-radius:8px;padding:.45rem .65rem;font-size:.85rem;font-weight:600}
.cart-panel{position:sticky;top:84px}
.cart-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem}
.cart-head h3{margin:0;display:flex;align-items:center;gap:.4rem;font-size:1rem}
.cart-head h3 i{color:var(--bs-primary)}
.cart-empty{text-align:center;padding:1.4rem .5rem;color:var(--muted)}
.cart-empty i{font-size:1.6rem;color:var(--bs-primary);margin-bottom:.4rem}
.cart-list{display:grid;gap:.65rem;max-height:360px;overflow:auto}
.cart-item{display:grid;grid-template-columns:56px 1fr auto;gap:.65rem;align-items:center;padding:.55rem;border:1px solid var(--line);border-radius:10px;background:#f8fbff}
.cart-item img,.cart-item .ph{width:56px;height:56px;border-radius:8px;object-fit:cover;background:#eef4ff;display:grid;place-items:center}
.cart-item strong{display:block;font-size:.9rem}
.cart-item .meta{font-size:.75rem;color:var(--muted)}
.qty-box{display:flex;align-items:center;gap:.25rem}
.qty-box button{width:28px;height:28px;border-radius:8px;border:1px solid #ced4da;background:#fff;cursor:pointer;color:var(--bs-primary);font-weight:700}
.qty-box input{width:48px;text-align:center;padding:.3rem;border-radius:8px}
.cart-item .line{font-weight:700;color:var(--blue-deep);font-size:.9rem;text-align:right}
.cart-item .remove{border:0;background:transparent;color:var(--bs-danger);cursor:pointer;font-size:.85rem}
.cart-total{display:flex;justify-content:space-between;margin-top:.85rem;padding-top:.75rem;border-top:1px solid var(--line);font-weight:600}
.scan-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#111827;color:#fff;padding:.7rem 1rem;border-radius:999px;z-index:80;font-size:.9rem;box-shadow:0 10px 30px rgba(0,0,0,.25)}
@media(max-width:960px){.scan-layout{grid-template-columns:1fr}.cart-panel{position:static}}
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
  const lookupUrl = @json(route('account.scan.lookup'));
  const cart = new Map(); // key = productId|size|color
  let scanning = false, html5QrCode = null, lastCode = '', lastAt = 0;

  function qtyStep(size) {
    const s = String(size || '').trim().toLowerCase();
    return (s === 'unit' || s === 'units') ? 1 : 6;
  }

  const els = {
    preview: document.getElementById('previewCard'),
    previewImg: document.getElementById('previewImg'),
    previewSku: document.getElementById('previewSku'),
    previewName: document.getElementById('previewName'),
    previewMeta: document.getElementById('previewMeta'),
    previewPrice: document.getElementById('previewPrice'),
    previewDesc: document.getElementById('previewDesc'),
    addedToast: document.getElementById('addedToast'),
    cartList: document.getElementById('cartList'),
    cartEmpty: document.getElementById('cartEmpty'),
    cartCount: document.getElementById('cartCount'),
    cartTotal: document.getElementById('cartTotal'),
    placeBtn: document.getElementById('placeOrderBtn'),
    form: document.getElementById('scanOrderForm'),
    manual: document.getElementById('manualCode'),
    toast: document.getElementById('scanToast'),
  };

  function showToast(msg) {
    els.toast.hidden = false;
    els.toast.textContent = msg;
    clearTimeout(showToast._t);
    showToast._t = setTimeout(() => els.toast.hidden = true, 2200);
  }

  function cartKey(p, size, color){ return [p.id, size||'', color||''].join('|'); }

  function renderPreview(p){
    els.preview.hidden = false;
    els.previewSku.textContent = p.sku || ('ID #' + p.id);
    els.previewName.textContent = p.name;
    els.previewMeta.textContent = [p.brand, (p.categories||[]).join(', ')].filter(Boolean).join(' · ');
    els.previewPrice.hidden = true;
    els.previewDesc.textContent = p.description || 'Ready to add to your order.';
    els.previewImg.innerHTML = p.image
      ? `<img src="${p.image}" alt="">`
      : `<i class="fa-solid fa-shoe-prints" style="color:#93c5fd;font-size:1.6rem"></i>`;
    els.addedToast.hidden = false;
    setTimeout(() => els.addedToast.hidden = true, 1800);
  }

  function renderCart(){
    const items = [...cart.values()];
    els.cartEmpty.style.display = items.length ? 'none' : 'block';
    els.cartList.innerHTML = '';
    let qtyTotal = 0, count = 0;
    // clear previous hidden fields
    els.form.querySelectorAll('.scan-item-fields').forEach(n => n.remove());

    items.forEach((item, idx) => {
      qtyTotal += item.qty;
      count += 1;
      const unit = item.unit || 'Pairs';
      const row = document.createElement('div');
      row.className = 'cart-item';
      row.innerHTML = `
        ${item.image ? `<img src="${item.image}" alt="">` : `<div class="ph"><i class="fa-solid fa-shoe-prints" style="color:#93c5fd"></i></div>`}
        <div>
          <strong>${item.name}</strong>
          <div class="meta">${item.sku || ''} ${item.size ? '· '+item.size : ''} ${item.color ? '· '+item.color : ''}</div>
          <div class="qty-box" style="margin-top:.35rem">
            <button type="button" data-act="dec" data-key="${item.key}">−</button>
            <input type="number" min="${qtyStep(item.size)}" step="${qtyStep(item.size)}" value="${item.qty}" data-key="${item.key}" class="qty-input">
            <button type="button" data-act="inc" data-key="${item.key}">+</button>
            <button type="button" class="remove" data-act="rm" data-key="${item.key}" title="Remove"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
        <div class="line">${item.qty} ${unit}</div>`;
      els.cartList.appendChild(row);

      const wrap = document.createElement('div');
      wrap.className = 'scan-item-fields';
      wrap.innerHTML = `
        <input type="hidden" name="items[${idx}][product_id]" value="${item.id}">
        <input type="hidden" name="items[${idx}][quantity]" value="${item.qty}">
        <input type="hidden" name="items[${idx}][size]" value="${item.size || ''}">
        <input type="hidden" name="items[${idx}][color]" value="${item.color || ''}">`;
      els.form.appendChild(wrap);
    });

    els.cartCount.textContent = count + (count === 1 ? ' item' : ' items');
    els.cartTotal.textContent = qtyTotal + ' Pairs';
    els.placeBtn.disabled = count === 0;
  }

  function addProduct(p, size = '', color = ''){
    const step = qtyStep(size);
    const key = cartKey(p, size, color);
    if (cart.has(key)) {
      const cur = cart.get(key);
      cur.qty += step;
      cart.set(key, cur);
    } else {
      cart.set(key, {
        key, id: p.id, sku: p.sku, name: p.name, unit: p.unit || 'Pairs', image: p.image,
        size, color, qty: step,
      });
    }
    renderPreview(p);
    renderCart();
    showToast(`${p.name} added (min ${step})`);
  }

  async function lookup(code){
    code = (code || '').trim();
    if (!code) return;
    const now = Date.now();
    if (code === lastCode && now - lastAt < 1800) return; // debounce same scan
    lastCode = code; lastAt = now;
    try {
      const res = await fetch(lookupUrl + '?code=' + encodeURIComponent(code), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await res.json();
      if (!res.ok) {
        showToast(data.message || 'Product not found');
        return;
      }
      addProduct(data, (data.sizes && data.sizes[0]) || '', (data.colors && data.colors[0]) || '');
      els.manual.value = '';
    } catch (e) {
      showToast('Lookup failed. Try again.');
    }
  }

  document.getElementById('lookupBtn')?.addEventListener('click', () => lookup(els.manual.value));
  els.manual?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); lookup(els.manual.value); }
  });

  els.cartList.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const key = btn.dataset.key;
    const item = cart.get(key);
    if (!item) return;
    const step = qtyStep(item.size);
    if (btn.dataset.act === 'inc') item.qty += step;
    if (btn.dataset.act === 'dec') item.qty = Math.max(step, item.qty - step);
    if (btn.dataset.act === 'rm') cart.delete(key);
    else cart.set(key, item);
    renderCart();
  });
  els.cartList.addEventListener('change', (e) => {
    if (!e.target.classList.contains('qty-input')) return;
    const item = cart.get(e.target.dataset.key);
    if (!item) return;
    const step = qtyStep(item.size);
    let next = Math.max(step, parseInt(e.target.value || step, 10) || step);
    next = Math.max(step, Math.round(next / step) * step);
    item.qty = next;
    cart.set(item.key, item);
    renderCart();
  });

  els.form.addEventListener('submit', (e) => {
    if (cart.size === 0) {
      e.preventDefault();
      showToast('Scan at least one product');
    }
  });

  async function startCamera(){
    if (!window.Html5Qrcode) {
      showToast('Scanner library failed to load');
      return;
    }
    html5QrCode = new Html5Qrcode('reader');
    try {
      await html5QrCode.start(
        { facingMode: 'environment' },
        { fps: 8, qrbox: { width: 240, height: 140 } },
        (decoded) => lookup(decoded),
        () => {}
      );
      scanning = true;
      document.getElementById('toggleCam').textContent = 'Stop camera';
    } catch (err) {
      showToast('Camera permission needed (or use manual/USB scan)');
    }
  }
  async function stopCamera(){
    if (html5QrCode && scanning) {
      await html5QrCode.stop();
      scanning = false;
      document.getElementById('toggleCam').textContent = 'Start camera';
    }
  }
  document.getElementById('toggleCam')?.addEventListener('click', () => scanning ? stopCamera() : startCamera());

  renderCart();
  els.manual?.focus();
})();
</script>
@endpush
