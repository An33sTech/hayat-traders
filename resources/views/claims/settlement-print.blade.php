<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $claim->claim_number }} | Claim Settlement | {{ $settings['business_name'] ?? 'Hayat Traders' }}</title>
    <link rel="icon" type="image/png" href="{{ $settings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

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
            border-left: 4px solid {{ $claim->status === 'settled' ? '#16a34a' : '#dc2626' }};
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
            background: {{ $claim->status === 'settled' ? '#ecfdf5' : '#fee2e2' }};
            color: {{ $claim->status === 'settled' ? '#065f46' : '#991b1b' }};
            border: 1px solid {{ $claim->status === 'settled' ? '#a7f3d0' : '#fecaca' }};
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

        .decision-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 10px;
            background: #f8fafc;
        }
        .decision-title {
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            color: #334155;
            margin-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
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
        Claim Settlement Voucher — {{ $claim->claim_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('claims.show', $claim) }}" class="btn-back">← Back to Claim</a>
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
            <h1>{{ $settings['business_name'] ?? 'HAYAT TRADERS' }}</h1>
            <p>{{ $settings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }} | Phone: {{ $settings['business_phone'] ?? '—' }}</p>
        </div>
        <div>
            @if(!empty($settings['logo_invoice_url']))
                <img src="{{ $settings['logo_invoice_url'] }}" alt="{{ $settings['business_name'] ?? 'Hayat Traders' }}" class="brand-logo">
            @endif
        </div>
    </div>

    <div class="doc-title-bar">
        <div class="doc-title">
            {{ $claim->status === 'settled' ? 'Warranty Claim Settlement Voucher' : 'Warranty Claim Decision Voucher' }}
        </div>
        <div>
            <span class="doc-badge">
                {{ strtoupper($claim->status) }}
            </span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">Claim & Customer Info</div>
            <div class="meta-row">
                <span class="meta-label">Claim #:</span>
                <span class="meta-value">{{ $claim->claim_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Claim Date:</span>
                <span class="meta-value">{{ $claim->claim_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Purchased</span>
                <span class="meta-value">{{ $claim->battery_purchase_date?->format('d M Y') ?? 'Unknown' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Customer:</span>
                <span class="meta-value">{{ $claim->customer ? ($claim->customer->business_name ? $claim->customer->business_name . ' (' . $claim->customer->name . ')' : $claim->customer->name) : 'Guest Customer' }}</span>
            </div>
            @if($claim->customer_phone)
                <div class="meta-row">
                    <span class="meta-label">Phone:</span>
                    <span class="meta-value">{{ $claim->customer_phone }}</span>
                </div>
            @endif
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Battery & Manufacturer</div>
            <div class="meta-row">
                <span class="meta-label">Company:</span>
                <span class="meta-value">{{ $claim->company->name }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Battery Model:</span>
                <span class="meta-value">{{ $claim->product->model }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Serial #:</span>
                <span class="meta-value">{{ $claim->serial_number ?: '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Claim Type:</span>
                <span class="meta-value">{{ ucfirst(str_replace('_', ' ', $claim->claim_type)) }}</span>
            </div>
        </div>
    </div>

    <div class="decision-card">
        <div class="decision-title">Official Manufacturer Decision & Settlement</div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 6px;">
            <div>
                <span class="meta-label">Decision Type:</span>
                <strong style="color: {{ $claim->status === 'settled' ? '#16a34a' : '#dc2626' }};">
                    {{ ucfirst(str_replace('_', ' ', $claim->settlement_type)) }}
                </strong>
            </div>
            <div>
                <span class="meta-label">Settlement Date:</span>
                <strong>{{ $claim->settlement_date?->format('d M Y') }}</strong>
            </div>
        </div>

        @if ($claim->saleItem)<p>Sales invoice {{ $claim->saleItem->sale->invoice_number }}</p>@endif
        @if ($claim->company_credit_reference)<p>Credit note {{ $claim->company_credit_reference }}</p>@endif
        @if ($claim->fresh_serial)<p>Received battery serial {{ $claim->fresh_serial }}</p>@endif
        @if($claim->settlement_type === 'company_credit')
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 4px; padding: 6px 10px; margin-top: 6px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 10px; font-weight: 700; color: #065f46; text-transform: uppercase;">Accepted Credit Amount</span>
                    <span style="font-size: 15px; font-weight: 800; color: #166534;">Rs. {{ number_format((float) $claim->company_accepted_amount, 0) }}</span>
                </div>
                <div style="font-size: 9.5px; color: #047857; margin-top: 2px;">Debited to {{ $claim->company->name }} manufacturer ledger account.</div>
            </div>
        @elseif($claim->settlement_type === 'fresh_battery')
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 4px; padding: 6px 10px; margin-top: 6px;">
                <div style="font-size: 10px; font-weight: 700; color: #065f46; text-transform: uppercase;">Fresh Replacement Unit Received</div>
                <div style="font-size: 13px; font-weight: 800; color: #166534; margin-top: 2px;">{{ $claim->settlementFreshProduct?->model }} ({{ $claim->settlementFreshProduct?->capacity_display }})</div>
                <div style="font-size: 9.5px; color: #047857;">+1 unit added to sellable stock inventory.</div>
            </div>
        @elseif($claim->settlement_type === 'rejected')
            <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 4px; padding: 6px 10px; margin-top: 6px;">
                <div>
                    <span style="font-size: 10px; font-weight: 700; color: #9f1239; text-transform: uppercase;">Disposition:</span>
                    <strong style="color: #be123c;">{{ ucfirst(str_replace('_', ' ', $claim->rejected_disposition)) }}</strong>
                    @if($claim->scrap_weight_kg)
                        <span>({{ $claim->scrap_weight_kg }} KG scrap added)</span>
                    @endif
                </div>
                <div style="margin-top: 4px; font-size: 10px; color: #881337;">
                    <strong>Company Rejection Reason:</strong> {{ $claim->rejection_reason }}
                </div>
            </div>
        @endif
    </div>

    @if($claim->replacement_issued)
        <div class="meta-box" style="margin-bottom: 10px; background: #f0fdf4; border-color: #bbf7d0;">
            <div class="meta-box-title" style="color: #166534; border-color: #bbf7d0;">Customer Replacement Battery Handover</div>
            <div class="meta-row">
                <span class="meta-label">Replacement Battery:</span>
                <span class="meta-value">{{ $claim->replacementProduct?->model }} ({{ $claim->replacementProduct?->capacity_display }})</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Handover Date:</span>
                <span class="meta-value">{{ $claim->replacement_issued_at?->format('d M Y') }}</span>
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
        <div>Claim Ref: {{ $claim->claim_number }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>
</html>

