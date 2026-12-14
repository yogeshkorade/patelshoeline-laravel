<?php

namespace App\Support;

class Money
{
    public static function inr(mixed $amount, int $decimals = 0): string
    {
        $symbol = html_entity_decode('&#8377;', ENT_HTML5, 'UTF-8');

        return $symbol.number_format((float) $amount, $decimals);
    }
}
