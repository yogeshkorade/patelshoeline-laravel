<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use App\Support\OrderNumber;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->get('q', '')),
            'product_id' => (int) $request->get('product_id', 0),
            'brand_id' => (int) $request->get('brand_id', 0),
            'status' => trim((string) $request->get('status', '')),
            'payment_status' => trim((string) $request->get('payment_status', '')),
            'customer_type' => trim((string) $request->get('customer_type', '')),
            'from' => trim((string) $request->get('from', '')),
            'to' => trim((string) $request->get('to', '')),
        ];

        $orders = Order::with([
            'user',
            'placedBy',
            'items.product.brands',
        ])->withCount('items')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%'.$filters['q'].'%';
                $q->where(function ($w) use ($like) {
                    $w->where('order_number', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_phone', 'like', $like)
                        ->orWhere('customer_email', 'like', $like)
                        ->orWhere('shop_name', 'like', $like)
                        ->orWhere('city', 'like', $like);
                });
            })
            ->when($filters['product_id'] > 0, fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $filters['product_id'])))
            ->when($filters['brand_id'] > 0, function ($q) use ($filters) {
                $brand = Brand::with('children:id,parent_id')->find($filters['brand_id']);
                if (! $brand) {
                    return;
                }
                $brandIds = $brand->filterIds();
                $brandNames = Brand::whereIn('id', $brandIds)->pluck('name')->filter()->all();
                $q->where(function ($w) use ($brandIds, $brandNames) {
                    $w->whereHas('items.product.brands', fn ($b) => $b->whereIn('brands.id', $brandIds));
                    foreach ($brandNames as $brandName) {
                        $w->orWhereHas('items.product', fn ($p) => $p->where('brand', $brandName));
                    }
                });
            })
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['payment_status'] !== '', fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when($filters['customer_type'] !== '', fn ($q) => $q->where('customer_type', $filters['customer_type']))
            ->when($filters['from'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        [$products, $brands, $mainBrands] = $this->filterOptions();
        $productId = $filters['product_id'];
        $brandId = $filters['brand_id'];
        $selectedBrand = $brandId > 0 ? $brands->firstWhere('id', $brandId) : null;
        $expandedBrandId = $selectedBrand ? (int) ($selectedBrand->parent_id ?: $selectedBrand->id) : 0;
        $activeCount = collect($filters)->filter(fn ($v) => $v !== '' && $v !== 0)->count();

        return view('admin.orders.index', compact(
            'orders', 'products', 'brands', 'mainBrands', 'filters', 'productId', 'brandId', 'expandedBrandId', 'activeCount'
        ));
    }

    public function create(Request $request)
    {
        $order = new Order;
        if ($request->filled('user_id')) {
            $user = User::find((int) $request->get('user_id'));
            if ($user) {
                $order->user_id = $user->id;
                $order->customer_type = $user->user_type === 'shop' ? 'shop' : 'individual';
                $order->customer_name = $user->name;
                $order->customer_email = $user->email;
                $order->customer_phone = $user->phone;
                $order->shop_name = $user->shop_name;
                $order->gst_number = $user->gst_number;
                $order->city = $user->city;
                $order->state = $user->state;
                $order->shipping_address = $user->address;
            }
        }

        return view('admin.orders.form', $this->formData($order));
    }

    public function store(Request $request)
    {
        $order = $this->saveOrder($request, new Order);

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order created.');
    }

    public function show(Request $request, Order $order)
    {
        $order->load([
            'items.product' => fn ($q) => $q->with([
                'brands', 'categories', 'genders', 'styles', 'colorOptions', 'sizeOptions', 'otherOptions', 'images',
            ]),
            'user',
            'placedBy',
        ]);

        $productId = (int) $request->get('product_id', 0);
        $brandId = (int) $request->get('brand_id', 0);
        $brandName = $brandId > 0 ? Brand::where('id', $brandId)->value('name') : null;

        $items = $order->items->filter(function ($item) use ($productId, $brandId, $brandName) {
            if ($productId > 0 && (int) $item->product_id !== $productId) {
                return false;
            }
            if ($brandId > 0) {
                $brandIds = $item->product?->brands?->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [];
                $legacyBrand = (string) ($item->product?->brand ?? '');
                $matchedPivot = in_array($brandId, $brandIds, true);
                $matchedLegacy = $brandName && strcasecmp($legacyBrand, $brandName) === 0;
                if (! $matchedPivot && ! $matchedLegacy) {
                    return false;
                }
            }

            return true;
        })->values();

        [$products, $brands] = array_slice($this->filterOptions(), 0, 2);

        $transports = \App\Models\Transport::query()->active()->orderBy('name')->get([
            'id', 'name', 'contact', 'vehicle_number', 'driver_name', 'driver_phone', 'address',
        ]);

        $lastTransport = $transports->first();
        if (! $lastTransport) {
            $lastTransport = \App\Models\OrderTracking::query()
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

        return view('admin.orders.show', compact('order', 'items', 'products', 'brands', 'productId', 'brandId', 'lastTransport', 'transports'));
    }

    public function edit(Order $order)
    {
        $order->load('items');

        return view('admin.orders.form', $this->formData($order));
    }

    public function update(Request $request, Order $order)
    {
        $this->saveOrder($request, $order);

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order updated.');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,confirmed,shipped,dispatched,in_transit,out_for_delivery,delivered,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
        ]);
        $order->update($data);

        if ($order->user_id) {
            \App\Models\AppNotification::notifyUser(
                (int) $order->user_id,
                'Order status updated',
                'Order '.$order->order_number.' is now '.ucfirst($data['status']).'.',
                route('account.orders.show', $order),
                'order'
            );
        }

        return back()->with('success', 'Order status updated.');
    }

    public function updateItemStatus(Request $request, Order $order, OrderItem $item)
    {
        abort_unless((int) $item->order_id === (int) $order->id, 404);

        $data = $request->validate([
            'approval_status' => 'required|in:'.implode(',', OrderItem::APPROVAL_STATUSES),
        ]);

        $item->update(['approval_status' => $data['approval_status']]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'data' => $item->fresh(),
                'message' => 'Item status updated.',
            ]);
        }

        return back()->with('success', 'Item qty approval updated.');
    }

    private function formData(Order $order): array
    {
        return [
            'order' => $order,
            'products' => Product::with([
                'brands:id,name,parent_id',
                'sizeOptions:id,name',
                'colorOptions:id,name',
                'styles:id,name',
            ])->where('is_active', true)->orderBy('model_article')->orderBy('name')->get(),
            'mainBrands' => Brand::query()
                ->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')->select(['id', 'name', 'parent_id', 'sort_order'])])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id', 'sort_order']),
            'users' => User::where('role', 'customer')
                ->where('is_active', true)
                ->orderBy('shop_name')
                ->orderBy('name')
                ->get(),
        ];
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: \Illuminate\Support\Collection} */
    private function filterOptions(): array
    {
        $products = Product::query()
            ->orderBy('model_article')
            ->orderBy('name')
            ->get(['id', 'model_article', 'name', 'sku']);

        $brands = Brand::query()
            ->with('parent:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'parent_id', 'sort_order']);

        $mainBrands = Brand::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')->select(['id', 'name', 'parent_id', 'sort_order'])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id', 'sort_order']);

        return [$products, $brands, $mainBrands];
    }

    private function saveOrder(Request $request, Order $order): Order
    {
        $data = $request->validate([
            'customer_type' => 'required|in:individual,shop',
            'user_id' => 'nullable|exists:users,id',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'nullable|email|max:120',
            'customer_phone' => 'nullable|string|max:20',
            'shop_name' => 'nullable|required_if:customer_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'shipping_address' => 'required|string',
            'status' => 'nullable|in:pending,confirmed,shipped,dispatched,in_transit,out_for_delivery,delivered,cancelled',
            'payment_status' => 'nullable|in:unpaid,paid,refunded',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:6',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.color' => 'nullable|string|max:40',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);

        return DB::transaction(function () use ($data, $order) {
            $subtotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (int) $item['quantity'];
                $price = isset($item['price']) && $item['price'] !== ''
                    ? (float) $item['price']
                    : $product->priceForColor($item['color'] ?? null);
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->model_article ?: $product->name,
                    'brand_name' => \App\Models\OrderItem::brandForProduct($product),
                    'size' => $item['size'] ?? null,
                    'color' => $item['color'] ?? null,
                    'quantity' => $qty,
                    'price' => $price,
                    'total' => $lineTotal,
                ];
            }

            // When a registered user is linked, always use their stored profile details.
            if (! empty($data['user_id'])) {
                $linked = User::find($data['user_id']);
                if ($linked) {
                    $data['customer_type'] = $linked->user_type === 'shop' ? 'shop' : ($data['customer_type'] ?? 'individual');
                    $data['customer_name'] = $linked->name ?: $data['customer_name'];
                    $data['customer_email'] = $linked->email ?: ($data['customer_email'] ?? null);
                    $data['customer_phone'] = $linked->phone ?: ($data['customer_phone'] ?? null);
                    $data['shop_name'] = $linked->shop_name ?: ($data['shop_name'] ?? null);
                    $data['gst_number'] = $linked->gst_number ?: ($data['gst_number'] ?? null);
                    $data['city'] = $linked->city ?: ($data['city'] ?? null);
                    $data['state'] = $linked->state ?: ($data['state'] ?? null);
                    $data['shipping_address'] = $linked->address ?: $data['shipping_address'];
                }
            }

            $payload = [
                'user_id' => $data['user_id'] ?? null,
                'customer_type' => $data['customer_type'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'shop_name' => $data['customer_type'] === 'shop' ? ($data['shop_name'] ?? null) : null,
                'gst_number' => $data['gst_number'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'status' => $data['status'] ?? ($order->status ?: 'pending'),
                'payment_status' => $data['payment_status'] ?? ($order->payment_status ?: 'unpaid'),
                'notes' => $data['notes'] ?? null,
            ];

            if (! $order->exists) {
                $payload['order_number'] = OrderNumber::next();
                if (auth()->user()?->canPlaceOrdersForShops()) {
                    $payload['placed_by_user_id'] = auth()->id();
                }
                $order = Order::create($payload);
            } else {
                $order->update($payload);
                $order->items()->delete();
            }

            $order->items()->createMany($lines);

            return $order->fresh('items');
        });
    }
}
