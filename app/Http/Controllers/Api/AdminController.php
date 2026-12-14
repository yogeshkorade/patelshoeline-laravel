<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\OrderList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminController extends Controller
{
    public function reports(Request $request)
    {
        abort_unless($request->user()?->canPlaceOrdersForShops(), 403);
        $data = app(AdminDashboardController::class)->reportData($request);

        return response()->json(['data' => $data]);
    }

    public function dashboard()
    {
        Cache::forget('api.admin.dashboard.stats');
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $stats = [
            'products' => Product::count(),
            'active_products' => Product::where('is_active', true)->count(),
            'categories' => Category::count(),
            'brands' => Brand::where('is_active', true)->count(),
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'unpaid_orders' => Order::where('payment_status', 'unpaid')->whereNotIn('status', ['cancelled'])->count(),
            'customers' => User::where('role', 'customer')->count(),
            'shops' => User::where('role', 'customer')->where('user_type', 'shop')->count(),
            'revenue' => (float) Order::where('payment_status', 'paid')->sum('total'),
            'today_orders' => Order::whereDate('created_at', $today)->count(),
            'month_orders' => Order::where('created_at', '>=', $monthStart)->count(),
            'today_by_retailer' => $this->ordersByRetailer($today, $today->copy()->endOfDay()),
            'month_by_retailer' => $this->ordersByRetailer($monthStart, Carbon::now()),
        ];

        // Fresh every request so new pending orders show immediately.
        Cache::forget('api.admin.dashboard.brand_stats');
        $brandStats = $this->brandPipelineStats();

        return response()->json([
            'data' => array_merge($stats, [
                'brand_stats' => $brandStats,
            ]),
        ]);
    }

    /**
     * @return array<int, array{shop_name: string, orders: int, pairs: int}>
     */
    protected function ordersByRetailer(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()
            ->with('items:id,order_id,quantity')
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'shop_name', 'customer_name']);

        $map = [];
        foreach ($orders as $order) {
            $name = trim((string) ($order->shop_name ?: $order->customer_name ?: 'Unknown')) ?: 'Unknown';
            $key = mb_strtolower($name);
            if (! isset($map[$key])) {
                $map[$key] = [
                    'shop_name' => $name,
                    'orders' => 0,
                    'pairs' => 0,
                ];
            }
            $map[$key]['orders'] += 1;
            $map[$key]['pairs'] += (int) $order->items->sum('quantity');
        }

        return collect($map)
            ->sortByDesc('orders')
            ->values()
            ->all();
    }

    /**
     * Active brand pipeline (excludes delivered + cancelled).
     */
    protected function brandPipelineStats(): array
    {
        $orders = Order::query()
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->with(['items.product.brands'])
            ->get();

        $map = [];

        foreach ($orders as $order) {
            $seenInOrder = [];
            foreach ($order->items as $item) {
                $names = $item->brandNames();
                if ($names->isEmpty()) {
                    $raw = trim((string) ($item->getAttributes()['brand_name'] ?? ''));
                    if ($raw === '' && $item->product) {
                        $raw = trim((string) (\App\Models\OrderItem::brandForProduct($item->product) ?: ''));
                    }
                    $names = $raw !== ''
                        ? collect(preg_split('/\s*,\s*/', $raw) ?: [])->map(fn ($n) => trim((string) $n))->filter()->values()
                        : collect(['Unbranded']);
                }

                $qty = (int) $item->quantity;
                $lineTotal = (float) ($item->total ?? ($item->price * $qty));
                foreach ($names as $name) {
                    $label = trim((string) $name) ?: 'Unbranded';
                    $key = mb_strtolower($label);
                    if (! isset($map[$key])) {
                        $map[$key] = [
                            'name' => $label,
                            'orders' => 0,
                            'pairs' => 0,
                            'lines' => 0,
                            'value' => 0.0,
                            'pending' => 0,
                            'confirmed' => 0,
                            'shipped' => 0,
                            'unpaid' => 0,
                            'shops' => [],
                        ];
                    }
                    $map[$key]['pairs'] += $qty;
                    $map[$key]['lines'] += 1;
                    $map[$key]['value'] += $lineTotal;
                    if (! isset($seenInOrder[$key])) {
                        $seenInOrder[$key] = true;
                        $map[$key]['orders'] += 1;
                        if ($order->status === 'pending') {
                            $map[$key]['pending'] += 1;
                        } elseif ($order->status === 'confirmed') {
                            $map[$key]['confirmed'] += 1;
                        } elseif ($order->status === 'shipped') {
                            $map[$key]['shipped'] += 1;
                        }
                        if ($order->payment_status === 'unpaid') {
                            $map[$key]['unpaid'] += 1;
                        }
                        $shop = $order->shop_name ?: $order->customer_name;
                        if ($shop) {
                            $map[$key]['shops'][$shop] = true;
                        }
                    }
                }
            }
        }

        return collect($map)
            ->map(function ($row) {
                $row['shops'] = count($row['shops']);
                $row['value'] = round($row['value'], 2);

                return $row;
            })
            ->sortByDesc('pairs')
            ->values()
            ->all();
    }

    public function orders(Request $request)
    {
        $orders = Order::query()
            ->select([
                'id', 'order_number', 'shop_name', 'customer_name', 'customer_phone',
                'customer_type', 'status', 'payment_status', 'total', 'created_at', 'updated_at',
            ])
            ->with(OrderList::withItems())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('customer_type'), fn ($q) => $q->where('customer_type', $request->customer_type))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('brand'), function ($q) use ($request) {
                $brandSlug = trim((string) $request->brand);
                $brand = Brand::where('slug', $brandSlug)->first();
                $needle = $brand?->name ?: str_replace('-', ' ', $brandSlug);
                $q->where(function ($w) use ($brandSlug, $brand, $needle) {
                    $w->whereHas('items.product.brands', function ($b) use ($brandSlug, $needle) {
                        $b->where('slug', $brandSlug)
                            ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($brandSlug)])
                            ->orWhere('name', 'like', '%'.$needle.'%');
                    })
                        ->orWhereHas('items', function ($i) use ($brandSlug, $needle) {
                            $i->where('brand_name', 'like', '%'.$needle.'%')
                                ->orWhereRaw("LOWER(REPLACE(COALESCE(brand_name, ''), ' ', '-')) LIKE ?", ['%'.strtolower($brandSlug).'%']);
                        });
                    if ($brand) {
                        $w->orWhereHas('items.product', fn ($p) => $p->where('brand', 'like', '%'.$brand->name.'%'));
                    }
                });
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('order_number', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('shop_name', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(min(50, max(1, (int) $request->get('per_page', 20))));

        OrderList::slim($orders);

        return response()->json($orders);
    }


    public function showOrder(Order $order)
    {
        $order->load(['items.product.brands', 'items.product.category', 'items.product.categories', 'user:id,name,email,phone,shop_name,user_type', 'placedBy:id,name,role,phone']);
        OrderList::slim($order);
        $order->load(['items.product.brands', 'items.product.category', 'items.product.categories', 'items.product.images', 'user:id,name,email,phone,shop_name,user_type', 'placedBy:id,name,role,phone']);

        $order->items->each(function ($item) {
            $names = $item->brandNames();
            if ($names->isEmpty() && $item->product) {
                $fallback = \App\Models\OrderItem::brandForProduct($item->product);
                if (filled($fallback)) {
                    $names = collect(preg_split('/\s*,\s*/', (string) $fallback) ?: [])
                        ->map(fn ($n) => trim((string) $n))
                        ->filter()
                        ->values();
                }
            }
            if ($names->isNotEmpty()) {
                $joined = $names->implode(', ');
                $item->setAttribute('brand_name', $joined);
                $item->offsetSet('brand', $joined);
            }
        });

        return response()->json(['data' => $order]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,confirmed,shipped,dispatched,in_transit,out_for_delivery,delivered,cancelled',
            'payment_status' => 'nullable|in:unpaid,paid,refunded',
        ]);

        $order->update([
            'status' => $data['status'],
            'payment_status' => $data['payment_status'] ?? $order->payment_status,
        ]);

        if ($order->user_id) {
            AppNotification::notifyUser(
                (int) $order->user_id,
                'Order status updated',
                'Order '.$order->order_number.' is now '.ucfirst($data['status']).'.',
                null,
                'order'
            );
        }

        return response()->json(['data' => $order->fresh('items')]);
    }

    public function updateItemStatus(Request $request, Order $order, OrderItem $item)
    {
        abort_unless((int) $item->order_id === (int) $order->id, 404);

        $data = $request->validate([
            'approval_status' => 'required|in:'.implode(',', OrderItem::APPROVAL_STATUSES),
        ]);

        $item->update(['approval_status' => $data['approval_status']]);

        return response()->json(['data' => $item->fresh(['product.brands', 'product.category', 'product.categories'])]);
    }
}
