<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->visible($request);

        $rows = $query->latest()->limit(40)->get()->map(function (AppNotification $n) {
            $n->setAttribute('message', AppNotification::stripAmounts($n->message));
            $n->setAttribute('title', AppNotification::stripAmounts($n->title) ?: $n->title);

            return $n;
        });

        return response()->json([
            'unread' => (clone $query)->whereNull('read_at')->count(),
            'data' => $rows,
        ]);
    }

    public function markRead(Request $request, AppNotification $notification)
    {
        abort_unless($this->owns($request, $notification), 403);
        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json(['data' => $notification->fresh()]);
    }

    public function markAllRead(Request $request)
    {
        $this->visible($request)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    private function visible(Request $request)
    {
        $user = $request->user();
        $query = AppNotification::query();
        if ($user->isAdmin()) {
            return $query->where('audience', 'admin');
        }

        return $query->where('audience', 'user')->where('user_id', $user->id);
    }

    private function owns(Request $request, AppNotification $notification): bool
    {
        $user = $request->user();
        if ($user->isAdmin() && $notification->audience === 'admin') {
            return true;
        }

        return $notification->audience === 'user' && (int) $notification->user_id === (int) $user->id;
    }
}
