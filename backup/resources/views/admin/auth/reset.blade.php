<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password · Patel Shoe Line</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/auth-brand.css') }}" rel="stylesheet">
</head>
<body class="auth-screen">
<div class="auth-shell">
    <div class="auth-panel">
        <div class="auth-brand">
            <img src="{{ asset('images/patel-shoe-line-logo.jpg') }}" alt="Patel Shoe Line" class="auth-logo">
            <p class="auth-eyebrow">Secure reset</p>
            <h1>Set new password</h1>
            <p class="auth-copy">Choose a new password for your admin account.</p>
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
