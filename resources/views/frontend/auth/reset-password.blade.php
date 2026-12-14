@extends('layouts.frontend')
@section('title', 'Reset Password')
@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <div class="login-brand" style="margin-bottom:1rem">
            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}">
            <div>
                <h1>Reset password</h1>
                <p>{{ config('brand.name') }} · {{ config('brand.tagline') }}</p>
            </div>
        </div>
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
