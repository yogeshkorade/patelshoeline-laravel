<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderTracking;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = OrderTracking::query()
            ->with([
                'order:id,order_number,shop_name,customer_name,customer_phone,shipping_address,status,created_at,user_id',
                'user:id,name,phone,shop_name,address,city,state',
            ])
            ->latest();

        if ($user->canManageOrderOps()) {
            if ($request->filled('user_id')) {
                $query->where('user_id', (int) $request->user_id);
            }
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('order_id')) {
            $query->where('order_id', (int) $request->order_id);
        }

        if ($request->filled('q') && $user->canManageOrderOps()) {
            $term = '%'.trim((string) $request->q).'%';
            $query->where(function ($w) use ($term) {
                $w->where('transport_name', 'like', $term)
                    ->orWhere('transport_contact', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhere('lr_number', 'like', $term)
                    ->orWhere('vehicle_number', 'like', $term)
                    ->orWhere('driver_name', 'like', $term)
                    ->orWhere('driver_phone', 'like', $term)
                    ->orWhereHas('order', function ($o) use ($term) {
                        $o->where('shop_name', 'like', $term)
                            ->orWhere('customer_name', 'like', $term)
                            ->orWhere('customer_phone', 'like', $term)
                            ->orWhere('shipping_address', 'like', $term)
                            ->orWhere('order_number', 'like', $term);
                    })
                    ->orWhereHas('user', function ($u) use ($term) {
                        $u->where('shop_name', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('phone', 'like', $term)
                            ->orWhere('address', 'like', $term);
                    });
            });
        }

        $rows = $query->paginate(min(50, max(1, (int) $request->get('per_page', 20))));

        return response()->json($rows);
    }

    public function show(Request $request, OrderTracking $tracking)
    {
        $user = $request->user();
        if (! $user->canManageOrderOps() && (int) $tracking->user_id !== (int) $user->id) {
            abort(403);
        }

        $tracking->load([
            'order:id,order_number,shop_name,customer_name,customer_phone,shipping_address,status,created_at',
            'user:id,name,phone,shop_name,address,city,state',
        ]);

        return response()->json(['data' => $tracking]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $data = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'user_id' => 'nullable|exists:users,id',
            'transport_name' => 'nullable|string|max:160',
            'transport_contact' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
            'lr_number' => 'nullable|string|max:80',
            'vehicle_number' => 'nullable|string|max:40',
            'driver_name' => 'nullable|string|max:120',
            'driver_phone' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:40',
            'dispatch_date' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        $userId = $data['user_id'] ?? null;
        if (! $userId && ! empty($data['order_id'])) {
            $userId = Order::where('id', $data['order_id'])->value('user_id');
        }

        $orderStatus = 'dispatched';
        if (! empty($data['order_id'])) {
            $orderStatus = (string) (Order::where('id', $data['order_id'])->value('status') ?: 'dispatched');
        }

        $tracking = OrderTracking::create([
            ...$data,
            'user_id' => $userId,
            'status' => $data['status'] ?? $orderStatus,
        ]);

        return response()->json(['data' => $tracking->load('order')], 201);
    }

    public function update(Request $request, OrderTracking $tracking)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $data = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'user_id' => 'nullable|exists:users,id',
            'transport_name' => 'nullable|string|max:160',
            'transport_contact' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
            'lr_number' => 'nullable|string|max:80',
            'vehicle_number' => 'nullable|string|max:40',
            'driver_name' => 'nullable|string|max:120',
            'driver_phone' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:40',
            'dispatch_date' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        if (array_key_exists('order_id', $data) && empty($data['user_id']) && ! empty($data['order_id'])) {
            $data['user_id'] = Order::where('id', $data['order_id'])->value('user_id');
        }

        $tracking->update($data);

        return response()->json(['data' => $tracking->fresh()->load('order')]);
    }
}
