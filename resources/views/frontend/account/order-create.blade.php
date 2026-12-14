@extends('layouts.frontend')
@section('title', 'Place Order')
@section('content')
<section class="page-hero"><div class="container"><h1>Place order</h1><p>Confirm details and add product lines. One article can include multiple size and colour quantities.</p></div></section>
<section class="section"><div class="container">
    @if($errors->any())
        <div class="alert err"><ul style="margin:0;padding-left:1.1rem">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if($productOptions->isEmpty())
        <div class="alert err">No products available yet. Please check back after catalog is updated.</div>
    @endif

    <form method="POST" action="{{ route('account.orders.store') }}" id="orderForm">
        @csrf
        <input type="hidden" name="customer_type" value="shop">
        <div class="grid-2" style="margin-bottom:1rem">
            <div class="panel">
                <h3 style="margin-top:0">Shop details</h3>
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
                    <label><span>Delivery address *</span><textarea name="shipping_address" rows="3" required placeholder="Full delivery address">{{ old('shipping_address', $user->address) }}</textarea></label>
                    <label><span>Order notes</span><textarea name="notes" rows="2" placeholder="Urgent sizes, delivery window, etc.">{{ old('notes') }}</textarea></label>
                </div>
            </div>
            <div class="panel">
                <h3 style="margin-top:0">How it works</h3>
                <p>1. Confirm your details<br>2. Pick an article, then multiple sizes &amp; colours<br>3. Set quantity (pairs min 6; Unit size min 1)<br>4. Submit — warehouse sees every size/colour line</p>
                <a href="{{ route('products') }}" class="btn btn-outline btn-sm">Browse catalog</a>
            </div>
        </div>

        <div class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:.8rem">
                <h3 style="margin:0">Order lines</h3>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <button type="button" class="btn btn-outline btn-sm" id="addVariants" {{ $productOptions->isEmpty() ? 'disabled' : '' }}><i class="fa-solid fa-palette"></i> Add colours</button>
                    <button type="button" class="btn btn-outline btn-sm" id="addLine" {{ $productOptions->isEmpty() ? 'disabled' : '' }}><i class="fa-solid fa-plus"></i> Add single line</button>
                </div>
            </div>
            <div id="builder" class="builder" hidden>
                <div class="grid-2" style="gap:.75rem;margin-bottom:.75rem">
                    <label><span>Product</span><select id="builderProduct"></select></label>
                    <div class="builder-note">Pick one size, select multiple colours, then add to order (pairs min 6; Unit size min 1).</div>
                </div>
                <div class="builder-label">Size</div>
                <div class="chip-row" id="builderSizes"></div>
                <div class="builder-label">Colours (multi-select)</div>
                <div class="chip-row" id="builderColors"></div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.55rem">
                    <button type="button" class="btn btn-primary btn-sm" id="builderApply">Add colours to order</button>
                </div>
            </div>
            <div id="orderSummary" class="order-summary" hidden></div>
            <div id="lines"></div>
            <button class="btn btn-primary" type="submit" style="margin-top:1rem" {{ $productOptions->isEmpty() ? 'disabled' : '' }}>Submit order</button>
        </div>
    </form>
</div></section>
<style>
.order-line{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:.6rem;align-items:end;margin-bottom:.75rem;padding:.75rem;border:1px solid #e5e7eb;border-radius:12px;background:#f8fbff}
.order-line .option-tag{display:inline-block;margin-top:.25rem;font-size:.75rem;font-weight:700;color:#1a4fb8}
.builder{margin-bottom:1rem;padding:1rem;border:1px dashed #93c5fd;border-radius:12px;background:#eff6ff}
.builder-note{font-size:.85rem;color:#64748b;padding-top:1.6rem}
.builder-dup-msg{margin:0 0 .65rem;padding:.55rem .7rem;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:.85rem;font-weight:700}
.builder-group{background:#fff;border:1px solid #dbe7ff;border-radius:12px;padding:.75rem;margin-bottom:.55rem}
.builder-group-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem}
.builder-group-top strong{color:#0f2a5c;font-size:.9rem}
.builder-group-top button{border:0;background:transparent;color:#dc2626;font-weight:800;cursor:pointer}
.builder-label{font-weight:800;font-size:.8rem;margin:.35rem 0}
.chip-row{display:flex;flex-wrap:wrap;gap:.35rem}
.b-chip{border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.3rem .65rem;font-size:.8rem;font-weight:700;cursor:pointer}
.b-chip.on{background:#0f2a5c;border-color:#0f2a5c;color:#fff}
.b-chip.used{opacity:.38;background:#f1f5f9;cursor:not-allowed}
.b-chip.na{opacity:.55;background:#fef2f2;border-color:#fecaca;color:#991b1b;cursor:not-allowed;text-decoration:line-through}
.order-summary{margin-bottom:1rem}
.summary-card{background:#f8fbff;border:1px solid #e5e7eb;border-radius:12px;padding:.85rem;margin-bottom:.65rem}
.summary-head{font-weight:800;color:#0f172a;margin-bottom:.45rem}
.summary-size{background:#fff;border:1px solid #e8eef8;border-radius:10px;padding:.55rem .65rem;margin-bottom:.4rem}
.summary-size-title{font-weight:800;color:#0f2a5c;font-size:.88rem;margin-bottom:.25rem}
.summary-size-title span{color:#64748b;font-weight:700;font-size:.75rem}
.summary-line{display:flex;justify-content:space-between;gap:.5rem;font-size:.85rem;color:#334155;padding:.15rem 0;border-top:1px solid #f1f5f9}
@media (max-width: 800px){
  .order-line{grid-template-columns:1fr 1fr; }
}
</style>
@endsection
@push('scripts')
<script>
const products = @json($productOptions);
const preselect = {{ (int) ($selectedProductId ?? 0) }};
const prefillVariants = @json($prefillVariants ?? []);
const linesEl = document.getElementById('lines');
const summaryEl = document.getElementById('orderSummary');
const builder = document.getElementById('builder');
const builderProduct = document.getElementById('builderProduct');
const builderSizesEl = document.getElementById('builderSizes');
const builderColorsEl = document.getElementById('builderColors');
let idx = 0;
let builderSize = '';
let builderColors = [];

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function findProduct(id) {
    return products.find(x => String(x.id) === String(id)) || products[0];
}

function optionTag(size, color) {
    const parts = [];
    if (size) parts.push('Size ' + size);
    if (color) parts.push(color);
    return parts.length ? `<span class="option-tag">${esc(parts.join(' · '))}</span>` : `<span class="option-tag">Standard</span>`;
}

function qtyStep(size) {
    const s = String(size || '').trim().toLowerCase();
    return (s === 'unit' || s === 'units') ? 1 : 6;
}
function clampQty(n, size) {
    const step = qtyStep(size);
    const v = Number(n);
    if (!Number.isFinite(v) || v < step) return step;
    return Math.max(step, Math.round(v / step) * step);
}
function syncQtyInput(row) {
    const size = row.querySelector('.size-select')?.value || '';
    const input = row.querySelector('.qty-input');
    const label = row.querySelector('.qty-label');
    if (!input) return;
    const step = qtyStep(size);
    input.min = String(step);
    input.step = String(step);
    input.value = String(clampQty(input.value, size));
    if (label) label.textContent = step === 1 ? 'Qty (step 1)' : 'Qty (step 6)';
}

function lineHtml(i, productId, size = '', color = '', qty = 6) {
    if (!products.length) {
        return '<div class="alert err">No products available.</div>';
    }
    const p = findProduct(productId);
    const step = qtyStep(size);
    const safeQty = clampQty(qty, size);
    const sizes = (p.sizes || []).map(s => `<option value="${esc(s)}" ${String(s) === String(size) ? 'selected' : ''}>${esc(s)}</option>`).join('');
    const colors = (p.colors || []).map(c => `<option value="${esc(c)}" ${String(c) === String(color) ? 'selected' : ''}>${esc(c)}</option>`).join('');
    const unavailable = (p.unavailable_colors || []).map(c => `<option value="" disabled>${esc(c)} (NA)</option>`).join('');
    const opts = products.map(pr => `<option value="${pr.id}" ${String(pr.id) === String(p.id) ? 'selected' : ''}>${esc(pr.label)}</option>`).join('');
    return `<div class="order-line" data-i="${i}">
        <div>
            <label><span>Product</span><select name="items[${i}][product_id]" class="product-select" required>${opts}</select></label>
            <div class="line-preview">${optionTag(size, color)}</div>
        </div>
        <div><label><span>Size</span><select name="items[${i}][size]" class="size-select"><option value="">Any</option>${sizes}</select></label></div>
        <div><label><span>Color</span><select name="items[${i}][color]" class="color-select"><option value="">Any</option>${colors}${unavailable}</select></label></div>
        <div><label><span class="qty-label">Qty (step ${step})</span><input type="number" name="items[${i}][quantity]" min="${step}" step="${step}" value="${safeQty}" required class="qty-input"></label></div>
        <button type="button" class="btn btn-outline btn-sm remove-line" title="Remove">×</button>
    </div>`;
}

function addLine(productId, size = '', color = '', qty = null) {
    qty = qty == null ? qtyStep(size) : clampQty(qty, size);
    const i = idx++;
    linesEl.insertAdjacentHTML('beforeend', lineHtml(i, productId || '', size, color, qty));
    const row = linesEl.querySelector(`.order-line[data-i="${i}"]`);
    if (row) {
        if (size) row.querySelector('.size-select').value = size;
        if (color) row.querySelector('.color-select').value = color;
        refreshPreview(row);
    }
    refreshSummary();
}

function refreshPreview(row) {
    const size = row.querySelector('.size-select')?.value || '';
    const color = row.querySelector('.color-select')?.value || '';
    const preview = row.querySelector('.line-preview');
    if (preview) preview.innerHTML = optionTag(size, color);
    syncQtyInput(row);
    refreshSummary();
}

function refreshSummary() {
    if (!summaryEl) return;
    const rows = [...linesEl.querySelectorAll('.order-line')];
    if (!rows.length) {
        summaryEl.hidden = true;
        summaryEl.innerHTML = '';
        return;
    }
    const byProduct = new Map();
    rows.forEach(row => {
        const productId = row.querySelector('.product-select')?.value || '';
        const p = findProduct(productId);
        const size = row.querySelector('.size-select')?.value || '';
        const color = row.querySelector('.color-select')?.value || '';
        const qty = Number(row.querySelector('.qty-input')?.value || 6);
        if (!byProduct.has(String(productId))) {
            byProduct.set(String(productId), { name: p?.label || 'Product', unit: p?.unit || 'Pairs', sizes: new Map() });
        }
        const prod = byProduct.get(String(productId));
        const sizeKey = String(size);
        if (!prod.sizes.has(sizeKey)) prod.sizes.set(sizeKey, []);
        prod.sizes.get(sizeKey).push({ color, qty });
    });
    let html = '<h4 style="margin:0 0 .55rem">Order preview</h4>';
    byProduct.forEach(prod => {
        html += `<div class="summary-card"><div class="summary-head">${esc(prod.name)}</div>`;
        prod.sizes.forEach((lines, sizeKey) => {
            html += `<div class="summary-size"><div class="summary-size-title">${sizeKey ? 'Size ' + esc(sizeKey) : 'Standard size'} <span>· ${lines.length} colour${lines.length === 1 ? '' : 's'}</span></div>`;
            lines.forEach(line => {
                html += `<div class="summary-line"><span>${esc(line.color || 'Standard colour')}</span><strong>${line.qty} ${esc(prod.unit || 'Pairs')}</strong></div>`;
            });
            html += '</div>';
        });
        html += '</div>';
    });
    summaryEl.innerHTML = html;
    summaryEl.hidden = false;
}

function resetBuilderState(p) {
    builderSize = (p.sizes || [])[0] || '';
    builderColors = (p.colors || [])[0] ? [(p.colors || [])[0]] : [];
}

function renderBuilder() {
    const p = findProduct(builderProduct.value);
    if (!builderSizesEl || !builderColorsEl) return;
    builderSizesEl.innerHTML = (p.sizes || []).length
        ? (p.sizes || []).map(s => `<button type="button" class="b-chip${String(builderSize)===String(s)?' on':''}" data-size="${esc(s)}">${esc(s)}</button>`).join('')
        : '<span style="color:#64748b;font-size:.85rem">Standard size</span>';
    const availableColors = (p.colors || []).map(c => `<button type="button" class="b-chip${builderColors.includes(c)?' on':''}" data-color="${esc(c)}">${esc(c)}</button>`).join('');
    const unavailableColors = (p.unavailable_colors || []).map(c => `<button type="button" class="b-chip na" disabled title="Not available">${esc(c)} · NA</button>`).join('');
    builderColorsEl.innerHTML = (availableColors || unavailableColors)
        ? availableColors + unavailableColors
        : '<span style="color:#64748b;font-size:.85rem">Standard colour</span>';
    builderSizesEl.querySelectorAll('[data-size]').forEach(btn => btn.addEventListener('click', () => {
        builderSize = btn.dataset.size;
        renderBuilder();
    }));
    builderColorsEl.querySelectorAll('[data-color]').forEach(btn => btn.addEventListener('click', () => {
        const c = btn.dataset.color;
        if (builderColors.includes(c)) builderColors = builderColors.filter(x => x !== c);
        else builderColors.push(c);
        renderBuilder();
    }));
}

document.getElementById('addLine')?.addEventListener('click', () => addLine(builderProduct?.value || preselect || ''));
document.getElementById('addVariants')?.addEventListener('click', () => {
    builder.hidden = !builder.hidden;
    if (!builder.hidden) {
        resetBuilderState(findProduct(builderProduct.value));
        renderBuilder();
    }
});
builderProduct?.addEventListener('change', () => {
    resetBuilderState(findProduct(builderProduct.value));
    renderBuilder();
});
document.getElementById('builderApply')?.addEventListener('click', () => {
    const productId = builderProduct.value;
    const p = findProduct(productId);
    const cols = builderColors.length ? builderColors : ((p.colors || []).length ? [] : ['']);
    if (!cols.length && (p.colors || []).length) {
        alert('Select at least one colour.');
        return;
    }
    cols.forEach(color => addLine(productId, builderSize || '', color || '', qtyStep(builderSize || '')));
    builder.hidden = true;
});

linesEl.addEventListener('click', e => {
    if (!e.target.classList.contains('remove-line')) return;
    const rows = linesEl.querySelectorAll('.order-line');
    if (rows.length > 1) {
        e.target.closest('.order-line').remove();
        refreshSummary();
    }
});
linesEl.addEventListener('change', e => {
    const row = e.target.closest('.order-line');
    if (!row) return;
    if (e.target.classList.contains('product-select')) {
        const size = row.querySelector('.size-select')?.value || '';
        const color = row.querySelector('.color-select')?.value || '';
        const qty = row.querySelector('input[type=number]')?.value || 6;
        row.outerHTML = lineHtml(row.dataset.i, e.target.value, size, color, qty);
        const next = linesEl.querySelector(`.order-line[data-i="${row.dataset.i}"]`);
        if (next) refreshPreview(next);
        return;
    }
    if (e.target.classList.contains('size-select') || e.target.classList.contains('color-select') || e.target.classList.contains('qty-input')) {
        refreshPreview(row);
    }
});
linesEl.addEventListener('change', e => {
    if (!e.target.classList.contains('qty-input')) return;
    let next = Math.max(6, parseInt(e.target.value || 6, 10) || 6);
    next = Math.max(6, Math.round(next / 6) * 6);
    e.target.value = next;
    refreshSummary();
});
linesEl.addEventListener('input', e => {
    if (e.target.classList.contains('qty-input')) refreshSummary();
});

if (products.length) {
    builderProduct.innerHTML = products.map(pr => `<option value="${pr.id}" ${String(pr.id) === String(preselect) ? 'selected' : ''}>${esc(pr.label)}</option>`).join('');
    resetBuilderState(findProduct(builderProduct.value));
    if (prefillVariants.length && preselect) {
        prefillVariants.forEach(row => addLine(preselect, row.size || '', row.color || '', row.quantity || 6));
    } else {
        addLine(preselect || '');
    }
    refreshSummary();
}
</script>
@endpush
