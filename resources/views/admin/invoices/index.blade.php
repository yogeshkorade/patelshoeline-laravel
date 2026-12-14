@extends('layouts.admin')
@section('title', 'Invoices')
@section('page_icon', 'fa-solid fa-file-invoice')
@section('page_title', 'Invoices')
@section('page_subtitle', 'Upload and manage shop invoices')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search invoice / shop">
        <button class="btn btn-sm btn-primary" type="submit">Search</button>
    </form>
    <a href="{{ route('admin.invoices.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Upload invoice</a>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Title</th>
                    <th>Shop</th>
                    <th>Order</th>
                    <th>MRP</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td><strong>{{ $invoice->invoice_number }}</strong></td>
                    <td>{{ $invoice->title ?: '—' }}</td>
                    <td>{{ $invoice->user?->shop_name ?: ($invoice->user?->name ?: '—') }}</td>
                    <td>
                        @if($invoice->order)
                            <a href="{{ route('admin.orders.show', $invoice->order) }}">{{ $invoice->order->order_number }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $invoice->amount !== null ? '₹'.number_format($invoice->amount, 0) : '—' }}</td>
                    <td>{{ optional($invoice->invoice_date)->format('d M Y') ?: $invoice->created_at?->format('d M Y') }}</td>
                    <td class="text-end text-nowrap">
                        @if($invoice->file_path)
                            <a href="{{ $invoice->file_url }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-download"></i></a>
                        @endif
                        <form action="{{ route('admin.invoices.destroy', $invoice) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this invoice?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No invoices yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2">{{ $invoices->links() }}</div>
</div>
@endsection
