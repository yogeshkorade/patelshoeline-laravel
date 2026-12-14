@extends('layouts.admin')
@section('title', 'Upload Invoice')
@section('page_icon', 'fa-solid fa-file-invoice')
@section('page_title', 'Upload Invoice')
@section('page_subtitle', 'Attach invoice file for a shop / order')

@section('content')
<div class="panel" style="max-width:720px">
    <form method="POST" action="{{ route('admin.invoices.store') }}" enctype="multipart/form-data">
        @csrf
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
                <label class="form-label">Shop</label>
                <select name="user_id" class="form-select">
                    <option value="">Select shop</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}" @selected((string) old('user_id', $prefill['user_id'] ?? '') === (string) $shop->id)>{{ $shop->shop_name ?: $shop->name }}</option>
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
            <div class="col-md-12">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Shop name</label>
                <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $prefill['shop_name'] ?? '') }}" placeholder="Blank if not available">
            </div>
            <div class="col-md-6">
                <label class="form-label">Owner name</label>
                <input type="text" name="owner_name" class="form-control" value="{{ old('owner_name', $prefill['owner_name'] ?? '') }}" placeholder="Blank if not available">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" rows="2" class="form-control" placeholder="Blank if not available">{{ old('address', $prefill['address'] ?? '') }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">File *</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Upload</button>
            <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
