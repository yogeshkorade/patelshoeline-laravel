@php
    $styleLine = \App\Support\PlainText::line($product->styles?->pluck('name')->filter()->join(', ') ?: ($product->style ?? ''), '');
    $sizeLine = \App\Support\PlainText::line($product->sizeOptions?->pluck('name')->filter()->take(6)->join(', ') ?: '', '');
    $bits = collect([$styleLine !== '-' ? $styleLine : null, $sizeLine !== '-' && $sizeLine !== '' ? $sizeLine : null])->filter()->implode(' | ');
@endphp
<div class="product-oneline">
    <span>{{ $bits !== '' ? $bits : 'Pair' }}</span>
    <strong>{{ \App\Support\Money::inr($product->sale_price ?: $product->price) }}/pair</strong>
</div>
