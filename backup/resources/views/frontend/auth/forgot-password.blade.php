@extends('layouts.frontend')
@section('title', 'Forgot Password')
@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Forgot password</h1>
        <p>Enter your email and we’ll generate a reset link.</p>
        @if(session('success'))
            <div class="alert ok">
                {{ session('success') }}
                @if(session('reset_url'))
                    <div style="margin-top:.5rem;word-break:break-all">
                        <a href="{{ session('reset_url') }}">Open reset link</a>
                    </div>
                @endif
            </div>
        @endif
        @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}" class="form-grid">
            @csrf
            <label><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
            <button class="btn btn-primary" type="submit">Get reset link</button>
        </form>
        <div class="auth-links"><a href="{{ route('login') }}">Back to login</a></div>
    </div>
</section>
@endsection
