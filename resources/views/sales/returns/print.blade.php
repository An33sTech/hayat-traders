<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $saleReturn->return_number }} | Sales Return | {{ $businessSettings['business_name'] ?? 'Hayat Traders' }}</title>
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
            font-size: 11px;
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
        .btn-print { background: #0f172a; color: #fff; border: 1px solid #334155; }
        .btn-print:hover { background: #000; }
        .btn-back { background: #334155; color: #e2e8f0; }
        .btn-back:hover { background: #475569; }

        .sheet {
            width: 148mm;
            min-height: 210mm;
            margin: 0 auto 30px auto;
            padding: 6mm 8mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            border: 1px solid #cbd5e1;
            position: relative;
        }

        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 6px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 8px;
        }
        .brand-info h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: #c91c1c;
            letter-spacing: -0.02em;
            text-transform: uppercase;
        }
        .brand-info p {
            margin: 2px 0 0 0;
            font-size: 10px;
            color: #475569;
        }
        .brand-logo {
            max-width: 110px;
            max-height: 40px;
            object-fit: contain;
        }

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #dc2626;
            padding: 5px 10px;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        .doc-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .doc-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 8px;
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
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 10px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 8px;
            background: #fff;
        }
        .meta-box-title {
            font-size: 9px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
            letter-spacing: 0.03em;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 2px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-size: 10.5px;
        }
        .meta-label { color: #64748b; }
        .meta-value { font-weight: 600; color: #0f172a; text-align: right; }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 10.5px;
        }
        table.items-table th, table.items-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
        }
        table.items-table th {
            background: #f1f5f9;
            font-weight: 750;
            font-size: 9.5px;
            text-transform: uppercase;
            color: #334155;
        }

        .totals-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .totals-figure {
            font-size: 16px;
            font-weight: 800;
            color: #dc2626;
            font-variant-numeric: tabular-nums;
        }

        .notes-box {
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            padding: 6px 8px;
            font-size: 10px;
            color: #475569;
            margin-bottom: 10px;
        }

        .signatures-area {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            padding-top: 10px;
            break-inside: avoid;
        }
        .sig-block {
            width: 30%;
            max-width: 120px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px dashed #64748b;
            margin-bottom: 3px;
        }
        .sig-title {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
        }

        .doc-footer {
            margin-top: 12px;
            padding-top: 4px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            color: #94a3b8;
        }

        @page {
            size: A5 portrait;
            margin: 5mm;
        }

        @media print {
            body {
                background: #fff;
                color: #000;
                font-size: 10px;
            }
            .screen-toolbar { display: none !important; }
            .sheet {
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
    <div style="font-weight: 700; font-size: 13.5px;">
        Sales Return / Credit Note — {{ $saleReturn->return_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('sales.show', $sale) }}" class="btn-back">← Back to Invoice</a>
        <button type="button" data-csp-print class="btn-print">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Print
        </button>
    </div>
</div>

<x-print-preview width="148mm">
<div class="sheet">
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
        <div class="doc-title">Sales Return / Credit Note</div>
        <div>
            <span class="doc-badge {{ $saleReturn->status === 'posted' ? 'posted' : '' }}">
                {{ strtoupper($saleReturn->status) }}
            </span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Buyer Information</div>
            <div class="meta-row">
                <span class="meta-label">Buyer:</span>
                <span class="meta-value">{{ $saleReturn->sale->customer_display_name }}</span>
            </div>
            @if($saleReturn->customer?->mobile || ($saleReturn->sale?->supplier?->mobile ?? $saleReturn->sale?->guest_mobile))
                <div class="meta-row">
                    <span class="meta-label">Mobile:</span>
                    <span class="meta-value">{{ $saleReturn->customer?->mobile ?: ($saleReturn->sale?->supplier?->mobile ?? $saleReturn->sale?->guest_mobile) }}</span>
                </div>
            @endif
            @if($saleReturn->customer?->address)
                <div class="meta-row">
                    <span class="meta-label">Address:</span>
                    <span class="meta-value">{{ $saleReturn->customer->address }}</span>
                </div>
            @endif
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Return Details</div>
            <div class="meta-row">
                <span class="meta-label">Return Number:</span>
                <span class="meta-value">{{ $saleReturn->return_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Return Date:</span>
                <span class="meta-value">{{ $saleReturn->return_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Against Invoice:</span>
                <span class="meta-value">{{ $sale->invoice_number }} ({{ $sale->invoice_date?->format('d/m/Y') }})</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Processed By:</span>
                <span class="meta-value">{{ $saleReturn->creator?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 28px;" class="text-center">#</th>
                <th>Battery Item</th>
                <th style="width: 50px; text-align: center;">Qty</th>
                <th style="width: 75px; text-align: right;">Unit Price</th>
                <th style="width: 85px; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($saleReturn->items as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->product?->company?->name }}</strong> — {{ $item->product?->model }} ({{ $item->product?->capacity_display }})
                    </td>
                    <td style="text-align: center; font-weight: 700;">{{ $item->quantity }}</td>
                    <td style="text-align: right;">Rs. {{ number_format((float) $item->unit_price, 0) }}</td>
                    <td style="text-align: right; font-weight: 700;">Rs. {{ number_format((float) $item->line_total, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-card">
        <div>
            <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: #475569;">Total Credit Note Amount</div>
            <div style="font-size: 9.5px; color: #64748b;">{{ ($saleReturn->customer_id || $saleReturn->sale->supplier_id) ? 'Credited to buyer account' : 'Refunded to cash guest' }}</div>
        </div>
        <div class="totals-figure">
            Rs. {{ number_format((float) $saleReturn->total_amount, 0) }}
        </div>
    </div>

    @if($saleReturn->reason)
        <div class="notes-box">
            <strong>Return Reason:</strong> {{ $saleReturn->reason }}
        </div>
    @endif

    @if($saleReturn->status === 'voided')
        <div class="notes-box" style="background: #fff1f2; border-color: #fecdd3; color: #9f1239;">
            <strong>Void Reason:</strong> {{ $saleReturn->void_reason }} (Voided by {{ $saleReturn->voider?->name ?? 'System' }} on {{ $saleReturn->voided_at?->format('d M Y, h:i A') }})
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
        <div>Voucher Ref: {{ $saleReturn->return_number }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>

