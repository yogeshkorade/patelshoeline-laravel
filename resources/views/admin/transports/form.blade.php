@extends('layouts.admin')
@section('title', $transport->exists ? 'Edit Transport' : 'Add Transport')
@section('page_icon', 'fa-solid fa-bus')
@section('page_title', $transport->exists ? 'Edit Transport' : 'Add Transport')
@section('page_subtitle', 'Reusable transport profile for order tracking')

@section('content')
<form method="POST" action="{{ $transport->exists ? route('admin.transports.update', $transport) : route('admin.transports.store') }}" class="panel" style="max-width:760px">
    @csrf
    @if($transport->exists) @method('PUT') @endif

    <div class="row g-2">
        <div class="col-md-6">
            <label class="form-label">Transport name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $transport->name) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Contact number</label>
            <input type="text" name="contact" class="form-control" value="{{ old('contact', $transport->contact) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Vehicle number</label>
            <input type="text" name="vehicle_number" class="form-control" value="{{ old('vehicle_number', $transport->vehicle_number) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Driver name</label>
            <input type="text" name="driver_name" class="form-control" value="{{ old('driver_name', $transport->driver_name) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Driver phone</label>
            <input type="text" name="driver_phone" class="form-control" value="{{ old('driver_phone', $transport->driver_phone) }}">
        </div>
        <div class="col-12">
            <label class="form-label">Address</label>
            <textarea name="address" rows="2" class="form-control">{{ old('address', $transport->address) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $transport->notes) }}</textarea>
        </div>
        <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $transport->is_active ?? true))>
                <label class="form-check-label" for="is_active">Active (shown in tracking picker)</label>
            </div>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary">{{ $transport->exists ? 'Save changes' : 'Add transport' }}</button>
        <a href="{{ route('admin.transports.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
