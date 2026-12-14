<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $last7Days = collect(range(6, 0))->map(function ($daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);

            return [
                'label' => $date->format('d M'),
                'orders' => Order::whereDate('created_at', $date)->count(),
            ];
        });

        return view('admin.dashboard', [
            'totalProducts' => Product::count(),
            'activeProducts' => Product::where('is_active', true)->count(),
            'totalCategories' => Category::count(),
            'totalOrders' => Order::count(),
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'revenue' => Order::where('payment_status', 'paid')->sum('total'),
            'lowStock' => Product::where('stock', '<=', 5)->where('is_active', true)->count(),
            'recentOrders' => Order::latest()->take(8)->get(),
            'recentProducts' => Product::with('category')->latest()->take(6)->get(),
            'chartLabels' => $last7Days->pluck('label'),
            'chartOrders' => $last7Days->pluck('orders'),
        ]);
    }
}
