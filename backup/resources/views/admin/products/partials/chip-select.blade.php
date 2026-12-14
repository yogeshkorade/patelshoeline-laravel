<div class="col-md-6" data-quick-add="{{ $type }}" data-input-name="{{ $name }}">
    <div class="chip-field">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label mb-0">{{ $title }}</label>
        </div>
        <div class="chip-box">
            @foreach($items as $item)
                @php $cid = 'chip_'.$name.'_'.$item->id; @endphp
                <label class="chip" for="{{ $cid }}">
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $item->id }}" id="{{ $cid }}" @checked(in_array($item->id, $selected ?? []))>
                    <span>{{ $item->name }}</span>
                </label>
            @endforeach
        </div>
        <div class="quick-add mt-1">
            <input type="text" class="form-control form-control-sm quick-add-input" placeholder="Add new {{ strtolower($title) }} + Enter">
            <button type="button" class="btn btn-sm btn-primary quick-add-btn"><i class="fa-solid fa-plus"></i></button>
        </div>
    </div>
</div>
