@extends('layouts.admin')
@section('title', $label)
@section('page_icon', 'fa-solid fa-sliders')
@section('page_title', $label)
@section('page_subtitle', $type === 'sizes' ? 'Single sizes + size groups (5-9, 9-12) · use ↑↓ for order' : ($type === 'brands' ? 'Main brands + optional sub-brands · upload logo' : 'Manage '.$label.' options · use ↑↓ or Sort number for display order'))

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        @if($type === 'sizes')
        <div class="panel mb-3">
            <div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Add size group</h2></div>
            <p class="small text-muted mb-2 px-1">Create pack ranges like <strong>5-9</strong> or <strong>9-12</strong>. These appear as size options on products.</p>
            <form method="POST" action="{{ route('admin.options.store', $type) }}">
                @csrf
                <input type="hidden" name="as_group" value="1">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">From</label>
                        <input type="text" name="from_size" class="form-control" placeholder="5" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">To</label>
                        <input type="text" name="to_size" class="form-control" placeholder="9" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Custom name <span class="text-muted">(optional)</span></label>
                    <input type="text" name="group_name" class="form-control" placeholder="Auto: 5-9">
                </div>
                <div class="mb-2">
                    <label class="form-label">Code</label>
                    <input type="text" name="code" class="form-control" placeholder="optional">
                </div>
                <div class="mb-2">
                    <label class="form-label">Sort order</label>
                    <input type="number" name="sort_order" class="form-control" value="0">
                </div>
                <div class="mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="group_is_active" checked>
                        <label class="form-check-label" for="group_is_active">Active</label>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-3" id="sizeGroupPresets">
                    @foreach(['5-9','6-10','7-11','8-12','9-12','10-13'] as $preset)
                        <button type="button" class="btn btn-sm btn-outline-secondary size-preset" data-group="{{ $preset }}">{{ $preset }}</button>
                    @endforeach
                </div>
                <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i>Save size group</button>
            </form>
        </div>
        @endif

        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-plus"></i> Add {{ $type === 'sizes' ? 'single size' : $label }}</h2></div>
            <form method="POST" action="{{ route('admin.options.store', $type) }}" @if($type === 'brands') enctype="multipart/form-data" @endif>
                @csrf
                <div class="mb-2">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="{{ $type === 'sizes' ? 'e.g. 7 or UK 8' : ($type === 'brands' ? 'e.g. Nike / Air Max' : '') }}">
                </div>
                @if($type === 'brands')
                <div class="mb-2">
                    <label class="form-label">Main brand <span class="text-muted">(optional)</span></label>
                    <select name="parent_id" class="form-select">
                        <option value="">— None (this is a main brand) —</option>
                        @foreach(($mainBrands ?? collect()) as $main)
                            <option value="{{ $main->id }}">{{ $main->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Leave empty for a main brand. Pick a main brand to create a sub-brand.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Logo <span class="text-muted">(optional)</span></label>
                    <input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>
                @endif
                @if(in_array('type', $fields))
                <div class="mb-2">
                    <label class="form-label">Type code</label>
                    <input type="text" name="type" class="form-control" placeholder="optional">
                </div>
                @endif
                @if(in_array('code', $fields))
                <div class="mb-2">
                    <label class="form-label">Code / Hex</label>
                    <input type="text" name="code" class="form-control" placeholder="optional">
                </div>
                @endif
                @if(in_array('description', $fields))
                <div class="mb-2">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>
                @endif
                <div class="mb-2">
                    <label class="form-label">Sort order</label>
                    <input type="number" name="sort_order" class="form-control" value="0">
                </div>
                <div class="mb-3">
                    <label class="form-label d-block">Status</label>
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="add_is_active" checked>
                        <label class="form-check-label" for="add_is_active">Active</label>
                    </div>
                </div>
                <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="panel">
            @foreach($items as $item)
                <form method="POST" action="{{ route('admin.options.update', [$type, $item->id]) }}" id="opt-form-{{ $item->id }}" class="d-none" @if($type === 'brands') enctype="multipart/form-data" @endif>@csrf @method('PUT')</form>
                <form method="POST" action="{{ route('admin.options.destroy', [$type, $item->id]) }}" id="opt-del-{{ $item->id }}" class="d-none">@csrf @method('DELETE')</form>
            @endforeach

            <div class="table-responsive">
                <table class="table align-middle mb-0" id="optionsTable">
                    <thead>
                        <tr>
                            @if($type === 'brands')<th style="width:70px">Logo</th>@endif
                            <th style="min-width:160px">Name</th>
                            @if($type === 'brands')<th style="min-width:150px">Main brand</th>@endif
                            @if(in_array('type', $fields))<th>Type</th>@endif
                            @if(in_array('code', $fields))<th>Code</th>@endif
                            <th style="width:90px">Sort</th>
                            <th style="width:100px">Order</th>
                            <th style="width:140px">Active / Deactive</th>
                            <th class="text-end" style="width:120px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $index => $item)
                        <tr>
                            @if($type === 'brands')
                            <td>
                                @if($item->logo_url)
                                    <img src="{{ $item->logo_url }}" alt="" style="width:42px;height:42px;object-fit:contain;border-radius:8px;background:#f3f6fb;border:1px solid #e5e7eb;">
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                                <input type="file" name="logo" form="opt-form-{{ $item->id }}" class="form-control form-control-sm mt-1" accept="image/png,image/jpeg,image/webp">
                            </td>
                            @endif
                            <td>
                                <input type="text" name="name" form="opt-form-{{ $item->id }}" class="form-control form-control-sm" value="{{ $item->name }}" required>
                                @if($type === 'brands' && $item->children && $item->children->count())
                                    <div class="small text-muted mt-1">{{ $item->children->count() }} sub-brand{{ $item->children->count() === 1 ? '' : 's' }}</div>
                                @endif
                            </td>
                            @if($type === 'brands')
                            <td>
                                <select name="parent_id" form="opt-form-{{ $item->id }}" class="form-select form-select-sm">
                                    <option value="">— Main brand —</option>
                                    @foreach(($mainBrands ?? collect()) as $main)
                                        @if((int) $main->id !== (int) $item->id)
                                            <option value="{{ $main->id }}" @selected((int) $item->parent_id === (int) $main->id)>{{ $main->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                            @endif
                            @if(in_array('type', $fields))
                            <td>
                                <input type="text" name="type" form="opt-form-{{ $item->id }}" class="form-control form-control-sm" value="{{ $item->type }}">
                            </td>
                            @endif
                            @if(in_array('code', $fields))
                            <td>
                                <input type="text" name="code" form="opt-form-{{ $item->id }}" class="form-control form-control-sm" value="{{ $item->code }}">
                            </td>
                            @endif
                            <td>
                                <input type="number" name="sort_order" form="opt-form-{{ $item->id }}" class="form-control form-control-sm" value="{{ $item->sort_order }}">
                            </td>
                            <td class="text-nowrap">
                                <form method="POST" action="{{ route('admin.options.move', [$type, $item->id, 'up']) }}" class="d-inline">@csrf @method('PUT')
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" title="Move up" @disabled($index === 0)><i class="fa-solid fa-arrow-up"></i></button>
                                </form>
                                <form method="POST" action="{{ route('admin.options.move', [$type, $item->id, 'down']) }}" class="d-inline">@csrf @method('PUT')
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" title="Move down" @disabled($index === $items->count() - 1)><i class="fa-solid fa-arrow-down"></i></button>
                                </form>
                            </td>
                            <td>
                                <input type="hidden" name="is_active" form="opt-form-{{ $item->id }}" value="0">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           name="is_active" value="1"
                                           form="opt-form-{{ $item->id }}"
                                           id="active_{{ $item->id }}"
                                           @checked($item->is_active)>
                                    <label class="form-check-label small" for="active_{{ $item->id }}">
                                        {{ $item->is_active ? 'Active' : 'Deactive' }}
                                    </label>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-primary" form="opt-form-{{ $item->id }}" title="Save"><i class="fa-solid fa-check"></i></button>
                                <button class="btn btn-sm btn-outline-danger" form="opt-del-{{ $item->id }}" title="Delete" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
initDataTable('#optionsTable', { ordering: false, columnDefs: [{ orderable: false, targets: '_all' }] });
document.querySelectorAll('#optionsTable input[type=checkbox][name=is_active]').forEach((el) => {
  el.addEventListener('change', () => {
    const label = document.querySelector(`label[for="${el.id}"]`);
    if (label) label.textContent = el.checked ? 'Active' : 'Deactive';
  });
});
document.querySelectorAll('.size-preset').forEach((btn) => {
  btn.addEventListener('click', () => {
    const [from, to] = String(btn.dataset.group || '').split('-');
    const form = btn.closest('form');
    if (!form) return;
    const fromEl = form.querySelector('[name=from_size]');
    const toEl = form.querySelector('[name=to_size]');
    const nameEl = form.querySelector('[name=group_name]');
    if (fromEl) fromEl.value = from || '';
    if (toEl) toEl.value = to || '';
    if (nameEl) nameEl.value = btn.dataset.group || '';
  });
});
</script>
@endpush
