@php $login = session('shop_login'); @endphp
@if(is_array($login))
<div class="admin-alert ok">
    <strong><i class="fa-solid fa-key me-1"></i>Login created for {{ $login['name'] ?? 'user' }}</strong>
    <div class="mt-1">Username: <strong>{{ $login['username'] ?? '' }}</strong></div>
    <div>Password: <strong>{{ $login['password'] ?? '' }}</strong></div>
    <div class="small mt-1">Share these details once. This password is not shown again.</div>
</div>
@endif
