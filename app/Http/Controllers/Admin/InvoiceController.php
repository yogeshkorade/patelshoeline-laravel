<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::with(['user:id,name,shop_name', 'order:id,order_number'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('invoice_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('shop_name', 'like', $term)->orWhere('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.invoices.index', compact('invoices'));
    }

    public function create(Request $request)
    {
        $orders = Order::latest()->take(100)->get(['id', 'order_number', 'shop_name', 'customer_name', 'user_id', 'total', 'shipping_address']);
        $shops = User::where('role', 'customer')->where('user_type', 'shop')->orderBy('shop_name')->get(['id', 'name', 'shop_name']);
        $prefill = [
            'order_id' => $request->get('order_id'),
            'user_id' => $request->get('user_id'),
            'customer_name' => '',
            'shop_name' => '',
            'owner_name' => '',
            'address' => '',
        ];

        if ($prefill['order_id']) {
            $order = Order::with('user:id,name,shop_name')->find((int) $prefill['order_id']);
            if ($order) {
                $prefill['customer_name'] = $order->customer_name ?: '';
                $prefill['shop_name'] = $order->shop_name ?: ($order->user?->shop_name ?: '');
                $prefill['owner_name'] = $order->customer_name ?: ($order->user?->name ?: '');
                $prefill['address'] = $order->shipping_address ?: '';
            }
        }

        return view('admin.invoices.create', compact('orders', 'shops', 'prefill'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'user_id' => 'nullable|exists:users,id',
            'invoice_number' => 'nullable|string|max:80|unique:invoices,invoice_number',
            'title' => 'nullable|string|max:180',
            'customer_name' => 'nullable|string|max:160',
            'shop_name' => 'nullable|string|max:160',
            'owner_name' => 'nullable|string|max:160',
            'address' => 'nullable|string|max:1000',
            'amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'invoice_date' => 'nullable|date',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $order = ! empty($data['order_id']) ? Order::find($data['order_id']) : null;
        $userId = $data['user_id'] ?? $order?->user_id;

        $path = $request->file('file')->store('invoices', 'public');

        Invoice::create([
            'user_id' => $userId,
            'order_id' => $data['order_id'] ?? null,
            'invoice_number' => $data['invoice_number'] ?? ('INV-'.strtoupper(Str::random(8))),
            'title' => $data['title'] ?? null,
            'customer_name' => $data['customer_name'] ?? ($data['owner_name'] ?? null),
            'shop_name' => $data['shop_name'] ?? null,
            'owner_name' => $data['owner_name'] ?? null,
            'address' => $data['address'] ?? null,
            'amount' => $data['amount'] ?? null,
            'file_path' => $path,
            'notes' => $data['notes'] ?? null,
            'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
        ]);

        if ($request->boolean('return_to_order') && $order) {
            return redirect()->route('admin.orders.show', $order)->with('success', 'Invoice uploaded.');
        }

        return redirect()->route('admin.invoices.index')->with('success', 'Invoice uploaded.');
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->file_path) {
            Storage::disk('public')->delete($invoice->file_path);
        }
        $invoice->delete();

        return redirect()->route('admin.invoices.index')->with('success', 'Invoice deleted.');
    }
}
