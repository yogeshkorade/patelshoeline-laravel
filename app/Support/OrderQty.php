<?php

namespace App\Support;

class OrderQty
{
    public static function isUnitSize(?string $size): bool
    {
        $s = strtolower(trim((string) $size));

        return $s === 'unit' || $s === 'units';
    }

    public static function minForSize(?string $size): int
    {
        return self::isUnitSize($size) ? 1 : 6;
    }

    public static function clamp(int $qty, ?string $size): int
    {
        $min = self::minForSize($size);

        return max($min, $qty);
    }
}
