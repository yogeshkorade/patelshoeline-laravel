<?php

namespace App\Support;

class PlainText
{
    public static function line(?string $value, string $fallback = '-'): string
    {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strtr($value, [
            'â€”' => '-',
            'â€“' => '-',
            'â€™' => "'",
            'â€˜' => "'",
            'â€œ' => '"',
            'â€' => '"',
            'Â·' => ' | ',
            'â‚¹' => html_entity_decode('&#8377;', ENT_HTML5, 'UTF-8'),
            'Â' => '',
        ]);
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $value !== '' ? $value : $fallback;
    }
}
