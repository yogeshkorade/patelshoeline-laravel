<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password · {{ config('brand.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/auth-brand.css') }}" rel="stylesheet">
</head>
<body class="auth-screen">
<div class="auth-shell">
    <div class="auth-panel">
        <div class="auth-brand">
            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="auth-logo">
            <p class="auth-eyebrow">{{ config('brand.name') }} · Secure reset</p>
            <h1>{{ config('brand.tagline') }}</h1>
        </div>

        @if($errors->any())
            <div class="auth-alert err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.password.update') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', $email) }}" required>
            </label>
            <label>
                <span>New password</span>
                <input type="password" name="password" minlength="6" required>
            </label>
            <label>
                <span>Confirm password</span>
                <input type="password" name="password_confirmation" minlength="6" required>
            </label>
            <button type="submit" class="auth-btn">Update password</button>
        </form>
        <p class="auth-foot"><a href="{{ route('admin.login') }}">← Back to login</a></p>
    </div>
</div>
</body>
</html>
