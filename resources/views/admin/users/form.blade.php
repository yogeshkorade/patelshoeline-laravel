@extends('layouts.admin')
@section('title', $user->exists ? 'Edit User' : 'Add User')
@section('page_icon', 'fa-solid fa-users')
@section('page_title', $user->exists ? 'Edit User' : 'Add User')
@section('page_subtitle', $kind === 'staff' ? 'Staff account with a role' : 'Shop owner or individual account')

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="panel form-wide">
    @csrf
    @if($user->exists) @method('PUT') @endif

    <div class="panel-head"><h2><i class="fa-solid fa-id-card"></i> Account details</h2></div>
    <div class="row g-2">
        <div class="col-md-6">
            <label class="form-label">Role *</label>
            <select name="role" id="roleSelect" class="form-select" required>
                <option value="customer" @selected(old('role', $user->role) === 'customer')>Retailer / Shop owner</option>
                <option value="sales_executive" @selected(old('role', $user->role) === 'sales_executive')>Sales manager</option>
                <option value="sub_admin" @selected(old('role', $user->role) === 'sub_admin')>Sub admin</option>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                @if(auth()->user()->role === 'super_admin' || old('role', $user->role) === 'super_admin')
                <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super admin</option>
                @endif
            </select>
            <div class="form-text">Sales managers can place orders for shops and add retailers. Sub admins get the full panel.</div>
        </div>
        <div class="col-md-6">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active ?? true))>
                <label class="form-check-label" for="is_active">Active</label>
            </div>
        </div>

        <div class="col-md-6" id="typeBlock">
            <label class="form-label">Retailer type</label>
            <div class="d-flex gap-3">
                <label class="chip"><input type="radio" name="user_type" value="individual" @checked(old('user_type', $user->user_type ?? 'shop') === 'individual')> <span>Individual</span></label>
                <label class="chip"><input type="radio" name="user_type" value="shop" @checked(old('user_type', $user->user_type ?? 'shop') === 'shop')> <span>Shop</span></label>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label">Name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
        </div>
    </div>

    <div id="shopBlock" class="row g-2 mt-1">
        <div class="col-md-6">
            <label class="form-label">Shop name *</label>
            <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $user->shop_name) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">GST number</label>
            <input type="text" name="gst_number" class="form-control" value="{{ old('gst_number', $user->gst_number) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-control" value="{{ old('city', $user->city) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-control" value="{{ old('state', $user->state) }}">
        </div>
        <div class="col-12">
            <label class="form-label">Address</label>
            <textarea name="address" rows="2" class="form-control">{{ old('address', $user->address) }}</textarea>
        </div>
    </div>

    <div class="row g-2 mt-2">
        <div class="col-md-6">
            <label class="form-label">Password {{ $user->exists ? '(leave blank to keep)' : '*' }}</label>
            <input type="password" name="password" class="form-control" @unless($user->exists) required @endunless minlength="6">
        </div>
        <div class="col-md-6">
            <label class="form-label">Confirm password</label>
            <input type="password" name="password_confirmation" class="form-control" minlength="6">
        </div>
    </div>

    <div class="mt-3">
        <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
        <a href="{{ route('admin.users.index', ['tab' => $kind === 'staff' ? 'staff' : 'customers']) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
@push('scripts')
<script>
function syncRoleBlocks() {
  const role = document.getElementById('roleSelect').value;
  const isCustomer = role === 'customer';
  document.getElementById('typeBlock').classList.toggle('d-none', !isCustomer);
  const type = document.querySelector('input[name="user_type"]:checked')?.value || 'shop';
  document.getElementById('shopBlock').classList.toggle('d-none', !(isCustomer && type === 'shop'));
}
document.getElementById('roleSelect').addEventListener('change', syncRoleBlocks);
document.querySelectorAll('input[name="user_type"]').forEach(r => r.addEventListener('change', syncRoleBlocks));
syncRoleBlocks();
</script>
@endpush
