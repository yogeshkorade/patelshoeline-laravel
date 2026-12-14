<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class OrderList
{
    /**
     * Eager-load what list cards need (item brands).
     */
    public static function withItems()
    {
        return [
            'items.product.brands',
            'placedBy:id,name,role,phone',
        ];
    }

    public static function slim(Order|Collection|LengthAwarePaginator|iterable $orders)
    {
        $list = $orders instanceof LengthAwarePaginator
            ? $orders->getCollection()
            : collect($orders instanceof Order ? [$orders] : $orders);

        // Batch-load any products still missing brands (deleted/missing relation, etc.).
        $missingIds = $list->flatMap(function (Order $order) {
            if (! $order->relationLoaded('items')) {
                return [];
            }

            return $order->items->filter(function ($item) {
                if (! $item->product_id) {
                    return false;
                }
                if (! $item->relationLoaded('product') || ! $item->product) {
                    return true;
                }

                return $item->brandNames()->isEmpty();
            })->pluck('product_id');
        })->unique()->filter()->values();

        $productMap = $missingIds->isEmpty()
            ? collect()
            : Product::with('brands')->whereIn('id', $missingIds)->get()->keyBy('id');

        $list->each(function (Order $order) use ($productMap) {
            if (! $order->relationLoaded('items')) {
                $order->offsetSet('brands', []);
                $order->offsetSet('brand_labels', '');

                return;
            }

            $orderBrandMap = [];

            $order->items->each(function ($item) use (&$orderBrandMap, $productMap) {
                $names = $item->brandNames();

                if ($names->isEmpty()) {
                    $product = $item->relationLoaded('product') && $item->product
                        ? $item->product
                        : $productMap->get($item->product_id);
                    if ($product) {
                        $fallback = OrderItem::brandForProduct($product);
                        if (filled($fallback)) {
                            $names = collect(preg_split('/\s*,\s*/', (string) $fallback) ?: [])
                                ->map(fn ($n) => trim((string) $n))
                                ->filter()
                                ->values();
                        }
                    }
                }

                if ($names->isNotEmpty()) {
                    $joined = $names->implode(', ');
                    $item->setAttribute('brand_name', $joined);
                    foreach ($names as $name) {
                        $key = mb_strtolower(trim((string) $name));
                        if ($key !== '' && ! isset($orderBrandMap[$key])) {
                            $orderBrandMap[$key] = trim((string) $name);
                        }
                    }
                }

                $item->unsetRelation('product');
                $item->makeHidden(['product']);
            });

            $labels = array_values($orderBrandMap);
            $order->offsetSet('brands', $labels);
            $order->offsetSet('brand_labels', implode(', ', $labels));
            $order->makeVisible(['brands', 'brand_labels']);
        });

        return $orders;
    }
}
