@php $adminMode = !empty($isAdmin); @endphp
@extends($adminMode ? 'layouts.admin' : 'layouts.frontend')

@section('title', 'Notifications')
@section('page_icon', 'fa-solid fa-bell')
@section('page_title', 'Notifications')
@section('page_subtitle', 'Alerts and order updates')

@section('content')
@unless($adminMode)
<section class="page-hero">
    <div class="container" style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap">
        <div>
            <h1>Notifications</h1>
            <p>Order updates and account alerts</p>
        </div>
        @if($unread > 0)
            <form method="POST" action="{{ route('account.notifications.readAll') }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Mark all read</button></form>
        @endif
    </div>
</section>
@endunless

<section class="{{ $adminMode ? '' : 'section' }}">
    <div class="{{ $adminMode ? '' : 'container' }}">
        @if($adminMode && $unread > 0)
            <div class="page-actions">
                <form method="POST" action="{{ route('admin.notifications.readAll') }}">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Mark all read</button></form>
            </div>
        @endif
        <div class="panel">
            @forelse($notifications as $n)
                <form method="POST" action="{{ route($adminMode ? 'admin.notifications.read' : 'account.notifications.read', $n) }}" class="notif-row {{ $n->read_at ? '' : 'is-unread' }}">
                    @csrf
                    <button type="submit" class="notif-row-btn">
                        <span class="notif-dot type-{{ $n->type }}"></span>
                        <span>
                            <strong>{{ $n->title }}</strong>
                            @if($n->message)<div class="text-muted small">{{ $n->message }}</div>@endif
                            <div class="small text-muted">{{ $n->created_at?->format('d M Y, h:i A') }}</div>
                        </span>
                    </button>
                </form>
            @empty
                <div class="text-muted p-3">No notifications yet.</div>
            @endforelse
        </div>
        <div class="mt-3">{{ $notifications->links() }}</div>
    </div>
</section>
@endsection

@push('styles')
<style>
.notif-row{border-bottom:1px solid #e5e7eb}
.notif-row:last-child{border-bottom:0}
.notif-row.is-unread{background:#eff6ff}
.notif-row-btn{width:100%;border:0;background:transparent;display:flex;gap:.75rem;align-items:flex-start;text-align:left;padding:.9rem;cursor:pointer}
.notif-row-btn strong{display:block}
</style>
@endpush
