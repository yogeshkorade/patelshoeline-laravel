@php
    $isBrand = ($type ?? '') === 'brands';
    $isColor = ($type ?? '') === 'colors';
    $mainBrandList = $mainBrands ?? collect();
    $selectedIds = collect($selected ?? [])->map(fn ($id) => (int) $id)->all();
    $unavailable = collect($unavailable ?? [])->map(fn ($id) => (int) $id)->all();
@endphp
<div class="{{ $wrapperClass ?? 'col-md-6' }}" data-quick-add="{{ $type }}" data-input-name="{{ $name }}" @if($isBrand) data-brand-field="1" @endif @if($isColor) data-color-availability="1" @endif>
    <div class="chip-field">
        <div class="d-flex justify-content-between align-items-center mb-1 gap-2 flex-wrap">
            <label class="form-label mb-0">{{ $title }}</label>
            <span class="chip-count small text-muted"></span>
        </div>
        @if($isColor)
            <div class="form-text mb-1">Select a color, then tap <strong>NA</strong> to mark that color not available.</div>
        @endif
        <div class="chip-search mb-1">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="form-control form-control-sm chip-search-input" placeholder="Search {{ strtolower($title) }}…" autocomplete="off">
        </div>
        <div class="chip-box">
            @foreach($items as $item)
                @php
                    $cid = 'chip_'.$name.'_'.$item->id;
                    $label = $item->name;
                    if ($isBrand && ! empty($item->parent_id) && $item->relationLoaded('parent') && $item->parent) {
                        $label = $item->parent->name.' › '.$item->name;
                    }
                    $isSelected = in_array((int) $item->id, $selectedIds, true);
                    $isUnavailable = in_array((int) $item->id, $unavailable, true);
                @endphp
                @if($isColor)
                    <div class="chip {{ $isUnavailable ? 'is-unavailable' : '' }}" data-chip-text="{{ strtolower($label) }}">
                        <label class="chip-main" for="{{ $cid }}">
                            <input type="checkbox" class="chip-select" name="{{ $name }}[]" value="{{ $item->id }}" id="{{ $cid }}" @checked($isSelected)>
                            <span>{{ $label }}</span>
                        </label>
                        <label class="chip-na" title="Mark color not available">
                            <input type="checkbox" name="unavailable_colors[]" value="{{ $item->id }}" @checked($isUnavailable)>
                            <em>NA</em>
                        </label>
                    </div>
                @else
                    <label class="chip" for="{{ $cid }}" data-chip-text="{{ strtolower($label) }}">
                        <input type="checkbox" class="chip-select" name="{{ $name }}[]" value="{{ $item->id }}" id="{{ $cid }}" @checked($isSelected)>
                        <span>{{ $label }}</span>
                    </label>
                @endif
            @endforeach
            <div class="chip-empty text-muted small w-100" hidden>No matches.</div>
        </div>
        <div class="quick-add mt-1">
            <input type="text" class="form-control form-control-sm quick-add-input" placeholder="Add new {{ strtolower($title) }} + Enter">
            <button type="button" class="btn btn-sm btn-primary quick-add-btn"><i class="fa-solid fa-plus"></i></button>
        </div>
        @if($isBrand)
            <div class="brand-quick-meta mt-2">
                <div class="d-flex flex-wrap gap-3 mb-1">
                    <label class="small mb-0">
                        <input type="radio" name="_brand_kind_{{ $name }}" class="brand-kind" value="main" checked>
                        Main brand
                    </label>
                    <label class="small mb-0">
                        <input type="radio" name="_brand_kind_{{ $name }}" class="brand-kind" value="sub">
                        Sub brand
                    </label>
                </div>
                <select class="form-select form-select-sm brand-parent-select" disabled>
                    <option value="">Select main brand…</option>
                    @foreach($mainBrandList as $main)
                        <option value="{{ $main->id }}">{{ $main->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">When adding a brand, choose Main or Sub. Sub requires a main brand.</div>
            </div>
        @endif
    </div>
</div>
