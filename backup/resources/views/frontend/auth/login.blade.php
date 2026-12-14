@extends('layouts.frontend')
@section('title', 'Login')
@section('content')
<section class="auth-wrap">
    <div class="auth-card login-card">
        <div class="login-brand">
            <img src="{{ asset('images/patel-shoe-line-logo.jpg') }}" alt="Patel Shoe Line">
            <div>
                <h1><i class="fa-solid fa-right-to-bracket"></i> Sign in</h1>
                <p>Use your email or mobile number to continue.</p>
            </div>
        </div>

        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert err">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

        <div class="login-tabs" role="tablist">
            <button type="button" class="active" data-mode="email"><i class="fa-solid fa-envelope"></i> Email</button>
            <button type="button" data-mode="mobile"><i class="fa-solid fa-mobile-screen"></i> Mobile</button>
        </div>

        <form method="POST" action="{{ route('login') }}" class="form-grid" id="loginForm">
            @csrf
            <label>
                <span id="loginLabel">Email</span>
                <div class="input-icon">
                    <i class="fa-solid fa-envelope" id="loginIcon"></i>
                    <input type="text" name="login" id="loginInput" value="{{ old('login') }}" placeholder="you@email.com" required autofocus autocomplete="username">
                </div>
            </label>
            <label>
                <span>Password</span>
                <div class="input-icon">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" id="passwordInput" required autocomplete="current-password">
                    <button type="button" class="toggle-pass" data-target="passwordInput" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                </div>
            </label>
            <div class="login-row">
                <label class="check-inline"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Sign in</button>
        </form>

        <div class="auth-links" style="justify-content:center;margin-top:1.1rem">
            <a href="{{ route('register') }}"><i class="fa-solid fa-user-plus"></i> New here? Create an account</a>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function(){
    const tabs = document.querySelectorAll('.login-tabs button');
    const input = document.getElementById('loginInput');
    const label = document.getElementById('loginLabel');
    const icon = document.getElementById('loginIcon');
    const old = @json(old('login'));
    function setMode(mode){
        tabs.forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
        if (mode === 'mobile') {
            label.textContent = 'Mobile number';
            input.placeholder = '10-digit mobile number';
            input.setAttribute('inputmode', 'numeric');
            icon.className = 'fa-solid fa-mobile-screen';
            if (!old) input.value = '';
        } else {
            label.textContent = 'Email';
            input.placeholder = 'you@email.com';
            input.removeAttribute('inputmode');
            icon.className = 'fa-solid fa-envelope';
            if (!old) input.value = '';
        }
        input.focus();
    }
    tabs.forEach(b => b.addEventListener('click', () => setMode(b.dataset.mode)));
    if (old && !String(old).includes('@')) setMode('mobile');

    document.querySelectorAll('.toggle-pass').forEach(btn => {
        btn.addEventListener('click', () => {
            const el = document.getElementById(btn.dataset.target);
            if (!el) return;
            const show = el.type === 'password';
            el.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
        });
    });
})();
</script>
@endpush
