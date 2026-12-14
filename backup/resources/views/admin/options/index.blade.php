@extends('layouts.admin')
@section('title', $label)
@section('page_icon', 'fa-solid fa-sliders')
@section('page_title', $label)
@section('page_subtitle', 'Manage '.$label.' options · use ↑↓ or Sort number for display order')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head"><h2><i class="fa-solid fa-plus"></i> Add {{ $label }}</h2></div>
            <form method="POST" action="{{ route('admin.options.store', $type) }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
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
                <form method="POST" action="{{ route('admin.options.update', [$type, $item->id]) }}" id="opt-form-{{ $item->id }}" class="d-none">@csrf @method('PUT')</form>
                <form method="POST" action="{{ route('admin.options.destroy', [$type, $item->id]) }}" id="opt-del-{{ $item->id }}" class="d-none">@csrf @method('DELETE')</form>
            @endforeach

            <div class="table-responsive">
                <table class="table align-middle mb-0" id="optionsTable">
                    <thead>
                        <tr>
                            <th style="min-width:160px">Name</th>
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
                            <td>
                                <input type="text" name="name" form="opt-form-{{ $item->id }}" class="form-control form-control-sm" value="{{ $item->name }}" required>
                            </td>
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
</script>
@endpush
