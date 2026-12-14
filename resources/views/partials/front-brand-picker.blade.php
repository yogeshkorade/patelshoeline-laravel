@php
    $currentBrand = $filters['brand'] ?? '';
    $openParent = '';
    foreach ($mainBrands as $main) {
        if ($currentBrand === $main->slug) {
            $openParent = $main->slug;
        }
        foreach ($main->children as $child) {
            if ($currentBrand === $child->slug) {
                $openParent = $main->slug;
            }
        }
    }
    $baseQuery = request()->except(['brand', 'page']);
@endphp
<div class="brand-quick-picks" id="frontBrandPicker">
    <div class="brand-quick-head">
        <span class="brand-filter-label">Shop by brand</span>
        @if($currentBrand !== '')
            <a href="{{ route('products', $baseQuery) }}" class="brand-clear-link">Clear brand</a>
        @endif
    </div>
    <div class="brand-filter-buttons">
        <a href="{{ route('products', $baseQuery) }}" class="brand-btn {{ $currentBrand === '' ? 'is-active' : '' }}">
            <i class="fa-solid fa-border-all"></i><span>All brands</span>
        </a>
        @foreach($mainBrands as $main)
            @if($main->children->isNotEmpty())
                <button type="button"
                    class="brand-btn brand-expand {{ $openParent === $main->slug ? 'is-active is-open' : '' }}"
                    data-brand="{{ $main->slug }}"
                    aria-expanded="{{ $openParent === $main->slug ? 'true' : 'false' }}">
                    <i class="fa-solid fa-tag"></i>
                    <span>{{ $main->name }}</span>
                    <em>{{ $main->children->count() }}</em>
                    <i class="fa-solid fa-chevron-down brand-caret"></i>
                </button>
            @else
                <a href="{{ route('products', array_merge($baseQuery, ['brand' => $main->slug])) }}" class="brand-btn {{ $currentBrand === $main->slug ? 'is-active' : '' }}">
                    <i class="fa-solid fa-tag"></i><span>{{ $main->name }}</span>
                </a>
            @endif
        @endforeach
    </div>
    @foreach($mainBrands as $main)
        @continue($main->children->isEmpty())
        <div class="brand-sub-buttons {{ $openParent === $main->slug ? 'is-open' : '' }}" data-parent="{{ $main->slug }}" @if($openParent !== $main->slug) hidden @endif>
            <a href="{{ route('products', array_merge($baseQuery, ['brand' => $main->slug])) }}" class="brand-btn {{ $currentBrand === $main->slug ? 'is-active' : '' }}">All {{ $main->name }}</a>
            @foreach($main->children as $sub)
                <a href="{{ route('products', array_merge($baseQuery, ['brand' => $sub->slug])) }}" class="brand-btn {{ $currentBrand === $sub->slug ? 'is-active' : '' }}">{{ $sub->name }}</a>
            @endforeach
        </div>
    @endforeach
</div>
<script>
(() => {
  const root = document.getElementById('frontBrandPicker');
  if (!root || root.dataset.bound === '1') return;
  root.dataset.bound = '1';
  const buttons = [...root.querySelectorAll('.brand-expand')];
  const panels = [...root.querySelectorAll('.brand-sub-buttons')];
  const openPanel = (brandSlug) => {
    buttons.forEach((btn) => {
      const open = brandSlug && String(btn.dataset.brand) === String(brandSlug);
      btn.classList.toggle('is-open', open);
      btn.classList.toggle('is-active', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    panels.forEach((panel) => {
      const open = brandSlug && String(panel.dataset.parent) === String(brandSlug);
      panel.classList.toggle('is-open', open);
      panel.hidden = !open;
    });
  };
  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      openPanel(btn.classList.contains('is-open') ? null : btn.dataset.brand);
    });
  });
})();
</script>
