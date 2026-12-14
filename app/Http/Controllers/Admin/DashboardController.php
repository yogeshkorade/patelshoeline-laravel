<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $this->resolvePeriod($request);
        [$from, $to] = [$period['from'], $period['to']];

        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $weekStart = Carbon::now()->startOfWeek();
        $monthStart = Carbon::now()->startOfMonth();
        $now = Carbon::now();

        $todayStats = $this->periodStats($todayStart, $todayEnd);
        $weekStats = $this->periodStats($weekStart, $now);
        $monthStats = $this->periodStats($monthStart, $now);
        $rangeStats = $this->periodStats($from, $to);

        $ordersInRange = Order::query()
            ->with(['items.product.brands'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get();

        $articles = $this->articleReport($ordersInRange);
        $retailers = $this->shopReport($ordersInRange);

        return view('admin.dashboard', [
            'filters' => $period,
            'todayStats' => $todayStats,
            'weekStats' => $weekStats,
            'monthStats' => $monthStats,
            'rangeStats' => $rangeStats,
            'catalog' => [
                'products' => Product::count(),
                'active_products' => Product::where('is_active', true)->count(),
                'categories' => Category::count(),
                'brands' => Brand::count(),
                'shops' => User::where('role', 'customer')->where('user_type', 'shop')->count(),
                'customers' => User::where('role', 'customer')->count(),
            ],
            'recentOrders' => $ordersInRange->take(12),
            'topArticle' => $articles->first(),
            'topRetailer' => $retailers->first(),
            'topArticles' => $articles->take(8)->values(),
            'topRetailers' => $retailers->take(8)->values(),
        ]);
    }

    public function reports(Request $request)
    {
        $data = $this->reportData($request);

        return view('admin.reports', [
            'filters' => $data['filters'],
            'rangeStats' => $data['range_stats'],
            'topArticle' => $data['top_article'] ? (object) $data['top_article'] : null,
            'topRetailer' => $data['top_retailer'] ? (object) $data['top_retailer'] : null,
            'articleReport' => collect($data['articles'])->map(fn ($row) => (object) $row),
            'shopReport' => collect($data['retailers'])->map(fn ($row) => (object) $row),
            'brandReport' => collect($data['brands'])->map(fn ($row) => (object) $row),
            'statusBreakdown' => collect($data['status_breakdown'])->map(fn ($row) => (object) $row),
            'paymentBreakdown' => collect($data['payment_breakdown'])->map(fn ($row) => (object) $row),
            'chartLabels' => $data['chart']['labels'],
            'chartOrders' => $data['chart']['orders'],
            'chartPairs' => $data['chart']['pairs'],
            'chartRevenue' => $data['chart']['revenue'],
        ]);
    }

    /** Shared report payload for web + mobile API. */
    public function reportData(Request $request): array
    {
        $period = $this->resolvePeriod($request);
        [$from, $to] = [$period['from'], $period['to']];

        $ordersInRange = Order::query()
            ->with(['items.product.brands'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get();

        $articles = $this->articleReport($ordersInRange);
        $retailers = $this->shopReport($ordersInRange);
        $brands = $this->brandReport($ordersInRange);
        $chart = $this->buildChart($from, $to);
        $statusBreakdown = $this->statusBreakdown($ordersInRange)
            ->reject(fn ($row) => in_array($row->status, ['pending'], true))
            ->values();
        $paymentBreakdown = $this->paymentBreakdown($ordersInRange)
            ->reject(fn ($row) => in_array($row->status, ['unpaid'], true))
            ->values();

        $toArray = fn ($row) => json_decode(json_encode($row), true);

        return [
            'filters' => [
                'period' => $period['period'],
                'label' => $period['label'],
                'date' => $period['date'],
                'from_date' => $period['from_date'],
                'to_date' => $period['to_date'],
            ],
            'range_stats' => $this->periodStats($from, $to),
            'top_article' => $articles->first() ? $toArray($articles->first()) : null,
            'top_retailer' => $retailers->first() ? $toArray($retailers->first()) : null,
            'articles' => $articles->map($toArray)->values()->all(),
            'retailers' => $retailers->map($toArray)->values()->all(),
            'brands' => $brands->map($toArray)->values()->all(),
            'status_breakdown' => $statusBreakdown->map($toArray)->values()->all(),
            'payment_breakdown' => $paymentBreakdown->map($toArray)->values()->all(),
            'chart' => $chart,
        ];
    }

    /**
     * @return array{period: string, from: Carbon, to: Carbon, label: string, date: string, from_date: string, to_date: string}
     */
    protected function resolvePeriod(Request $request): array
    {
        $period = strtolower(trim((string) $request->get('period', 'month')));
        if (! in_array($period, ['today', 'week', 'month', 'day', 'custom'], true)) {
            $period = 'month';
        }

        $now = Carbon::now();
        $date = trim((string) $request->get('date', ''));
        $fromDate = trim((string) $request->get('from', ''));
        $toDate = trim((string) $request->get('to', ''));

        if ($period === 'today') {
            $from = Carbon::today()->startOfDay();
            $to = Carbon::today()->endOfDay();
            $label = 'Today · '.$from->format('d M Y');
        } elseif ($period === 'week') {
            $from = Carbon::now()->startOfWeek();
            $to = $now->copy();
            $label = 'This week · '.$from->format('d M').' – '.$to->format('d M Y');
        } elseif ($period === 'day') {
            try {
                $day = $date !== '' ? Carbon::parse($date) : Carbon::today();
            } catch (\Throwable) {
                $day = Carbon::today();
            }
            $from = $day->copy()->startOfDay();
            $to = $day->copy()->endOfDay();
            $date = $day->toDateString();
            $label = 'Daily · '.$day->format('d M Y');
        } elseif ($period === 'custom') {
            try {
                $from = $fromDate !== '' ? Carbon::parse($fromDate)->startOfDay() : Carbon::now()->startOfMonth();
            } catch (\Throwable) {
                $from = Carbon::now()->startOfMonth();
            }
            try {
                $to = $toDate !== '' ? Carbon::parse($toDate)->endOfDay() : $now->copy();
            } catch (\Throwable) {
                $to = $now->copy();
            }
            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }
            $fromDate = $from->toDateString();
            $toDate = $to->toDateString();
            $label = 'Custom · '.$from->format('d M Y').' – '.$to->format('d M Y');
        } else {
            $period = 'month';
            $from = Carbon::now()->startOfMonth();
            $to = $now->copy();
            $label = 'This month · '.$from->format('M Y');
        }

        return [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'label' => $label,
            'date' => $date ?: Carbon::today()->toDateString(),
            'from_date' => $fromDate ?: $from->toDateString(),
            'to_date' => $toDate ?: $to->toDateString(),
        ];
    }

    /**
     * @return array{orders: int, pairs: int, revenue: float, pending: int, unpaid: int}
     */
    protected function periodStats(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()
            ->with('items:id,order_id,quantity')
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'total', 'status', 'payment_status']);

        return [
            'orders' => $orders->count(),
            'pairs' => (int) $orders->sum(fn ($o) => $o->items->sum('quantity')),
            'revenue' => (float) $orders->sum('total'),
            'pending' => $orders->where('status', 'pending')->count(),
            'unpaid' => $orders->where('payment_status', 'unpaid')->where('status', '!=', 'cancelled')->count(),
        ];
    }

    protected function buildChart(Carbon $from, Carbon $to): array
    {
        $days = max(1, min(31, (int) floor($from->diffInDays($to)) + 1));
        $points = $days > 14 ? 14 : $days;
        $start = $to->copy()->startOfDay()->subDays($points - 1);
        if ($start->lt($from->copy()->startOfDay())) {
            $start = $from->copy()->startOfDay();
            $points = (int) floor($start->diffInDays($to->copy()->startOfDay())) + 1;
        }

        $rows = Order::query()
            ->with('items:id,order_id,quantity')
            ->whereBetween('created_at', [$start, $to->copy()->endOfDay()])
            ->get(['id', 'total', 'created_at'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());

        $labels = [];
        $orders = [];
        $pairs = [];
        $revenue = [];

        for ($i = 0; $i < $points; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $dayOrders = $rows->get($key, collect());

            $labels[] = $day->format('d M');
            $orders[] = $dayOrders->count();
            $pairs[] = (int) $dayOrders->sum(fn ($o) => $o->items->sum('quantity'));
            $revenue[] = round((float) $dayOrders->sum('total'), 2);
        }

        return compact('labels', 'orders', 'pairs', 'revenue');
    }

    protected function statusBreakdown(Collection $orders): Collection
    {
        return $orders->groupBy('status')
            ->map(fn ($rows, $status) => (object) [
                'status' => $status ?: 'unknown',
                'count' => $rows->count(),
            ])
            ->sortByDesc('count')
            ->values();
    }

    protected function paymentBreakdown(Collection $orders): Collection
    {
        return $orders->groupBy('payment_status')
            ->map(fn ($rows, $status) => (object) [
                'status' => $status ?: 'unknown',
                'count' => $rows->count(),
                'amount' => round((float) $rows->sum('total'), 2),
            ])
            ->sortByDesc('count')
            ->values();
    }

    protected function brandReport(Collection $orders): Collection
    {
        $map = [];
        foreach ($orders as $order) {
            $seen = [];
            foreach ($order->items as $item) {
                $names = $item->brandNames();
                if ($names->isEmpty()) {
                    $names = collect(['Unbranded']);
                }
                $qty = (int) $item->quantity;
                $value = (float) ($item->total ?? 0);
                foreach ($names as $name) {
                    $label = trim((string) $name) ?: 'Unbranded';
                    $key = mb_strtolower($label);
                    if (! isset($map[$key])) {
                        $map[$key] = (object) [
                            'name' => $label,
                            'orders' => 0,
                            'pairs' => 0,
                            'value' => 0.0,
                            'shops' => [],
                        ];
                    }
                    $map[$key]->pairs += $qty;
                    $map[$key]->value += $value;
                    if (! isset($seen[$key])) {
                        $seen[$key] = true;
                        $map[$key]->orders += 1;
                        $shop = $order->shop_name ?: $order->customer_name;
                        if ($shop) {
                            $map[$key]->shops[$shop] = true;
                        }
                    }
                }
            }
        }

        return collect($map)
            ->map(function ($row) {
                $row->shops = count($row->shops);
                $row->value = round($row->value, 2);

                return $row;
            })
            ->sortByDesc('pairs')
            ->values();
    }

    protected function shopReport(Collection $orders): Collection
    {
        $map = [];
        foreach ($orders as $order) {
            $name = trim((string) ($order->shop_name ?: $order->customer_name ?: 'Unknown')) ?: 'Unknown';
            $key = mb_strtolower($name);
            if (! isset($map[$key])) {
                $map[$key] = (object) [
                    'shop_name' => $name,
                    'orders' => 0,
                    'pairs' => 0,
                    'value' => 0.0,
                    'pending' => 0,
                    'unpaid' => 0,
                ];
            }
            $map[$key]->orders += 1;
            $map[$key]->pairs += (int) $order->items->sum('quantity');
            $map[$key]->value += (float) $order->total;
            if ($order->status === 'pending') {
                $map[$key]->pending += 1;
            }
            if ($order->payment_status === 'unpaid' && $order->status !== 'cancelled') {
                $map[$key]->unpaid += 1;
            }
        }

        return collect($map)
            ->map(function ($row) {
                $row->value = round($row->value, 2);

                return $row;
            })
            ->sortByDesc('orders')
            ->values();
    }

    protected function articleReport(Collection $orders): Collection
    {
        $map = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $p = $item->product;
                $article = $p?->model_article ?: ($item->product_name ?: 'Unknown');
                $key = mb_strtolower(trim($article));
                if (! isset($map[$key])) {
                    $map[$key] = (object) [
                        'article' => $article,
                        'brand' => $item->brandNames()->first()
                            ?: ($p?->brands?->pluck('name')->first() ?: ($item->brand_name ?: '—')),
                        'orders' => 0,
                        'pairs' => 0,
                        'value' => 0.0,
                        'order_ids' => [],
                    ];
                }
                $map[$key]->pairs += (int) $item->quantity;
                $map[$key]->value += (float) ($item->total ?? 0);
                $map[$key]->order_ids[$order->id] = true;
            }
        }

        return collect($map)
            ->map(function ($row) {
                $row->orders = count($row->order_ids);
                $row->value = round($row->value, 2);
                unset($row->order_ids);

                return $row;
            })
            ->sortByDesc('pairs')
            ->values();
    }
}
