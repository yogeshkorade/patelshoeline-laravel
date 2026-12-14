@extends('layouts.admin')
@section('title', 'Ledgers')
@section('page_icon', 'fa-solid fa-book')
@section('page_title', 'Ledgers')
@section('page_subtitle', 'Upload shop or global ledgers')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search ledger / shop">
        <button class="btn btn-sm btn-primary" type="submit">Search</button>
    </form>
    <a href="{{ route('admin.ledgers.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Upload ledger</a>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Shop</th>
                    <th>Period</th>
                    <th>Uploaded</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($ledgers as $ledger)
                <tr>
                    <td><strong>{{ $ledger->title }}</strong></td>
                    <td>{{ $ledger->user_id ? ($ledger->user?->shop_name ?: $ledger->user?->name) : 'All shops' }}</td>
                    <td>{{ $ledger->period_label ?: '—' }}</td>
                    <td>{{ $ledger->created_at?->format('d M Y') }}</td>
                    <td class="text-end text-nowrap">
                        @if($ledger->file_path)
                            <a href="{{ $ledger->file_url }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-download"></i></a>
                        @endif
                        <form action="{{ route('admin.ledgers.destroy', $ledger) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this ledger?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No ledgers yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2">{{ $ledgers->links() }}</div>
</div>
@endsection
