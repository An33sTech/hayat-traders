<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Purchase Documents Print | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #eef2f6;
            font-size: 11.5px;
            line-height: 1.35;
        }

        .screen-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #1e293b;
            color: #fff;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }
        .screen-toolbar a, .screen-toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-print {
            background: #0f172a;
            color: #fff;
            border: 1px solid #334155;
        }
        .btn-print:hover {
            background: #000;
        }
        .btn-back {
            background: #334155;
            color: #e2e8f0;
        }
        .btn-back:hover {
            background: #475569;
        }

        .print-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px auto;
            padding: 10mm 12mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            border: 1px solid #cbd5e1;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 12px;
        }

        .brand-info h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #c91c1c;
            letter-spacing: -0.02em;
            text-transform: uppercase;
        }
        .brand-info p {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #475569;
        }

        .brand-logo {
            max-width: 140px;
            max-height: 50px;
            object-fit: contain;
        }

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1.5px solid #0f172a;
            padding: 4px 0 8px 0;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .doc-status {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 3px;
            background: #f8fafc;
            color: #065f46;
            border: 1px solid #065f46;
        }
        .doc-status.cancelled {
            background: #fff1f2;
            color: #9f1239;
            border-color: #9f1239;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 10px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            background: #ffffff;
        }
        .meta-box-title {
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 6px;
            letter-spacing: 0.04em;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 4px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .meta-label { color: #64748b; }
        .meta-value { font-weight: 600; color: #0f172a; text-align: right; }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.items-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.items-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            font-size: 11px;
        }
        table.items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-mono { font-variant-numeric: tabular-nums; }

        .summary-box {
            width: 300px;
            border: 1px solid #cbd5e1;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }
        .summary-row:last-child {
            border-bottom: none;
        }
        .summary-row.total-row {
            background: #f8fafc;
            color: #0f172a;
            border-top: 1.5px solid #0f172a;
            font-size: 12px;
            font-weight: 800;
        }

        .signatures-area {
            display: flex;
            justify-content: flex-end;
            margin-top: auto;
            padding-top: 20px;
            break-inside: avoid;
        }
        .sig-block {
            width: 190px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #334155;
            margin-bottom: 5px;
        }
        .sig-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
        }
        .sig-sub {
            font-size: 9px;
            color: #64748b;
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 10mm;
            }
            body {
                background: #fff;
                color: #000;
                font-size: 11px;
            }
            .screen-toolbar { display: none !important; }
            .print-sheet {
                width: 100%;
                min-height: 281mm;
                margin: 0;
                padding: 0;
                border: none;
                box-shadow: none;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .page-break {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>
</head>
<body>

<div class="screen-toolbar">
    <div style="font-weight: 700; font-size: 14px;">
        Bulk Purchase Documents Print ({{ $purchases->count() }} {{ $purchases->count() === 1 ? 'Purchase' : 'Purchases' }})
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('purchases.index') }}" class="btn-back">&larr; Back to Purchases</a>
        <button type="button" data-csp-print class="btn-print">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="margin-right:4px;"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Print All
        </button>
    </div>
</div>

<x-print-preview width="210mm">
@forelse($purchases as $purchase)
    <div class="print-sheet">
        {{-- Header --}}
        <div class="brand-header">
            <div class="brand-info">
                <h1>{{ $businessSettings['business_name'] }}</h1>
                <p>{{ $businessSettings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }}</p>
                <p>Phone: {{ $businessSettings['business_phone'] ?? '—' }} | Email: {{ $businessSettings['business_email'] ?? '—' }}</p>
            </div>
            <div>
                @if(!empty($businessSettings['logo_main_url']))
                    <img src="{{ $businessSettings['logo_main_url'] }}" alt="{{ $businessSettings['business_name'] }}" class="brand-logo">
                @endif
            </div>
        </div>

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
                @foreach($purchase->items as $itemIndex => $item)
                    <tr>
                        <td class="text-center">{{ $itemIndex + 1 }}</td>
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

    @if(!$loop->last)
        <div class="page-break"></div>
    @endif
@empty
    <div class="print-sheet" style="min-height: auto; text-align: center; padding: 30mm 15mm;">
        <h2 style="margin: 0 0 8px 0;">No Purchase Bills Found</h2>
        <p style="margin: 0; color: #64748b;">Select one or more purchases or adjust your filters before printing.</p>
    </div>
@endforelse

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>
