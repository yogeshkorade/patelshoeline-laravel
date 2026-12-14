<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderTracking;
use App\Models\Transport;
use App\Models\User;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index()
    {
        $trackings = OrderTracking::with(['order:id,order_number,status', 'user:id,name,shop_name'])
            ->latest()
            ->paginate(20);

        return view('admin.trackings.index', compact('trackings'));
    }

    public function create(Request $request)
    {
        $transports = Transport::query()->active()->orderBy('name')->get([
            'id', 'name', 'contact', 'vehicle_number', 'driver_name', 'driver_phone', 'address',
        ]);

        $lastTransport = $transports->first();
        if (! $lastTransport) {
            $lastTransport = OrderTracking::query()
                ->where(function ($q) {
                    $q->whereNotNull('transport_name')
                        ->orWhereNotNull('transport_contact')
                        ->orWhereNotNull('vehicle_number');
                })
                ->latest()
                ->first([
                    'transport_name', 'transport_contact', 'vehicle_number',
                    'driver_name', 'driver_phone', 'address',
                ]);
        }

        return view('admin.trackings.create', [
            'orders' => Order::latest()->take(100)->get(['id', 'order_number', 'shop_name', 'customer_name', 'user_id']),
            'shops' => User::where('role', 'customer')->where('user_type', 'shop')->orderBy('shop_name')->get(['id', 'name', 'shop_name']),
            'prefill' => [
                'order_id' => $request->get('order_id'),
                'user_id' => $request->get('user_id'),
            ],
            'transports' => $transports,
            'lastTransport' => $lastTransport,
        ]);
    }

    public function store(Request $request)
    {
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
            'save_transport' => 'nullable|boolean',
        ]);

        $order = ! empty($data['order_id']) ? Order::find($data['order_id']) : null;
        $userId = $data['user_id'] ?? $order?->user_id;

        // Status is managed on the order; mirror order status when present.
        $status = $data['status'] ?? null;
        if (! $status && $order) {
            $status = $order->status ?: 'dispatched';
        }

        if ($request->boolean('save_transport') && filled($data['transport_name'] ?? null)) {
            $name = trim((string) $data['transport_name']);
            $existing = Transport::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first();
            if (! $existing) {
                Transport::create([
                    'name' => $name,
                    'contact' => $data['transport_contact'] ?? null,
                    'vehicle_number' => $data['vehicle_number'] ?? null,
                    'driver_name' => $data['driver_name'] ?? null,
                    'driver_phone' => $data['driver_phone'] ?? null,
                    'is_active' => true,
                ]);
            }
        }

        unset($data['save_transport']);

        OrderTracking::create([
            ...$data,
            'user_id' => $userId,
            'status' => $status ?: 'dispatched',
        ]);

        if ($request->boolean('return_to_order') && $order) {
            return redirect()->route('admin.orders.show', $order)->with('success', 'Tracking details saved.');
        }

        return redirect()->route('admin.trackings.index')->with('success', 'Tracking details saved.');
    }

    public function destroy(OrderTracking $tracking)
    {
        $tracking->delete();

        return redirect()->route('admin.trackings.index')->with('success', 'Tracking deleted.');
    }
}
