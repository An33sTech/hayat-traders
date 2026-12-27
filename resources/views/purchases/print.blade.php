<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $purchase->isCompanyReceipt() ? 'Stock Receipt' : 'Purchase' }} {{ $purchase->purchase_number }} | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

    @include('layouts.print-document-styles')
</head>
<body>

<div class="screen-toolbar">
    <div style="font-weight: 700; font-size: 14px;">
        {{ $purchase->isCompanyReceipt() ? 'Stock Receipt' : 'Purchase Receiving Note & Bill' }} — {{ $purchase->purchase_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" data-csp-print class="btn-print">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="margin-right:4px;"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Print
        </button>
        <a href="{{ route('purchases.show', $purchase) }}" class="btn-back">&larr; Back to Purchase</a>
    </div>
</div>

<x-print-preview width="210mm">
<div class="print-sheet">
    {{-- Header --}}
    @include('layouts.print-document-brand')

    @if ($purchase->isCompanyReceipt())
        @include('purchases._receipt-print')
    @else
    {{-- Document Title Bar --}}
    <div class="doc-title-bar">
        <div class="doc-title">Goods Receiving Note & Purchase Bill</div>
        <div>
            <span class="doc-status {{ $purchase->status === 'cancelled' ? 'cancelled' : '' }}">
                {{ $purchase->status === 'cancelled' ? 'CANCELLED' : strtoupper($purchase->payment_status) }}
            </span>
        </div>
    </div>

    {{-- Meta Grid --}}
    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Company / Principal Details</div>
            <div class="meta-row">
                <span class="meta-label">{{ $purchase->supplier_id ? 'Supplier' : 'Company' }}:</span>
                <span class="meta-value">{{ $purchase->counterparty?->name }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Contact Person:</span>
                <span class="meta-value">{{ $purchase->counterparty?->contact_person ?: '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Phone:</span>
                <span class="meta-value">{{ ($purchase->supplier?->mobile ?? $purchase->company?->phone) ?: '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Address:</span>
                <span class="meta-value">{{ $purchase->counterparty?->address ?: '—' }}</span>
            </div>
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Purchase Reference Details</div>
            <div class="meta-row">
                <span class="meta-label">GRN / Purchase #:</span>
                <span class="meta-value">{{ $purchase->purchase_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Purchase Date:</span>
                <span class="meta-value">{{ $purchase->purchase_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Supplier Inv #:</span>
                <span class="meta-value">{{ $purchase->supplier_invoice_number ?: '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Payment Mode:</span>
                <span class="meta-value">{{ ucfirst($purchase->initial_payment_method) }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Recorded By:</span>
                <span class="meta-value">{{ $purchase->creator?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    {{-- Itemized Products Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">#</th>
                <th>Battery Brand & Model</th>
                <th style="width: 70px;" class="text-center">Ampere</th>
                <th style="width: 60px;" class="text-end">Qty</th>
                <th style="width: 60px;" class="text-end">Ret.</th>
                <th style="width: 95px;" class="text-end">Unit Price</th>
                <th style="width: 110px;" class="text-end">Total Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchase->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->company_name_snapshot }}</strong> — {{ $item->product_model_snapshot }}
                    </td>
                    <td class="text-center">{{ $item->product?->capacity_display ?: '—' }}</td>
                    <td class="text-end font-mono"><strong>{{ number_format($item->quantity) }}</strong></td>
                    <td class="text-end font-mono">{{ $item->returned_quantity ? number_format($item->returned_quantity) : '—' }}</td>
                    <td class="text-end font-mono">Rs. {{ number_format((float)$item->unit_price, 0) }}</td>
                    <td class="text-end font-mono"><strong>Rs. {{ number_format((float)$item->line_total, 0) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: 750; background: #f8fafc;">
                <td colspan="3" class="text-end">Total Received Quantity:</td>
                <td class="text-end font-mono">{{ number_format($purchase->items->sum('quantity')) }}</td>
                <td class="text-end font-mono">{{ number_format($purchase->items->sum('returned_quantity')) }}</td>
                <td class="text-end">Subtotal:</td>
                <td class="text-end font-mono">Rs. {{ number_format((float)$purchase->total_amount, 0) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Summary & Notes --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 20px;">
        <div style="flex: 1;">
            @if($purchase->notes)
                <div class="meta-box" style="margin-bottom: 10px;">
                    <div class="meta-box-title">Notes / Remarks</div>
                    <div style="font-size: 11px; color: #475569;">{{ $purchase->notes }}</div>
                </div>
            @endif

            @if($purchase->allReturns->isNotEmpty())
                <div class="meta-box">
                    <div class="meta-box-title">Linked Purchase Returns</div>
                    @foreach($purchase->allReturns as $return)
                        <div class="meta-row">
                            <span class="meta-label">{{ $return->return_number }} ({{ $return->return_date?->format('d/m/Y') }}):</span>
                            <span class="meta-value text-danger">- Rs. {{ number_format((float)$return->total_amount, 0) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="summary-box">
            <div class="summary-row">
                <span class="meta-label">Gross Purchase Amount:</span>
                <span class="meta-value font-mono">Rs. {{ number_format((float)$purchase->total_amount, 0) }}</span>
            </div>
            @if((float)$purchase->returned_amount > 0)
                <div class="summary-row" style="color: #dc2626;">
                    <span>Purchase Returns Debit:</span>
                    <span class="font-mono">- Rs. {{ number_format((float)$purchase->returned_amount, 0) }}</span>
                </div>
            @endif
            <div class="summary-row">
                <span class="meta-label">Net Payable:</span>
                <span class="meta-value font-mono" style="font-weight: 750;">Rs. {{ number_format((float)$purchase->net_amount, 0) }}</span>
            </div>
            <div class="summary-row">
                <span class="meta-label">Amount Paid:</span>
                <span class="meta-value font-mono" style="color: #059669;">Rs. {{ number_format((float)$purchase->paid_amount, 0) }}</span>
            </div>
            <div class="summary-row total-row">
                <span>Balance Due:</span>
                <span class="font-mono">Rs. {{ number_format((float)$purchase->balance_due, 0) }}</span>
            </div>
        </div>
    </div>

    {{-- Signatures --}}
    <div class="signatures-area">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Signature</div>
        </div>
    </div>
    @endif
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>
