@extends('layouts.frontend')
@section('title', 'Reset Password')
@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Reset password</h1>
        <p>Choose a new password for your account.</p>
        @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.update') }}" class="form-grid">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label><span>Email</span><input type="email" name="email" value="{{ old('email', $email) }}" required></label>
            <label><span>New password</span><input type="password" name="password" required></label>
            <label><span>Confirm password</span><input type="password" name="password_confirmation" required></label>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </div>
</section>
@endsection
