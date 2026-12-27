<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $purchaseReturn->return_number }} | Purchase Return | {{ $businessSettings['business_name'] ?? 'Hayat Traders' }}</title>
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
            line-height: 1.4;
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
        .btn-print { background: #0f172a; color: #fff; border: 1px solid #334155; }
        .btn-print:hover { background: #000; }
        .btn-back { background: #334155; color: #e2e8f0; }
        .btn-back:hover { background: #475569; }

        .print-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px auto;
            padding: 10mm 14mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            border: 1px solid #cbd5e1;
            position: relative;
        }

        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 8px;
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
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 5px solid #dc2626;
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .doc-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 12px;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .doc-badge.posted {
            background: #ecfdf5;
            color: #065f46;
            border-color: #a7f3d0;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 10px;
            background: #fff;
        }
        .meta-box-title {
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 5px;
            letter-spacing: 0.03em;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 3px;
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
            font-size: 11px;
        }
        table.items-table th, table.items-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
        }
        table.items-table th {
            background: #f1f5f9;
            font-weight: 750;
            font-size: 10px;
            text-transform: uppercase;
            color: #334155;
        }

        .totals-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .totals-figure {
            font-size: 18px;
            font-weight: 800;
            color: #dc2626;
            font-variant-numeric: tabular-nums;
        }

        .notes-box {
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            font-size: 11px;
            color: #475569;
            margin-bottom: 14px;
        }

        .signatures-area {
            display: flex;
            justify-content: space-between;
            margin-top: 35px;
            padding-top: 15px;
            break-inside: avoid;
        }
        .sig-block {
            width: 180px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px dashed #64748b;
            margin-bottom: 4px;
        }
        .sig-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
        }

        .doc-footer {
            margin-top: 20px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #94a3b8;
        }

        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        @media print {
            body {
                background: #fff;
                color: #000;
                font-size: 11px;
            }
            .screen-toolbar { display: none !important; }
            .print-sheet {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                border: none;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="screen-toolbar">
    <div style="font-weight: 700; font-size: 14px;">
        Purchase Return / Debit Note — {{ $purchaseReturn->return_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('purchases.show', $purchase) }}" class="btn-back">← Back to Purchase</a>
        <button type="button" data-csp-print class="btn-print">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Print
        </button>
    </div>
</div>

<x-print-preview width="210mm">
<div class="print-sheet">
    <div class="brand-header">
        <div class="brand-info">
            <h1>{{ $businessSettings['business_name'] ?? 'HAYAT TRADERS' }}</h1>
            <p>{{ $businessSettings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }} | Phone: {{ $businessSettings['business_phone'] ?? '—' }}</p>
        </div>
        <div>
            @if(!empty($businessSettings['logo_invoice_url']))
                <img src="{{ $businessSettings['logo_invoice_url'] }}" alt="{{ $businessSettings['business_name'] }}" class="brand-logo">
            @endif
        </div>
    </div>

    <div class="doc-title-bar">
        <div class="doc-title">Purchase Return / Debit Note</div>
        <div>
            <span class="doc-badge {{ $purchaseReturn->status === 'posted' ? 'posted' : '' }}">
                {{ strtoupper($purchaseReturn->status) }}
            </span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Company / Supplier Information</div>
            <div class="meta-row">
                <span class="meta-label">{{ $purchase->supplier_id ? 'Supplier' : 'Company' }}:</span>
                <span class="meta-value">{{ $purchase->counterparty?->name }}</span>
            </div>
            @if($purchase->counterparty?->contact_person)
                <div class="meta-row">
                    <span class="meta-label">Contact Person:</span>
                    <span class="meta-value">{{ $purchase->counterparty?->contact_person }}</span>
                </div>
            @endif
            @if(($purchase->supplier?->mobile ?? $purchase->company?->phone))
                <div class="meta-row">
                    <span class="meta-label">Phone:</span>
                    <span class="meta-value">{{ ($purchase->supplier?->mobile ?? $purchase->company?->phone) }}</span>
                </div>
            @endif
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Debit Note Information</div>
            <div class="meta-row">
                <span class="meta-label">Debit Note #:</span>
                <span class="meta-value">{{ $purchaseReturn->return_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Return Date:</span>
                <span class="meta-value">{{ $purchaseReturn->return_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Against Purchase GRN:</span>
                <span class="meta-value">{{ $purchase->purchase_number }} ({{ $purchase->purchase_date?->format('d/m/Y') }})</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Recorded By:</span>
                <span class="meta-value">{{ $purchaseReturn->creator?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">#</th>
                <th>Battery Item / Description</th>
                <th style="width: 60px; text-align: center;">Qty</th>
                @unless ($purchase->isCompanyReceipt())
                <th style="width: 100px; text-align: right;">Unit Cost</th>
                <th style="width: 110px; text-align: right;">Total Amount</th>
                @endunless
            </tr>
        </thead>
        <tbody>
            @foreach($purchaseReturn->items as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->product?->company?->name }}</strong> — {{ $item->product?->model }} ({{ $item->product?->capacity_display }})
                    </td>
                    <td style="text-align: center; font-weight: 700;">{{ $item->quantity }}</td>
                    @unless ($purchase->isCompanyReceipt())
                    <td style="text-align: right;">Rs. {{ number_format((float) $item->unit_price, 0) }}</td>
                    <td style="text-align: right; font-weight: 700;">Rs. {{ number_format((float) $item->line_total, 0) }}</td>
                    @endunless
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (!$purchase->isCompanyReceipt() || $purchaseReturn->credit_date)
    <div class="totals-card">
        <div>
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #475569;">Total Debit Note Amount</div>
            <div style="font-size: 10px; color: #64748b;">Debited to {{ $purchase->counterparty?->name }} ledger</div>
        </div>
        <div class="totals-figure">
            Rs. {{ number_format((float) $purchaseReturn->total_amount, 0) }}
        </div>
    </div>

    @endif
    @if($purchaseReturn->notes)
        <div class="notes-box">
            <strong>Return Reason / Narration:</strong> {{ $purchaseReturn->notes }}
        </div>
    @endif

    @if($purchaseReturn->status === 'voided')
        <div class="notes-box" style="background: #fff1f2; border-color: #fecdd3; color: #9f1239;">
            <strong>Void Reason:</strong> {{ $purchaseReturn->void_reason }} (Voided by {{ $purchaseReturn->voider?->name ?? 'System' }} on {{ $purchaseReturn->voided_at?->format('d M Y, h:i A') }})
        </div>
    @endif

    <div class="signatures-area" style="justify-content: flex-end;">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Signature</div>
        </div>
    </div>

    <div class="doc-footer">
        <div>Generated on {{ now()->format('d M Y, h:i A') }}</div>
        <div>Voucher Ref: {{ $purchaseReturn->return_number }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>

