<div class="doc-title-bar">
    <div class="doc-title">Stock Receipt</div>
    <span class="doc-status {{ $purchase->status === 'cancelled' ? 'cancelled' : '' }}">
        {{ $purchase->status === 'cancelled' ? 'CANCELLED' : ($purchase->postedInvoice ? 'INVOICED' : 'UNBILLED') }}
    </span>
</div>
<div class="meta-grid">
    <div class="meta-box">
        <div class="meta-box-title">Company</div>
        <div class="meta-value">{{ $purchase->company?->name }}</div>
    </div>
    <div class="meta-box">
        <div class="meta-box-title">Receipt {{ $purchase->purchase_number }}</div>
        <div class="meta-value">{{ $purchase->purchase_date->format('d M Y') }}</div>
        @if ($purchase->postedInvoice)
            <div class="meta-row">Company invoice {{ $purchase->postedInvoice->invoice_number }}</div>
        @endif
    </div>
</div>
<table class="items-table">
    <thead><tr><th>Battery Model</th><th class="text-end">Quantity Received</th><th class="text-end">Returned</th></tr></thead>
    <tbody>
        @foreach ($purchase->items as $item)
            <tr>
                <td>{{ $item->product_model_snapshot }}</td>
                <td class="text-end">{{ $item->quantity }}</td>
                <td class="text-end">{{ $item->returned_quantity }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot><tr><th>Total Units</th><th class="text-end">{{ $purchase->items->sum('quantity') }}</th><th class="text-end">{{ $purchase->items->sum('returned_quantity') }}</th></tr></tfoot>
</table>
@if ($purchase->notes)
    <div class="notes-box">{{ $purchase->notes }}</div>
@endif
