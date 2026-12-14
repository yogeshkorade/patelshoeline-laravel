<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\OrderList;
use App\Support\OrderNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'shop_user_id' => 'nullable|exists:users,id',
            'customer_type' => 'nullable|in:individual,shop',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:20',
            'shop_name' => 'nullable|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'shipping_address' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.color' => 'nullable|string|max:40',
        ]);

        $user = $request->user();
        $customerType = 'shop';
        $shopOwner = null;
        $placedById = null;

        if (! empty($data['shop_user_id'])) {
            if (! $user || ! $user->canPlaceOrdersForShops()) {
                throw ValidationException::withMessages(['shop_user_id' => ['Only staff can place orders for a shop.']]);
            }
            $shopOwner = User::whereKey($data['shop_user_id'])
                ->where('role', 'customer')
                ->where('user_type', 'shop')
                ->where('is_active', true)
                ->first();
            if (! $shopOwner) {
                throw ValidationException::withMessages(['shop_user_id' => ['Select an active shop owner.']]);
            }
            $placedById = $user->id;
            $data['shop_name'] = $data['shop_name'] ?: $shopOwner->shop_name;
            $data['customer_name'] = $data['customer_name'] ?: $shopOwner->name;
            $data['customer_email'] = $data['customer_email'] ?? $shopOwner->email;
            $data['customer_phone'] = $data['customer_phone'] ?? $shopOwner->phone;
            $data['gst_number'] = $data['gst_number'] ?? $shopOwner->gst_number;
            $data['city'] = $data['city'] ?? $shopOwner->city;
            $data['state'] = $data['state'] ?? $shopOwner->state;
            if (empty($data['shipping_address'])) {
                $data['shipping_address'] = $shopOwner->address;
            }
        }

        if (empty($data['shop_name']) && empty($shopOwner?->shop_name) && empty($user?->shop_name)) {
            throw ValidationException::withMessages(['shop_name' => ['Shop name is required.']]);
        }
        if (empty($data['shipping_address'])) {
            throw ValidationException::withMessages(['shipping_address' => ['Shipping address is required.']]);
        }
        foreach ($data['items'] as $index => $item) {
            $min = \App\Support\OrderQty::minForSize($item['size'] ?? null);
            if ((int) $item['quantity'] < $min) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => [
                        $min === 1
                            ? 'Minimum quantity is 1 unit for Unit size.'
                            : 'Minimum quantity is 6 pairs per product.',
                    ],
                ]);
            }
        }

        $order = DB::transaction(function () use ($data, $customerType, $user, $shopOwner, $placedById) {
            $subtotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = Product::where('id', $item['product_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
                $qty = (int) $item['quantity'];
                $price = $product->priceForColor($item['color'] ?? null);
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

                $product->decrement('stock', min($qty, $product->stock));
            }

            $owner = $shopOwner ?: $user;

            $order = Order::create([
                'order_number' => OrderNumber::next(),
                'user_id' => $owner?->id,
                'placed_by_user_id' => $placedById,
                'customer_type' => $customerType,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? $owner?->email,
                'customer_phone' => $data['customer_phone'] ?? $owner?->phone,
                'shop_name' => $data['shop_name'] ?? $owner?->shop_name,
                'gst_number' => $data['gst_number'] ?? $owner?->gst_number,
                'city' => $data['city'] ?? $owner?->city,
                'state' => $data['state'] ?? $owner?->state,
                'shipping_address' => $data['shipping_address'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($lines);

            return $order->load(['items.product.brands']);
        });

        if ($order->user_id) {
            AppNotification::notifyUser(
                (int) $order->user_id,
                'Order placed',
                'Your order '.$order->order_number.' was submitted successfully.',
                null,
                'success'
            );
        }

        AppNotification::notifyAdmin(
            'New order received',
            $order->order_number.' from '.($order->shop_name ?: $order->customer_name),
            null,
            'order'
        );

        return response()->json([
            'message' => 'Order placed.',
            'data' => $order,
        ], 201);
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        $orders = Order::query()
            ->select([
                'id', 'order_number', 'shop_name', 'customer_name', 'customer_phone',
                'customer_type', 'status', 'payment_status', 'total', 'user_id', 'placed_by_user_id',
                'created_at', 'updated_at',
            ])
            ->with(OrderList::withItems())
            ->when(
                $actor->isSalesExecutive(),
                fn ($q) => $q->where(function ($w) use ($actor) {
                    $w->where('placed_by_user_id', $actor->id)->orWhere('user_id', $actor->id);
                }),
                fn ($q) => $q->where('user_id', $actor->id)
            )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('brand'), function ($q) use ($request) {
                $brandSlug = trim((string) $request->brand);
                $brandName = \App\Models\Brand::where('slug', $brandSlug)->value('name');
                $needle = $brandName ?: str_replace('-', ' ', $brandSlug);
                $q->where(function ($w) use ($brandSlug, $brandName, $needle) {
                    $w->whereHas('items.product.brands', function ($b) use ($brandSlug, $needle) {
                        $b->where('slug', $brandSlug)
                            ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($brandSlug)])
                            ->orWhere('name', 'like', '%'.$needle.'%');
                    })
                        ->orWhereHas('items', function ($i) use ($brandSlug, $needle) {
                            $i->where('brand_name', 'like', '%'.$needle.'%')
                                ->orWhereRaw("LOWER(REPLACE(COALESCE(brand_name, ''), ' ', '-')) LIKE ?", ['%'.strtolower($brandSlug).'%']);
                        });
                    if ($brandName) {
                        $w->orWhereHas('items.product', fn ($p) => $p->where('brand', 'like', '%'.$brandName.'%'));
                    }
                });
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('order_number', 'like', $term)
                        ->orWhere('shop_name', 'like', $term)
                        ->orWhere('customer_name', 'like', $term);
                });
            })
            ->latest()
            ->paginate(min(50, max(1, (int) $request->get('per_page', 10))));

        OrderList::slim($orders);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($this->canAccessOrder($request->user(), $order), 403);
        $order->load(['items.product.brands', 'placedBy:id,name,role,phone']);
        OrderList::slim($order);
        $order->load(['items.product.brands', 'items.product.images', 'placedBy:id,name,role,phone']);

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

    public function update(Request $request, Order $order)
    {
        $this->assertPendingOwner($request, $order);

        $data = $request->validate([
            'customer_name' => 'sometimes|required|string|max:120',
            'customer_phone' => 'nullable|string|max:20',
            'shipping_address' => 'sometimes|required|string',
            'notes' => 'nullable|string',
            'items' => 'sometimes|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.color' => 'nullable|string|max:40',
        ]);

        if ($order->customer_type === 'shop' && ! empty($data['items'])) {
            foreach ($data['items'] as $index => $item) {
                $min = \App\Support\OrderQty::minForSize($item['size'] ?? null);
                if ((int) $item['quantity'] < $min) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => [
                            $min === 1
                                ? 'Minimum quantity is 1 unit for Unit size.'
                                : 'Minimum quantity is 6 pairs per product.',
                        ],
                    ]);
                }
            }
        }

        $order = DB::transaction(function () use ($order, $data) {
            if (! empty($data['items'])) {
                $order->load('items');
                foreach ($order->items as $old) {
                    if ($old->product_id) {
                        Product::whereKey($old->product_id)->increment('stock', (int) $old->quantity);
                    }
                }
                $order->items()->delete();

                $subtotal = 0;
                $lines = [];
                foreach ($data['items'] as $item) {
                    $product = Product::where('id', $item['product_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
                    $qty = (int) $item['quantity'];
                    $price = $product->priceForColor($item['color'] ?? null);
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
                    $product->decrement('stock', min($qty, $product->stock));
                }
                $order->items()->createMany($lines);
                $order->subtotal = $subtotal;
                $order->total = $subtotal;
            }

            $order->fill(collect($data)->only(['customer_name', 'customer_phone', 'shipping_address', 'notes'])->all());
            $order->save();

            return $order->fresh(['items.product.brands']);
        });

        return response()->json(['data' => $order]);
    }

    public function destroy(Request $request, Order $order)
    {
        $this->assertPendingOwner($request, $order);

        DB::transaction(function () use ($order) {
            $order->load('items');
            foreach ($order->items as $old) {
                if ($old->product_id) {
                    Product::whereKey($old->product_id)->increment('stock', (int) $old->quantity);
                }
            }
            $order->items()->delete();
            $order->delete();
        });

        AppNotification::notifyAdmin(
            'Order cancelled',
            $order->order_number.' was removed by the shop while it was pending.',
            null,
            'order'
        );

        return response()->json(['message' => 'Order deleted.']);
    }

    private function assertPendingOwner(Request $request, Order $order): void
    {
        abort_unless($this->canAccessOrder($request->user(), $order), 403);
        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => ['Only pending orders can be changed.'],
            ]);
        }
    }

    private function canAccessOrder(User $user, Order $order): bool
    {
        if ($order->user_id === $user->id) {
            return true;
        }

        return $user->isSalesExecutive() && (int) $order->placed_by_user_id === (int) $user->id;
    }
}
