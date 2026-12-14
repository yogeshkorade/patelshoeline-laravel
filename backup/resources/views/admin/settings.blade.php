@extends('layouts.admin')
@section('title', 'Settings')
@section('page_icon', 'fa-solid fa-gear')
@section('page_title', 'Settings')
@section('page_subtitle', 'Profile and security')

@section('content')
<div class="settings-grid">
    <div class="settings-card">
        <h2><i class="fa-solid fa-user"></i> Profile</h2>
        <p>Update your account details.</p>
        <form method="POST" action="{{ route('admin.settings.profile') }}">
            @csrf
            <div class="mb-2">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="mb-2">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Mobile</label>
                <input type="text" class="form-control" value="{{ $user->phone }}" readonly disabled>
                <small class="text-muted">Mobile number cannot be changed.</small>
            </div>
            <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save profile</button>
        </form>
    </div>

    <div class="settings-card">
        <h2><i class="fa-solid fa-shield-halved"></i> Security</h2>
        <p>Change your password.</p>
        <form method="POST" action="{{ route('admin.settings.password') }}">
            @csrf
            <div class="mb-2">
                <label class="form-label">Current password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-2">
                <label class="form-label">New password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm password</label>
                <input type="password" name="password_confirmation" class="form-control" minlength="6" required>
            </div>
            <button class="btn btn-primary"><i class="fa-solid fa-key me-1"></i>Update password</button>
        </form>
    </div>
</div>
@endsection
