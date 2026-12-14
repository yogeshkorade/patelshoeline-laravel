<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('brand.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin-panel.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="admin-app">
@php $u = auth()->user(); @endphp

<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-brand">
        <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}">
        <div>
            <strong>{{ config('brand.name') }}</strong>
        </div>
    </div>

    <nav class="admin-nav">
        <p class="nav-label">Main</p>
        @if($u->canManageCatalog())
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>
        <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-column"></i> Reports
        </a>
        <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
            <i class="fa-solid fa-shoe-prints"></i> Products
        </a>
        <a href="{{ route('admin.sliders.index') }}" class="{{ request()->routeIs('admin.sliders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-images"></i> Home Slider
        </a>
        @endif
        <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bag-shopping"></i> Orders
        </a>
        @if($u->canManageCatalog())
        <a href="{{ route('admin.invoices.index') }}" class="{{ request()->routeIs('admin.invoices.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-invoice"></i> Invoices
        </a>
        <a href="{{ route('admin.ledgers.index') }}" class="{{ request()->routeIs('admin.ledgers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-book"></i> Ledgers
        </a>
        <a href="{{ route('admin.trackings.index') }}" class="{{ request()->routeIs('admin.trackings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-truck"></i> Tracking
        </a>
        <a href="{{ route('admin.transports.index') }}" class="{{ request()->routeIs('admin.transports.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bus"></i> Transports
        </a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i> Users
        </a>

        @php
            $opt = request()->route('type');
            $optionsOpen = request()->routeIs('admin.options.*') || filled($opt);
        @endphp
        <div class="nav-group {{ $optionsOpen ? 'is-open' : '' }}" id="optionsNavGroup">
            <button type="button" class="nav-group-toggle {{ $optionsOpen ? 'active' : '' }}" id="optionsNavToggle" aria-expanded="{{ $optionsOpen ? 'true' : 'false' }}">
                <span><i class="fa-solid fa-sliders"></i> Manage Options</span>
                <i class="fa-solid fa-chevron-down nav-caret"></i>
            </button>
            <div class="nav-group-body">
                <a href="{{ route('admin.options.index', 'categories') }}" class="{{ $opt === 'categories' ? 'active' : '' }}"><i class="fa-solid fa-layer-group"></i> Category</a>
                <a href="{{ route('admin.options.index', 'genders') }}" class="{{ $opt === 'genders' ? 'active' : '' }}"><i class="fa-solid fa-venus-mars"></i> Gender</a>
                <a href="{{ route('admin.options.index', 'styles') }}" class="{{ $opt === 'styles' ? 'active' : '' }}"><i class="fa-solid fa-shirt"></i> Styles</a>
                <a href="{{ route('admin.options.index', 'brands') }}" class="{{ $opt === 'brands' ? 'active' : '' }}"><i class="fa-solid fa-building"></i> Brand</a>
                <a href="{{ route('admin.options.index', 'colors') }}" class="{{ $opt === 'colors' ? 'active' : '' }}"><i class="fa-solid fa-palette"></i> Color</a>
                <a href="{{ route('admin.options.index', 'sizes') }}" class="{{ $opt === 'sizes' ? 'active' : '' }}"><i class="fa-solid fa-ruler-horizontal"></i> Size / Groups</a>
                <a href="{{ route('admin.options.index', 'others') }}" class="{{ $opt === 'others' ? 'active' : '' }}"><i class="fa-solid fa-ellipsis"></i> Other</a>
            </div>
        </div>
        @endif

        <p class="nav-label">Account</p>
        <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
            <i class="fa-solid fa-gear"></i> Settings
        </a>
    </nav>
</aside>

<div class="admin-shell">
    <header class="admin-header">
        <button type="button" class="admin-menu-btn" id="sidebarToggle" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <div class="admin-header-title">
            <h1><i class="@yield('page_icon', 'fa-solid fa-gauge-high')"></i> @yield('page_title', 'Dashboard')</h1>
            <p>@yield('page_subtitle', config('brand.tagline'))</p>
        </div>
        <div class="admin-header-actions">
            @include('partials.notifications-bell')
            <span class="admin-badge">{{ $u->roleLabel() }}</span>
            <div class="admin-user">
                <div class="admin-avatar">{{ strtoupper(substr($u->name ?? 'A', 0, 1)) }}</div>
                <div>
                    <strong>{{ $u->name ?? 'Admin' }}</strong>
                    <small>{{ $u->roleLabel() }}</small>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="admin-logout" title="Sign out"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="admin-main">
        @if(session('shop_login'))
            @include('admin.partials.credentials-banner')
        @endif
        @if(session('success'))
            <div class="admin-alert ok"><i class="fa-solid fa-circle-check me-1"></i>{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="admin-alert err"><i class="fa-solid fa-circle-exclamation me-1"></i>{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="admin-alert err">
                <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="admin-footer">
        <span>© {{ date('Y') }} {{ config('brand.name') }}</span>
        <span>{{ $u->email ?? '' }}</span>
    </footer>
</div>

<div class="admin-overlay" id="sidebarOverlay"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
  const body = document.body;
  document.getElementById('sidebarToggle')?.addEventListener('click', () => body.classList.toggle('sidebar-open'));
  document.getElementById('sidebarOverlay')?.addEventListener('click', () => body.classList.remove('sidebar-open'));
  document.getElementById('optionsNavToggle')?.addEventListener('click', () => {
    const group = document.getElementById('optionsNavGroup');
    const open = group.classList.toggle('is-open');
    document.getElementById('optionsNavToggle').setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  window.initDataTable = function (selector, options = {}) {
    if (!window.jQuery || !$.fn.DataTable) return null;
    const defaults = {
      pageLength: 25,
      order: [],
      language: { search: '', searchPlaceholder: 'Search...' },
      columnDefs: [{ orderable: false, targets: -1 }],
    };
    return $(selector).DataTable(Object.assign({}, defaults, options));
  };
  const wrap = document.getElementById('notifWrap');
  const bell = document.getElementById('notifBell');
  const panel = document.getElementById('notifPanel');
  if (bell && panel) {
    bell.addEventListener('click', (e) => { e.stopPropagation(); panel.hidden = !panel.hidden; });
    document.addEventListener('click', (e) => { if (wrap && !wrap.contains(e.target)) panel.hidden = true; });
  }
})();
</script>
@stack('scripts')
</body>
</html>
