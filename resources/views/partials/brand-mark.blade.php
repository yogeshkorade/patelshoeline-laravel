@php
    $brandName = config('brand.name', 'Patel Shoe Line');
    $brandTagline = config('brand.tagline', 'The smartest way to stock you shop');
    $brandLogo = asset(config('brand.logo', 'images/psl-badge-logo.png'));
    $showTagline = $showTagline ?? true;
    $compact = $compact ?? false;
@endphp
<div class="brand-mark {{ $compact ? 'is-compact' : '' }} {{ $class ?? '' }}">
    <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="brand-mark-logo">
    <div class="brand-mark-text">
        <strong>{{ $brandName }}</strong>
        @if($showTagline)
            <small>{{ $brandTagline }}</small>
        @endif
    </div>
</div>
