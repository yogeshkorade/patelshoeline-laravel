<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
                $brandId = $filters['brand_id'];
                $brandName = Brand::where('id', $brandId)->value('name');
                $q->where(function ($w) use ($brandId, $brandName) {
                    $w->whereHas('items.product.brands', fn ($b) => $b->where('brands.id', $brandId));
                    if ($brandName) {
                        $w->orWhereHas('items.product', fn ($p) => $p->where('brand', $brandName));
                    }
                });
            })
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['payment_status'] !== '', fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when($filters['customer_type'] !== '', fn ($q) => $q->where('customer_type', $filters['customer_type']))
            ->when($filters['from'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->latest()
            ->get();

        [$products, $brands] = $this->filterOptions();
        $productId = $filters['product_id'];
        $brandId = $filters['brand_id'];
        $activeCount = collect($filters)->filter(fn ($v) => $v !== '' && $v !== 0)->count();

        return view('admin.orders.index', compact('orders', 'products', 'brands', 'filters', 'productId', 'brandId', 'activeCount'));
    }

    public function create()
    {
        return view('admin.orders.form', $this->formData(new Order));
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

        [$products, $brands] = $this->filterOptions();

        return view('admin.orders.show', compact('order', 'items', 'products', 'brands', 'productId', 'brandId'));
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
            'status' => 'required|in:pending,confirmed,shipped,delivered,cancelled',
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

    private function formData(Order $order): array
    {
        return [
            'order' => $order,
            'products' => Product::where('is_active', true)->orderBy('model_article')->orderBy('name')->get(),
            'users' => User::where('role', 'customer')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection} */
    private function filterOptions(): array
    {
        $products = Product::query()
            ->orderBy('model_article')
            ->orderBy('name')
            ->get(['id', 'model_article', 'name', 'sku']);

        // Do not filter by is_active — prod may have null/0 and empty dropdowns
        $brands = Brand::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return [$products, $brands];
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
            'status' => 'required|in:pending,confirmed,shipped,delivered,cancelled',
            'payment_status' => 'required|in:unpaid,paid,refunded',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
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
                $price = isset($item['price']) && $item['price'] !== '' ? (float) $item['price'] : (float) $product->effective_price;
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->model_article ?: $product->name,
                    'size' => $item['size'] ?? null,
                    'color' => $item['color'] ?? null,
                    'quantity' => $qty,
                    'price' => $price,
                    'total' => $lineTotal,
                ];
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
                'status' => $data['status'],
                'payment_status' => $data['payment_status'],
                'notes' => $data['notes'] ?? null,
            ];

            if (! $order->exists) {
                $payload['order_number'] = 'PSL-'.strtoupper(Str::random(8));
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
