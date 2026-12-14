@extends('layouts.admin')
@section('title', 'Users')
@section('page_icon', 'fa-solid fa-users')
@section('page_title', 'Users')
@section('page_subtitle', 'Shop owners and staff roles')
@section('content')
<div class="page-actions d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div class="btn-group">
        <a href="{{ route('admin.users.index', ['tab' => 'customers']) }}" class="btn btn-sm {{ $tab === 'customers' ? 'btn-primary' : 'btn-outline-secondary' }}">Shop / retailers</a>
        <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}" class="btn btn-sm {{ $tab === 'staff' ? 'btn-primary' : 'btn-outline-secondary' }}">Staff</a>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add shop</a>
        <a href="{{ route('admin.users.create', ['kind' => 'staff']) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-user-plus me-1"></i>Add staff</a>
    </div>
</div>

@if($tab === 'staff')
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="staffTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($staff as $user)
                <tr>
                    <td>
                        <strong>{{ $user->name }}</strong>
                        <div class="small text-muted">{{ $user->email }}</div>
                    </td>
                    <td><span class="badge text-bg-dark">{{ $user->roleLabel() }}</span></td>
                    <td>{{ $user->phone ?: '—' }}</td>
                    <td>
                        <form action="{{ route('admin.users.toggle', $user) }}" method="POST">
                            @csrf
                            <button class="btn btn-sm {{ $user->is_active ? 'btn-success' : 'btn-outline-secondary' }}" @disabled($user->id === auth()->id())>{{ $user->is_active ? 'Active' : 'Inactive' }}</button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-pen"></i></a>
                        @if($user->id !== auth()->id())
                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this staff user?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@else
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="usersTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Shop</th>
                    <th>Contact</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($customers as $user)
                <tr>
                    <td>
                        <strong>{{ $user->name }}</strong>
                        <div class="small text-muted">{{ $user->email }}</div>
                    </td>
                    <td><span class="badge text-bg-{{ $user->user_type === 'shop' ? 'primary' : 'secondary' }}">{{ ucfirst($user->user_type ?? 'individual') }}</span></td>
                    <td>
                        {{ $user->shop_name ?: '—' }}
                        @if($user->gst_number)<div class="small text-muted">GST: {{ $user->gst_number }}</div>@endif
                    </td>
                    <td>{{ $user->phone ?: '—' }}</td>
                    <td class="small">{{ collect([$user->city, $user->state])->filter()->join(', ') ?: '—' }}</td>
                    <td>
                        <form action="{{ route('admin.users.toggle', $user) }}" method="POST">
                            @csrf
                            <button class="btn btn-sm {{ $user->is_active ? 'btn-success' : 'btn-outline-secondary' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-pen"></i></a>
                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this user?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
@push('scripts')
<script>initDataTable('#usersTable'); initDataTable('#staffTable');</script>
@endpush
