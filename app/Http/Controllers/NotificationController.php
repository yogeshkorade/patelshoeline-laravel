<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user && $user->isAdmin();

        $base = AppNotification::query()->latest();
        if ($isAdmin) {
            $base->where('audience', 'admin');
        } else {
            $base->where('audience', 'user')->where('user_id', $user->id);
        }

        $unread = (clone $base)->whereNull('read_at')->count();
        $notifications = (clone $base)->paginate(20);

        if ($request->wantsJson()) {
            $items = (clone $base)->take(20)->get();

            return response()->json([
                'unread' => $unread,
                'items' => $items->map(fn (AppNotification $n) => [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => AppNotification::stripAmounts($n->title) ?: $n->title,
                    'message' => AppNotification::stripAmounts($n->message),
                    'link' => $n->link,
                    'read' => (bool) $n->read_at,
                    'time' => $n->created_at?->diffForHumans(),
                ]),
            ]);
        }

        return view('notifications.index', compact('notifications', 'isAdmin', 'unread'));
    }

    public function markRead(AppNotification $notification)
    {
        $user = Auth::user();
        abort_unless($this->canAccess($user, $notification), 403);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->link) {
            return redirect($notification->link);
        }

        return back();
    }

    public function markAllRead()
    {
        $user = Auth::user();
        $query = AppNotification::query()->whereNull('read_at');

        if ($user->isAdmin()) {
            $query->where('audience', 'admin');
        } else {
            $query->where('audience', 'user')->where('user_id', $user->id);
        }

        $query->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    private function canAccess($user, AppNotification $notification): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() && $notification->audience === 'admin') {
            return true;
        }

        return $notification->audience === 'user' && (int) $notification->user_id === (int) $user->id;
    }
}
