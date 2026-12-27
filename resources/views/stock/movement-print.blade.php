<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Movement #{{ $movement->id }} | Stock Voucher | {{ $businessSettings['business_name'] ?? 'Hayat Traders' }}</title>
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

        @php
            $isIncrease = ($movement->quantity_in > 0);
            $voucherTitle = match($movement->movement_type) {
                'adjustment' => 'Stock Adjustment Voucher',
                'opening' => 'Stock Opening Balance Voucher',
                'purchase' => 'Stock Intake Voucher (Purchase)',
                'sale' => 'Stock Outflow Voucher (Sale)',
                'sale_return' => 'Stock Return Intake Voucher',
                'purchase_return' => 'Stock Return Dispatch Voucher',
                'claim_settlement' => 'Stock Claim Settlement Voucher',
                default => 'Stock Movement Voucher',
            };
        @endphp

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid {{ $isIncrease ? '#16a34a' : '#ea580c' }};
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
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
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

        .stat-banner {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 10px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            text-align: center;
        }
        .stat-item:first-child {
            border-right: 1px solid #e2e8f0;
        }
        .stat-title {
            font-size: 9.5px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .stat-val {
            font-size: 18px;
            font-weight: 800;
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
        {{ $voucherTitle }} — Ref #{{ $movement->id }}
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('stock.ledger') }}" class="btn-back">← Back to Ledger</a>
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
        <div class="doc-title">{{ $voucherTitle }}</div>
        <div>
            <span class="doc-badge">
                {{ strtoupper(str_replace('_', ' ', $movement->movement_type)) }}
            </span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Battery Product</div>
            <div class="meta-row">
                <span class="meta-label">Company:</span>
                <span class="meta-value">{{ $movement->product->company->name }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Model:</span>
                <span class="meta-value">{{ $movement->product->model }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Ampere:</span>
                <span class="meta-value">{{ $movement->product->capacity_display }}</span>
            </div>
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Transaction Info</div>
            <div class="meta-row">
                <span class="meta-label">Voucher Ref:</span>
                <span class="meta-value">#{{ $movement->id }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date:</span>
                <span class="meta-value">{{ $movement->movement_date?->format('d M Y, h:i A') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Operator:</span>
                <span class="meta-value">{{ $movement->user?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    <div class="stat-banner">
        <div class="stat-item">
            <div class="stat-title">{{ $isIncrease ? 'Stock In (Addition)' : 'Stock Out (Deduction)' }}</div>
            <div class="stat-val" style="color: {{ $isIncrease ? '#16a34a' : '#dc2626' }};">
                {{ $isIncrease ? '+' . number_format($movement->quantity_in) : '-' . number_format($movement->quantity_out) }} Units
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-title">Resulting Stock Balance</div>
            <div class="stat-val" style="color: #0f172a;">
                {{ number_format($movement->balance_after) }} Units
            </div>
        </div>
    </div>

    <div class="meta-box" style="margin-bottom: 10px;">
        <div class="meta-row">
            <span class="meta-label">Reason / Narration:</span>
            <span class="meta-value" style="text-align: right; max-width: 65%;">{{ $movement->note ?: 'No additional notes specified.' }}</span>
        </div>
    </div>

    <div class="signatures-area" style="justify-content: flex-end;">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Signature</div>
        </div>
    </div>

    <div class="doc-footer">
        <div>Generated on {{ now()->format('d M Y, h:i A') }}</div>
        <div>Voucher Ref: #{{ $movement->id }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>

