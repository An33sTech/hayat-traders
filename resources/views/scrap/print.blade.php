<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $scrapTransaction->transaction_number }} | Scrap Voucher | {{ $businessSettings['business_name'] ?? 'Hayat Traders' }}</title>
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
            $isPurchase = in_array($scrapTransaction->transaction_type, ['purchase', 'adjustment_in', 'exchange_in']);
            $title = match($scrapTransaction->transaction_type) {
                'purchase' => 'Scrap Purchase / Intake Voucher',
                'sale' => 'Scrap Sale / Disposal Voucher',
                'exchange_in' => 'Scrap Exchange Intake Voucher',
                'adjustment_in' => 'Scrap Stock Adjustment (In)',
                'adjustment_out' => 'Scrap Stock Adjustment (Out)',
                default => 'Scrap Transaction Voucher',
            };
            $party = $scrapTransaction->customer ?? $scrapTransaction->supplier ?? $scrapTransaction->scrapper;
        @endphp

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid {{ $isPurchase ? '#059669' : '#0284c7' }};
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
            background: {{ $scrapTransaction->status === 'posted' ? '#ecfdf5' : '#fee2e2' }};
            color: {{ $scrapTransaction->status === 'posted' ? '#065f46' : '#991b1b' }};
            border: 1px solid {{ $scrapTransaction->status === 'posted' ? '#a7f3d0' : '#fecaca' }};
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
            padding: 8px 12px;
            margin-bottom: 10px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            text-align: center;
        }
        .stat-item {
            border-right: 1px solid #e2e8f0;
        }
        .stat-item:last-child {
            border-right: none;
        }
        .stat-title {
            font-size: 9px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .stat-val {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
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
        {{ $title }} — {{ $scrapTransaction->transaction_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('scrap.index') }}" class="btn-back">← Back to Scrap</a>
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
        <div class="doc-title">{{ $title }}</div>
        <div>
            <span class="doc-badge">
                {{ strtoupper($scrapTransaction->status) }}
            </span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Party / Counterpart</div>
            <div class="meta-row">
                <span class="meta-label">Party Name:</span>
                <span class="meta-value">{{ $party ? ($party->business_name ? $party->business_name . ' (' . $party->name . ')' : $party->name) : ($scrapTransaction->sale ? 'Invoice ' . $scrapTransaction->sale->invoice_number : 'Internal Stock') }}</span>
            </div>
            @if($party?->mobile)
                <div class="meta-row">
                    <span class="meta-label">Mobile:</span>
                    <span class="meta-value">{{ $party->mobile }}</span>
                </div>
            @endif
            @if($party?->address)
                <div class="meta-row">
                    <span class="meta-label">Address:</span>
                    <span class="meta-value">{{ $party->address }}</span>
                </div>
            @endif
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Transaction Info</div>
            <div class="meta-row">
                <span class="meta-label">Voucher #:</span>
                <span class="meta-value">{{ $scrapTransaction->transaction_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date:</span>
                <span class="meta-value">{{ $scrapTransaction->transaction_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Type:</span>
                <span class="meta-value">{{ ucwords(str_replace('_', ' ', $scrapTransaction->transaction_type)) }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Recorded By:</span>
                <span class="meta-value">{{ $scrapTransaction->creator?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    <div class="stat-banner">
        <div class="stat-item">
            <div class="stat-title">Scrap Weight</div>
            <div class="stat-val" style="color: #0284c7;">{{ number_format((float) $scrapTransaction->weight_kg, 3) }} KG</div>
        </div>
        <div class="stat-item">
            <div class="stat-title">Rate / KG</div>
            <div class="stat-val">{{ (float) $scrapTransaction->rate_per_kg > 0 ? 'Rs. ' . number_format((float) $scrapTransaction->rate_per_kg, 2) : '—' }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-title">Total Amount</div>
            <div class="stat-val" style="color: {{ $isPurchase ? '#059669' : '#0f172a' }};">
                {{ (float) $scrapTransaction->total_amount > 0 ? 'Rs. ' . number_format((float) $scrapTransaction->total_amount, 0) : '—' }}
            </div>
        </div>
    </div>

    <div class="meta-box" style="margin-bottom: 10px;">
        <div class="meta-row">
            <span class="meta-label">Scrap Inventory Balance After Transaction:</span>
            <span class="meta-value"><strong>{{ number_format((float) $scrapTransaction->stock_after_kg, 3) }} KG</strong></span>
        </div>
        @if($scrapTransaction->notes)
            <div class="meta-row" style="margin-top: 4px; border-top: 1px dashed #e2e8f0; padding-top: 4px;">
                <span class="meta-label">Narration / Notes:</span>
                <span class="meta-value" style="text-align: right; max-width: 65%;">{{ $scrapTransaction->notes }}</span>
            </div>
        @endif
    </div>

    @if($scrapTransaction->status === 'voided')
        <div class="meta-box" style="background: #fff1f2; border-color: #fecdd3; color: #9f1239; margin-bottom: 10px;">
            <div class="meta-row">
                <span class="meta-label" style="color: #9f1239;">Void Reason:</span>
                <span class="meta-value" style="color: #9f1239;">{{ $scrapTransaction->void_reason }} (Voided by {{ $scrapTransaction->voider?->name ?? 'System' }} on {{ $scrapTransaction->voided_at?->format('d M Y, h:i A') }})</span>
            </div>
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
        <div>Voucher Ref: {{ $scrapTransaction->transaction_number }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>

