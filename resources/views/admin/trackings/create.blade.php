@extends('layouts.admin')
@section('title', 'Add Tracking')
@section('page_icon', 'fa-solid fa-truck')
@section('page_title', 'Add Tracking')
@section('page_subtitle', 'Select existing transport or add new · LR/PR and more')

@section('content')
@php
    $transportList = ($transports ?? collect())->map(fn ($t) => [
        'id' => $t->id,
        'name' => $t->name,
        'contact' => $t->contact,
        'vehicle_number' => $t->vehicle_number,
        'driver_name' => $t->driver_name,
        'driver_phone' => $t->driver_phone,
    ])->values();
    $defaultName = old('transport_name', $lastTransport->name ?? $lastTransport->transport_name ?? '');
@endphp
<div class="panel" style="max-width:760px">
    <form method="POST" action="{{ route('admin.trackings.store') }}" id="trackingForm">
        @csrf
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label">Shop</label>
                <select name="user_id" class="form-select">
                    <option value="">Select shop</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}" @selected((string) old('user_id', $prefill['user_id'] ?? '') === (string) $shop->id)>
                            {{ $shop->shop_name ?: $shop->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Order</label>
                <select name="order_id" class="form-select">
                    <option value="">Optional</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->id }}" @selected((string) old('order_id', $prefill['order_id'] ?? '') === (string) $order->id)>
                            {{ $order->order_number }} · {{ $order->shop_name ?: $order->customer_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Transport</label>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <label class="chip"><input type="radio" name="transport_mode" value="pick" id="modePick" checked> <span>Select existing</span></label>
                    <label class="chip"><input type="radio" name="transport_mode" value="new" id="modeNew"> <span>Add new</span></label>
                    <a href="{{ route('admin.transports.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Manage transports</a>
                </div>
                <div id="pickBlock">
                    <select id="transportSelect" class="form-select">
                        <option value="">Choose transport…</option>
                        @foreach($transports as $t)
                            <option value="{{ $t->id }}" @selected($defaultName && strcasecmp($defaultName, $t->name) === 0)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @if($transports->isEmpty())
                        <p class="small text-muted mt-1 mb-0">No saved transports. Switch to Add new or manage transports.</p>
                    @endif
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Transport name</label>
                <input type="text" name="transport_name" id="f_transport_name" class="form-control" value="{{ old('transport_name', $lastTransport->name ?? $lastTransport->transport_name ?? '') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Transport number</label>
                <input type="text" name="transport_contact" id="f_transport_contact" class="form-control" value="{{ old('transport_contact', $lastTransport->contact ?? $lastTransport->transport_contact ?? '') }}" placeholder="Transport phone / number">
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
                <textarea name="address" rows="2" class="form-control">{{ old('address', $lastTransport->address ?? '') }}</textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Vehicle number</label>
                <input type="text" name="vehicle_number" id="f_vehicle_number" class="form-control" value="{{ old('vehicle_number', $lastTransport->vehicle_number ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Driver name</label>
                <input type="text" name="driver_name" id="f_driver_name" class="form-control" value="{{ old('driver_name', $lastTransport->driver_name ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Driver phone</label>
                <input type="text" name="driver_phone" id="f_driver_phone" class="form-control" value="{{ old('driver_phone', $lastTransport->driver_phone ?? '') }}">
            </div>
            <div class="col-12" id="saveTransportWrap" style="display:none">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="save_transport" value="1" id="save_transport" checked>
                    <label class="form-check-label" for="save_transport">Also save to transport list</label>
                </div>
            </div>
            <div class="col-12">
                <p class="small text-muted mb-0">Tracking status is managed from the order status on the order page (dispatched / in transit / out for delivery / delivered).</p>
            </div>
            <div class="col-12">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary">Save tracking</button>
            <a href="{{ route('admin.trackings.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
  const list = @json($transportList);
  const byId = Object.fromEntries(list.map((t) => [String(t.id), t]));
  const sel = document.getElementById('transportSelect');
  const pickBlock = document.getElementById('pickBlock');
  const saveWrap = document.getElementById('saveTransportWrap');
  const fields = {
    name: document.getElementById('f_transport_name'),
    contact: document.getElementById('f_transport_contact'),
    vehicle_number: document.getElementById('f_vehicle_number'),
    driver_name: document.getElementById('f_driver_name'),
    driver_phone: document.getElementById('f_driver_phone'),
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
    pickBlock.style.display = pick ? '' : 'none';
    saveWrap.style.display = pick ? 'none' : '';
    [fields.name, fields.contact, fields.vehicle_number, fields.driver_name, fields.driver_phone].forEach((el) => {
      el.readOnly = pick;
    });
    if (!pick) {
      fields.name.value = '';
      fields.contact.value = '';
      fields.vehicle_number.value = '';
      fields.driver_name.value = '';
      fields.driver_phone.value = '';
      sel.value = '';
    } else if (sel.value && byId[sel.value]) {
      applyTransport(byId[sel.value]);
    }
  }

  sel?.addEventListener('change', () => applyTransport(byId[sel.value]));
  document.getElementById('modePick')?.addEventListener('change', () => setMode('pick'));
  document.getElementById('modeNew')?.addEventListener('change', () => setMode('new'));

  if (sel?.value) applyTransport(byId[sel.value]);
  setMode(list.length ? 'pick' : 'new');
  if (!list.length) {
    document.getElementById('modeNew').checked = true;
  }
})();
</script>
@endpush
