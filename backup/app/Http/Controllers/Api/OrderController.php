<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Order;
use App\Models\Product;
use App\Support\OrderList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_type' => 'nullable|in:individual,shop',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:20',
            'shop_name' => 'nullable|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'shipping_address' => 'required|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.color' => 'nullable|string|max:40',
        ]);

        $user = $request->user();
        $customerType = 'shop';
        if (empty($data['shop_name']) && empty($user?->shop_name)) {
            throw ValidationException::withMessages(['shop_name' => ['Shop name is required.']]);
        }
        foreach ($data['items'] as $index => $item) {
            if ((int) $item['quantity'] < 6) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => ['Minimum quantity is 6 pairs per product.'],
                ]);
            }
        }

        $order = DB::transaction(function () use ($data, $request, $customerType, $user) {
            $subtotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = Product::where('id', $item['product_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
                $qty = (int) $item['quantity'];
                $price = (float) $product->effective_price;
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

            $order = Order::create([
                'order_number' => 'PSL-'.strtoupper(Str::random(8)),
                'user_id' => $user?->id,
                'customer_type' => $customerType,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? $user?->email,
                'customer_phone' => $data['customer_phone'] ?? $user?->phone,
                'shop_name' => $data['shop_name'] ?? $user?->shop_name,
                'gst_number' => $data['gst_number'] ?? $user?->gst_number,
                'city' => $data['city'] ?? $user?->city,
                'state' => $data['state'] ?? $user?->state,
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
            $order->order_number.' from '.($order->shop_name ?: $order->customer_name).' · ₹'.number_format((float) $order->total, 0),
            null,
            'order'
        );

        return response()->json(['data' => $order], 201);
    }

    public function index(Request $request)
    {
        $orders = Order::query()
            ->select([
                'id', 'order_number', 'shop_name', 'customer_name', 'customer_phone',
                'customer_type', 'status', 'payment_status', 'total', 'user_id',
                'created_at', 'updated_at',
            ])
            ->with(OrderList::withItems())
            ->where('user_id', $request->user()->id)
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
        abort_unless($order->user_id === $request->user()->id, 403);
        $order->load(['items.product.brands']);

        $order->items->each(function ($item) {
            $names = $item->brandNames();
            if ($names->isNotEmpty()) {
                $item->setAttribute('brand_name', $names->implode(', '));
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
                if ((int) $item['quantity'] < 6) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => ['Minimum quantity is 6 pairs per product.'],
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
                    $price = (float) $product->effective_price;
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
        abort_unless($order->user_id === $request->user()->id, 403);
        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => ['Only pending orders can be changed.'],
            ]);
        }
    }
}
