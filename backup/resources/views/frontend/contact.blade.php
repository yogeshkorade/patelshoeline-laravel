@extends('layouts.frontend')
@section('title', 'Contact')
@section('content')
<section class="page-hero"><div class="container"><h1>Contact</h1><p>Talk to us about shop partnership or product supply.</p></div></section>
<section class="section"><div class="container grid-2">
    <div class="panel">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('contact.store') }}" class="form-grid">
            @csrf
            <label><span>Name</span><input type="text" name="name" value="{{ old('name') }}" required></label>
            <label><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required></label>
            <label><span>Phone</span><input type="text" name="phone" value="{{ old('phone') }}"></label>
            <label><span>Message</span><textarea name="message" rows="4" required>{{ old('message') }}</textarea></label>
            <button class="btn btn-primary" type="submit">Send message</button>
        </form>
    </div>
    <div class="panel">
        <h2 style="margin-top:0">Reach us</h2>
        <p><i class="fa-solid fa-envelope me-1"></i> hello@patelshoeline.com</p>
        <p><i class="fa-solid fa-phone me-1"></i> +91 99999 99999</p>
        <p><i class="fa-solid fa-location-dot me-1"></i> Latur, Maharashtra</p>
        <hr>
        <p>Shop owners can register and place orders directly:</p>
        <a href="{{ route('register') }}" class="btn btn-primary">Register your shop</a>
    </div>
</div></section>
@endsection
