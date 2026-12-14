@extends('layouts.admin')
@section('title', 'Users')
@section('page_icon', 'fa-solid fa-users')
@section('page_title', 'Users')
@section('page_subtitle', 'Registered shops and individual users')
@section('content')
<div class="page-actions">
    <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add User</a>
</div>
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
            @foreach($users as $user)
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
                    <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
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
@endsection
@push('scripts')
<script>initDataTable('#usersTable');</script>
@endpush
