<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function orders(Request $request)
    {
        $orders = Order::with('items')
            ->where('user_id', Auth::id())
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('order_number', 'like', $term)
                        ->orWhere('shop_name', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->where('customer_type', $request->type))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Order::where('user_id', Auth::id())->count(),
            'pending' => Order::where('user_id', Auth::id())->where('status', 'pending')->count(),
            'confirmed' => Order::where('user_id', Auth::id())->whereIn('status', ['confirmed', 'shipped', 'delivered'])->count(),
        ];

        return view('frontend.account.orders', compact('orders', 'stats'));
    }

    public function orderShow(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);
        $order->load('items.product');

        return view('frontend.account.order-show', compact('order'));
    }

    public function createOrder(Request $request)
    {
        $user = Auth::user();
        $products = Product::with(['sizeOptions', 'colorOptions'])
            ->where('is_active', true)
            ->orderBy('model_article')
            ->get();

        $productOptions = $products->map(function (Product $p) {
            return [
                'id' => $p->id,
                'label' => ($p->model_article ?: $p->name).' — ₹'.number_format($p->effective_price, 0),
                'sizes' => $p->sizeOptions->pluck('name')->values(),
                'colors' => $p->colorOptions->pluck('name')->values(),
            ];
        })->values();

        $selectedProductId = (int) $request->query('product', 0);

        return view('frontend.account.order-create', compact('user', 'products', 'productOptions', 'selectedProductId'));
    }

    public function scanner()
    {
        $user = Auth::user();

        return view('frontend.account.scanner', compact('user'));
    }

    public function lookupProduct(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['message' => 'Scan code is required.'], 422);
        }

        // Support QR URLs like /products/slug or ?sku=
        if (filter_var($code, FILTER_VALIDATE_URL)) {
            $parts = parse_url($code);
            $query = [];
            parse_str($parts['query'] ?? '', $query);
            if (! empty($query['sku'])) {
                $code = (string) $query['sku'];
            } elseif (! empty($parts['path']) && preg_match('#/products/([^/]+)#', $parts['path'], $m)) {
                $code = urldecode($m[1]);
            }
        }

        $product = Product::with(['sizeOptions', 'colorOptions', 'brands', 'categories', 'images'])
            ->where('is_active', true)
            ->where(function ($q) use ($code) {
                $q->where('sku', $code)
                    ->orWhere('slug', $code)
                    ->orWhere('model_article', $code)
                    ->orWhere('name', $code);
                if (ctype_digit($code)) {
                    $q->orWhere('id', (int) $code);
                }
            })
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found for this code.'], 404);
        }

        return response()->json([
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->model_article ?: $product->name,
            'description' => $product->description,
            'price' => (float) $product->effective_price,
            'image' => $product->primary_image_url,
            'brand' => $product->brands->pluck('name')->join(', ') ?: ($product->brand ?: 'Patel Shoe Line'),
            'categories' => $product->categories->pluck('name')->values(),
            'sizes' => $product->sizeOptions->pluck('name')->values(),
            'colors' => $product->colorOptions->pluck('name')->values(),
            'min_qty' => 6,
        ]);
    }

    public function storeOrder(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'customer_type' => 'required|in:individual,shop',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:20',
            'shop_name' => 'nullable|required_if:customer_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'shipping_address' => 'required|string|min:5',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:6',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.color' => 'nullable|string|max:40',
        ], [
            'items.*.quantity.min' => 'Minimum quantity is 6 pairs per product.',
        ]);

        $order = DB::transaction(function () use ($data, $user) {
            $subtotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (int) $item['quantity'];
                $price = (float) $product->effective_price;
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

            $order = Order::create([
                'order_number' => 'PSL-'.strtoupper(Str::random(8)),
                'user_id' => $user->id,
                'customer_type' => $data['customer_type'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? $user->email,
                'customer_phone' => $data['customer_phone'] ?? $user->phone,
                'shop_name' => $data['customer_type'] === 'shop' ? ($data['shop_name'] ?? null) : null,
                'gst_number' => $data['gst_number'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($lines);

            return $order;
        });

        AppNotification::notifyUser(
            $user->id,
            'Order placed',
            'Your order '.$order->order_number.' was submitted successfully.',
            route('account.orders.show', $order),
            'success'
        );

        AppNotification::notifyAdmin(
            'New order received',
            $order->order_number.' from '.($order->shop_name ?: $order->customer_name).' · ₹'.number_format((float) $order->total, 0),
            route('admin.orders.show', $order),
            'order'
        );

        return redirect()->route('account.orders.show', $order)->with('success', 'Order placed successfully.');
    }
}
