@extends('layouts.admin')
@section('title', 'Transports')
@section('page_icon', 'fa-solid fa-bus')
@section('page_title', 'Transports')
@section('page_subtitle', 'Add · Edit · Delete reusable transport profiles')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, vehicle, driver…">
        <button class="btn btn-sm btn-primary" type="submit">Search</button>
    </form>
    <a href="{{ route('admin.transports.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add transport</a>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Vehicle</th>
                    <th>Driver</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($transports as $transport)
                <tr>
                    <td>
                        <strong>{{ $transport->name }}</strong>
                        @if($transport->notes)
                            <div class="small text-muted text-truncate" style="max-width:220px">{{ $transport->notes }}</div>
                        @endif
                    </td>
                    <td>{{ $transport->contact ?: '—' }}</td>
                    <td>{{ $transport->vehicle_number ?: '—' }}</td>
                    <td>
                        {{ $transport->driver_name ?: '—' }}
                        @if($transport->driver_phone)
                            <div class="small text-muted">{{ $transport->driver_phone }}</div>
                        @endif
                    </td>
                    <td>
                        @if($transport->is_active)
                            <span class="badge text-bg-success">Active</span>
                        @else
                            <span class="badge text-bg-secondary">Off</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.transports.edit', $transport) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                        <form action="{{ route('admin.transports.destroy', $transport) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this transport? Existing order tracking is not deleted.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No transports yet. Add one to reuse on tracking.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2">{{ $transports->links() }}</div>
</div>
@endsection
