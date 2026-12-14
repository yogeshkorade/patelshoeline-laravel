@php
    use App\Models\AppNotification;
    $isAdminBell = auth()->check() && auth()->user()->isAdmin();
    $bellQuery = AppNotification::query()->latest();
    if ($isAdminBell) {
        $bellQuery->where('audience', 'admin');
        $readRoute = 'admin.notifications.read';
        $readAllRoute = 'admin.notifications.readAll';
        $allRoute = 'admin.notifications';
    } else {
        $bellQuery->where('audience', 'user')->where('user_id', auth()->id());
        $readRoute = 'account.notifications.read';
        $readAllRoute = 'account.notifications.readAll';
        $allRoute = 'account.notifications';
    }
    $bellItems = (clone $bellQuery)->take(8)->get();
    $bellUnread = (clone $bellQuery)->whereNull('read_at')->count();
@endphp
<div class="notif-wrap" id="notifWrap">
    <button type="button" class="notif-bell" id="notifBell" aria-label="Notifications">
        <i class="fa-solid fa-bell"></i>
        @if($bellUnread > 0)
            <span class="notif-badge">{{ $bellUnread > 9 ? '9+' : $bellUnread }}</span>
        @endif
    </button>
    <div class="notif-panel" id="notifPanel" hidden>
        <div class="notif-panel-head">
            <strong>Notifications</strong>
            @if($bellUnread > 0)
                <form method="POST" action="{{ route($readAllRoute) }}">@csrf<button type="submit" class="notif-link-btn">Mark all read</button></form>
            @endif
        </div>
        <div class="notif-list">
            @forelse($bellItems as $n)
                <form method="POST" action="{{ route($readRoute, $n) }}" class="notif-item {{ $n->read_at ? '' : 'is-unread' }}">
                    @csrf
                    <button type="submit" class="notif-item-btn">
                        <span class="notif-dot type-{{ $n->type }}"></span>
                        <span class="notif-body">
                            <strong>{{ $n->title }}</strong>
                            @if($n->message)<small>{{ $n->message }}</small>@endif
                            <em>{{ $n->created_at?->diffForHumans() }}</em>
                        </span>
                    </button>
                </form>
            @empty
                <div class="notif-empty">No notifications yet</div>
            @endforelse
        </div>
        <a class="notif-footer" href="{{ route($allRoute) }}">View all</a>
    </div>
</div>
