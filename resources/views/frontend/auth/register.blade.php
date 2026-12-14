@extends('layouts.frontend')
@section('title', 'Register')
@section('content')
<section class="auth-wrap">
    <div class="auth-card" style="max-width:560px">
        <div class="login-brand" style="margin-bottom:1rem">
            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}">
            <div>
                <h1>Create shop account</h1>
                <p>{{ config('brand.name') }} · {{ config('brand.tagline') }}</p>
            </div>
        </div>
        @if($errors->any())
            <div class="alert err">
                <ul style="margin:0;padding-left:1.1rem">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('register') }}" class="form-grid" id="registerForm">
            @csrf
            <input type="hidden" name="user_type" value="shop">
            <div class="grid-2" style="gap:.75rem">
                <label>
                    <span>Full name</span>
                    <div class="input-icon"><i class="fa-solid fa-user"></i><input type="text" name="name" value="{{ old('name') }}" required></div>
                </label>
                <label>
                    <span>Mobile number *</span>
                    <div class="input-icon"><i class="fa-solid fa-mobile-screen"></i><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile" inputmode="numeric" required></div>
                </label>
            </div>
            <label>
                <span>Email</span>
                <div class="input-icon"><i class="fa-solid fa-envelope"></i><input type="email" name="email" value="{{ old('email') }}" required></div>
            </label>
            <div class="grid-2" style="gap:.75rem">
                <label>
                    <span>Password</span>
                    <div class="input-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" id="regPassword" required>
                        <button type="button" class="toggle-pass" data-target="regPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </label>
                <label>
                    <span>Confirm password</span>
                    <div class="input-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password_confirmation" id="regPasswordConfirm" required>
                        <button type="button" class="toggle-pass" data-target="regPasswordConfirm" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </label>
            </div>
            <div id="shopFields" class="form-grid" style="gap:.75rem;padding:.75rem;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
                <label>
                    <span>Shop / Business name *</span>
                    <div class="input-icon"><i class="fa-solid fa-store"></i><input type="text" name="shop_name" value="{{ old('shop_name') }}" required></div>
                </label>
                <label>
                    <span>GST number</span>
                    <div class="input-icon"><i class="fa-solid fa-file-invoice"></i><input type="text" name="gst_number" value="{{ old('gst_number') }}"></div>
                </label>
                <div class="grid-2" style="gap:.75rem">
                    <label>
                        <span>City</span>
                        <div class="input-icon"><i class="fa-solid fa-city"></i><input type="text" name="city" value="{{ old('city') }}"></div>
                    </label>
                    <label>
                        <span>State</span>
                        <div class="input-icon"><i class="fa-solid fa-map"></i><input type="text" name="state" value="{{ old('state') }}"></div>
                    </label>
                </div>
                <label><span>Address</span><textarea name="address" rows="2">{{ old('address') }}</textarea></label>
            </div>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-user-plus"></i> Create account</button>
        </form>
        <div class="auth-links">
            <a href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket"></i> Already have an account? Sign in</a>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function(){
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
