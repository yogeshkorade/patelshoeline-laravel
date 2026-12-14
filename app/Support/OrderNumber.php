<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderNumber
{
    public static function next(): string
    {
        return DB::transaction(function () {
            $max = Order::query()
                ->where('order_number', 'like', 'ODR%')
                ->selectRaw("MAX(CAST(SUBSTRING(order_number, 4) AS UNSIGNED)) as max_num")
                ->value('max_num');

            $next = ((int) $max) + 1;
            if ($next < 1) {
                $next = Order::count() + 1;
            }

            return 'ODR'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        });
    }
}
