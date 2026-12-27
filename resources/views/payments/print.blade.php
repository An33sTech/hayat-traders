<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voucher {{ $payment->payment_number }} | {{ $businessSettings['business_name'] }}</title>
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
        .btn-print:hover { background: #000; }
        .btn-back { background: #334155; color: #e2e8f0; }
        .btn-back:hover { background: #475569; }

        /* A5 Portrait Voucher Sheet */
        .voucher-sheet {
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
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 10px;
        }

        .brand-info h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #c91c1c;
            letter-spacing: -0.02em;
            text-transform: uppercase;
        }
        .brand-info p {
            margin: 2px 0 0 0;
            font-size: 10.5px;
            color: #475569;
        }

        .brand-logo {
            max-width: 130px;
            max-height: 45px;
            object-fit: contain;
        }

        @php
            $isReceipt = in_array($payment->payment_type, ['customer_receipt', 'supplier_receivable_settlement']);
            $voucherTypeTitles = [
                'customer_receipt' => 'Cash / Bank Receipt Voucher',
                'customer_credit_settlement' => 'Customer Credit Refund Voucher',
                'supplier_payment' => 'Supplier Payment Voucher',
                'supplier_general_payment' => 'General Supplier Payment Voucher',
                'supplier_receivable_settlement' => 'Supplier Receivable Receipt Voucher',
                'company_payment' => 'Company Payment Voucher',
            ];
            $voucherTitle = $voucherTypeTitles[$payment->payment_type] ?? 'Payment Voucher';
            $party = $payment->customer ?? $payment->supplier ?? $payment->company ?? ($payment->purchase?->company);
        @endphp

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 5px solid {{ $isReceipt ? '#059669' : '#0f172a' }};
            padding: 6px 12px;
            border-radius: 4px;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .doc-badge {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            background: {{ $isReceipt ? '#ecfdf5' : '#f1f5f9' }};
            color: {{ $isReceipt ? '#065f46' : '#334155' }};
            border: 1px solid {{ $isReceipt ? '#a7f3d0' : '#cbd5e1' }};
        }
        .doc-badge.voided {
            background: #fff1f2;
            color: #9f1239;
            border-color: #fecdd3;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }
        .meta-box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            background: #ffffff;
        }
        .meta-box-title {
            font-size: 9.5px;
            font-weight: 750;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
            letter-spacing: 0.04em;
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

        .amount-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .amount-label {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
        }
        .amount-figure {
            font-size: 18px;
            font-weight: 800;
            color: {{ $isReceipt ? '#059669' : '#0f172a' }};
            font-variant-numeric: tabular-nums;
        }

        .notes-box {
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 10.5px;
            color: #475569;
            margin-bottom: 14px;
        }

        .signatures-area {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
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
            margin-bottom: 4px;
        }
        .sig-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
        }

        .doc-footer {
            margin-top: 15px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 8.5px;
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
                font-size: 10.5px;
            }
            .screen-toolbar { display: none !important; }
            .voucher-sheet {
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
        <i class="bi bi-wallet2 me-1"></i> {{ $voucherTitle }} — {{ $payment->payment_number }}
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" data-csp-print class="btn-print">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="margin-right:4px;"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Print
        </button>
        <a href="#" data-csp-back class="btn-back">&larr; Back</a>
    </div>
</div>

<x-print-preview width="148mm">
<div class="voucher-sheet">
    {{-- Header --}}
    <div class="brand-header">
        <div class="brand-info">
            <h1>{{ $businessSettings['business_name'] }}</h1>
            <p>{{ $businessSettings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }} | Phone: {{ $businessSettings['business_phone'] ?? '—' }}</p>
        </div>
        <div>
            @if(!empty($businessSettings['logo_main_url']))
                <img src="{{ $businessSettings['logo_main_url'] }}" alt="{{ $businessSettings['business_name'] }}" class="brand-logo">
            @endif
        </div>
    </div>

    {{-- Title Bar --}}
    <div class="doc-title-bar">
        <div class="doc-title">{{ $voucherTitle }}</div>
        <div>
            <span class="doc-badge {{ $payment->status === 'voided' ? 'voided' : '' }}">
                {{ $payment->status === 'voided' ? 'VOIDED / CANCELLED' : strtoupper(str_replace('_', ' ', $payment->payment_type)) }}
            </span>
        </div>
    </div>

    {{-- Meta Grid --}}
    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-box-title">{{ $payment->customer ? 'Customer Details' : ($payment->supplier ? 'Supplier Details' : 'Party Details') }}</div>
            <div class="meta-row">
                <span class="meta-label">Party Name:</span>
                <span class="meta-value">{{ $party?->business_name ? $party->business_name . ' (' . $party->name . ')' : ($party?->name ?? 'Walk-in / Cash Party') }}</span>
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
            @if($party && isset($party->current_balance))
                <div class="meta-row">
                    <span class="meta-label">Current Balance Position:</span>
                    <span class="meta-value" style="color: {{ $party->current_balance > 0 ? '#dc2626' : ($party->current_balance < 0 ? '#059669' : '#0f172a') }};">
                        Rs. {{ number_format(abs($party->current_balance), 0) }} ({{ $party->balance_label ?? ($party->current_balance > 0 ? 'Payable' : ($party->current_balance < 0 ? 'Receivable' : 'Settled')) }})
                    </span>
                </div>
            @endif
        </div>

        <div class="meta-box">
            <div class="meta-box-title">Voucher & Transaction Info</div>
            <div class="meta-row">
                <span class="meta-label">Voucher Number:</span>
                <span class="meta-value">{{ $payment->payment_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date:</span>
                <span class="meta-value">{{ $payment->payment_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Payment Method:</span>
                <span class="meta-value">{{ ucfirst($payment->method) }}</span>
            </div>
            @if($payment->reference_no)
                <div class="meta-row">
                    <span class="meta-label">Cheque / Ref #:</span>
                    <span class="meta-value">{{ $payment->reference_no }}</span>
                </div>
            @endif
            @if($payment->sale)
                <div class="meta-row">
                    <span class="meta-label">Linked Sale Invoice:</span>
                    <span class="meta-value">{{ $payment->sale->invoice_number }}</span>
                </div>
            @endif
            @if($payment->companyInvoice || $payment->purchase)
                <div class="meta-row">
                    <span class="meta-label">Linked Document #:</span>
                    <span class="meta-value">{{ $payment->companyInvoice?->invoice_number ?? $payment->purchase?->purchase_number }}</span>
                </div>
            @endif
            @if($payment->generalPurchase)
                <div class="meta-row">
                    <span class="meta-label">Linked Purchase #:</span>
                    <span class="meta-value">{{ $payment->generalPurchase->purchase_number }}</span>
                </div>
            @endif
            <div class="meta-row">
                <span class="meta-label">Recorded By:</span>
                <span class="meta-value">{{ $payment->creator?->name ?? 'System' }}</span>
            </div>
        </div>
    </div>

    {{-- Amount Banner --}}
    <div class="amount-card">
        <div>
            <div class="amount-label">{{ $isReceipt ? 'Amount Received:' : 'Amount Paid:' }}</div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                Transaction Status: <strong>{{ ucfirst($payment->status) }}</strong>
            </div>
        </div>
        <div class="amount-figure">
            Rs. {{ number_format((float)$payment->amount, 0) }}
        </div>
    </div>

    @if($payment->notes)
        <div class="notes-box">
            <strong>Notes / Narration:</strong> {{ $payment->notes }}
        </div>
    @endif

    @if($payment->status === 'voided')
        <div class="notes-box" style="background: #fff1f2; border-color: #fecdd3; color: #9f1239;">
            <strong>Void Reason:</strong> {{ $payment->void_reason }} (Voided by {{ $payment->voider?->name ?? 'System' }} on {{ $payment->voided_at?->format('d M Y, h:i A') }})
        </div>
    @endif

    {{-- Signature --}}
    <div class="signatures-area" style="justify-content: flex-end;">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Signature</div>
        </div>
    </div>

    <div class="doc-footer">
        <div>Generated on {{ now()->format('d M Y, h:i A') }}</div>
        <div>Voucher Ref: {{ $payment->payment_number }}</div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
document.addEventListener('click', event => { if (event.target.closest('[data-csp-back]')) { event.preventDefault(); window.history.back(); } });
</script>
</body>
</html>
