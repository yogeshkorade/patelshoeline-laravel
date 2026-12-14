<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') · Patel Shoe Line</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/frontend.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="site">
<header class="site-header">
    <div class="container nav-wrap">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/patel-shoe-line-logo.jpg') }}" alt="Patel Shoe Line">
            <span>Patel Shoe Line</span>
        </a>
        <button class="menu-toggle" id="navToggle" type="button" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <nav class="nav-links" id="navLinks">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About</a>
            <a href="{{ route('products') }}" class="{{ request()->routeIs('products*') ? 'active' : '' }}">Products</a>
            <a href="{{ route('services') }}" class="{{ request()->routeIs('services') ? 'active' : '' }}">Services</a>
            <a href="{{ route('testimonials') }}" class="{{ request()->routeIs('testimonials') ? 'active' : '' }}">Testimonials</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
        </nav>
        <div class="nav-cta" id="navCta">
            @auth
                @if(auth()->user()->role === 'customer')
                    @include('partials.notifications-bell')
                    <a class="btn btn-outline btn-sm" href="{{ route('account.orders') }}"><i class="fa-solid fa-bag-shopping"></i> My Orders</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('account.scan') }}"><i class="fa-solid fa-barcode"></i> Scan Order</a>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="btn btn-outline btn-sm" type="submit">Logout</button></form>
                @else
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.dashboard') }}">Admin</a>
                @endif
            @else
                <a class="btn btn-outline btn-sm" href="{{ route('login') }}">Sign in</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Register</a>
            @endauth
        </div>
    </div>
</header>

@yield('content')

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h4>Patel Shoe Line</h4>
            <p>Wholesale footwear for shops and retailers. Quality shoes across categories, styles and sizes.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="{{ route('products') }}">Products</a>
            <a href="{{ route('services') }}">Services</a>
            <a href="{{ route('testimonials') }}">Testimonials</a>
            <a href="{{ route('contact') }}">Contact</a>
        </div>
        <div>
            <h4>Account</h4>
            <a href="{{ route('register') }}">Create account</a>
            <a href="{{ route('login') }}">Sign in</a>
            <a href="{{ route('account.orders.create') }}">Place an order</a>
        </div>
    </div>
    <div class="container copy">© {{ date('Y') }} Patel Shoe Line. All rights reserved.</div>
</footer>
<script>
document.getElementById('navToggle')?.addEventListener('click', () => document.body.classList.toggle('nav-open'));
(function(){
  const wrap = document.getElementById('notifWrap');
  const bell = document.getElementById('notifBell');
  const panel = document.getElementById('notifPanel');
  if (!bell || !panel) return;
  bell.addEventListener('click', (e) => { e.stopPropagation(); panel.hidden = !panel.hidden; });
  document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) panel.hidden = true; });
})();
</script>
@stack('scripts')
</body>
</html>
