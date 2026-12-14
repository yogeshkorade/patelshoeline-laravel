<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password · {{ config('brand.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/auth-brand.css') }}" rel="stylesheet">
</head>
<body class="auth-screen">
<div class="auth-shell">
    <div class="auth-panel">
        <div class="auth-brand">
            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="auth-logo">
            <p class="auth-eyebrow">{{ config('brand.name') }} · Account recovery</p>
            <h1>{{ config('brand.tagline') }}</h1>
        </div>

        @if(session('success'))
            <div class="auth-alert ok">{{ session('success') }}</div>
        @endif
        @if(session('reset_url'))
            <div class="auth-alert link">
                <strong>Local reset link</strong>
                <a href="{{ session('reset_url') }}">{{ session('reset_url') }}</a>
            </div>
        @endif
        @if($errors->any())
            <div class="auth-alert err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.password.email') }}" class="auth-form">
            @csrf
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', 'admin@patelshoeline.com') }}" required>
            </label>
            <button type="submit" class="auth-btn">Send reset link</button>
        </form>
        <p class="auth-foot"><a href="{{ route('admin.login') }}">← Back to login</a></p>
    </div>
</div>
</body>
</html>
