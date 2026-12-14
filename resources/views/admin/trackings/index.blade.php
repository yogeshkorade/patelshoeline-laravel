@extends('layouts.admin')
@section('title', 'Order Tracking')
@section('page_icon', 'fa-solid fa-truck')
@section('page_title', 'Order Tracking')
@section('page_subtitle', 'Transport / LR details for shops')

@section('content')
<div class="page-actions mb-3">
    <a href="{{ route('admin.trackings.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>Add tracking</a>
</div>
<div class="panel">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Shop</th>
                    <th>Transport</th>
                    <th>Contact</th>
                    <th>LR / PR</th>
                    <th>Order status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($trackings as $row)
                <tr>
                    <td>{{ $row->order?->order_number ?: '—' }}</td>
                    <td>{{ $row->user?->shop_name ?: $row->user?->name ?: '—' }}</td>
                    <td>{{ $row->transport_name ?: '—' }}</td>
                    <td>{{ $row->transport_contact ?: '—' }}</td>
                    <td>{{ $row->lr_number ?: '—' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $row->order?->status ?: ($row->status ?: '—'))) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.trackings.destroy', $row) }}" onsubmit="return confirm('Delete this tracking?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No tracking records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2">{{ $trackings->links() }}</div>
</div>
@endsection
