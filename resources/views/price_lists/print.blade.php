<!doctype html>
<html lang="en">

@php
    $isDraft = $priceList->status === 'draft';
    $documentTitle = $priceList->company->name . ($isDraft ? ' Draft Price List' : ' Official Price List');
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentTitle }} - {{ $priceList->period_month->format('F Y') }} |
        {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #eef2f6;
            font-size: 10px;
            line-height: 1.35;
        }

        /* Screen Toolbar */
        .screen-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #1e293b;
            color: #fff;
            padding: 10px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            margin-bottom: 20px;
        }

        .screen-toolbar a,
        .screen-toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-print {
            background: #d61821;
            color: #fff;
        }

        .btn-print:hover {
            background: #b5121a;
        }

        .btn-back {
            background: #334155;
            color: #e2e8f0;
        }

        .btn-back:hover {
            background: #475569;
        }

        /* Print Sheet (A4 Landscape) */
        .sheet {
            width: 297mm;
            min-height: 210mm;
            margin: 0 auto 30px auto;
            padding: 10mm 12mm;
            background: #fff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid #cbd5e1;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* Header Layout */
        .head {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 16px;
            align-items: center;
            margin-bottom: 10px;
        }

        .head-logo-col {
            display: flex;
            align-items: center;
        }

        .print-logo {
            width: 140px;
            height: 52px;
            object-fit: contain;
            object-position: left center;
        }

        .head-brand-col {
            padding-left: 6px;
        }

        .business-title {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            color: #d61821;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            line-height: 1.15;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .doc-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }

        .doc-sub {
            font-size: 11px;
            color: #475569;
            font-weight: 500;
        }

        .contact-info {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.3;
        }

        /* Meta Card */
        .meta-card {
            border: 1px solid #cbd5e1;
            padding: 6px 12px;
            text-align: right;
            font-size: 10px;
            line-height: 1.5;
        }

        .meta-card strong {
            color: #334155;
        }

        .status-badge {
            display: inline-block;
            padding: 1px 6px;
            border: 1px solid #166534;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #166534;
        }

        .draft-status {
            border-color: #9a3412;
            color: #9a3412;
        }

        /* Pricing Table */
        .table-wrap {
            border: 1px solid #000;
            background: #fff;
        }

        table.pricing-table {
            border-collapse: collapse;
            width: 100%;
            table-layout: auto;
        }

        .pricing-table th,
        .pricing-table td {
            border: 1px solid #000;
            padding: 4.5px 6px;
            vertical-align: middle;
            font-size: 9.5px;
        }

        .pricing-table thead th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 800;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .pricing-table th.col-num {
            text-align: right;
        }

        .pricing-table th.col-center {
            text-align: center;
        }

        .pricing-table th.col-left {
            text-align: left;
        }

        .pricing-table th.col-consumer {
            color: #b91c1c !important;
        }

        .pricing-table tbody tr:nth-child(even) {
            background: #f8fafc;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .pricing-table td.col-center {
            text-align: center;
            font-weight: 600;
            color: #64748b;
            width: 28px;
        }

        .pricing-table td.model {
            white-space: normal;
            min-width: 85px;
        }

        .pricing-table td.model strong {
            color: #0f172a;
            font-size: 10px;
        }

        .pricing-table .col-specs {
            text-align: center;
            white-space: nowrap;
        }

        .pricing-table td.col-specs {
            color: #334155;
        }

        .pricing-table td.num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .pricing-table td.consumer-rate {
            font-weight: 800;
            color: #0f172a;
        }

        /* Footer & Notes */
        .footer-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: flex-end;
            margin-top: auto;
            padding-top: 16px;
        }

        .notes-box {
            font-size: 9px;
            color: #334155;
            border: 1px dashed #94a3b8;
            padding: 6px 10px;
            line-height: 1.45;
            white-space: pre-line;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 4px;
            font-size: 10px;
            font-weight: 700;
            color: #0f172a;
        }

        /* Print Media Styles */
        @page {
            size: A4 landscape;
            margin: 8mm;

            @if ($isDraft)
                @bottom-center {
                    content: "DRAFT PRICE LIST";
                    font: bold 9pt Arial, sans-serif;
                    color: #9a3412;
                }
            @endif
        }

        @media print {
            body {
                background: #fff;
                color: #000;
            }

            .screen-toolbar {
                display: none !important;
            }

            .sheet {
                width: 100%;
                min-height: 194mm;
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
            {{ $documentTitle }} — {{ $priceList->period_month->format('F Y') }}
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('price-lists.show', $priceList) }}" class="btn-back">
                ← Back to Price List
            </a>
            <button type="button" data-csp-print class="btn-print">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9V2h12v7"></path>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Print
            </button>
        </div>
    </div>

    <x-print-preview width="297mm">
    <div class="sheet">
        {{-- Header --}}
        <div class="head">
            <div class="head-logo-col">
                <img src="{{ $businessSettings['logo_invoice_url'] ?? asset('assets/branding/logo-invoice.png') }}"
                    alt="{{ $businessSettings['business_name'] }}" class="print-logo">
            </div>
            <div class="head-brand-col">
                <h1 class="business-title">{{ strtoupper($businessSettings['business_name']) }}</h1>
                <div class="doc-title">{{ $documentTitle }}</div>
                @if(!empty($priceList->title))
                    <div class="doc-sub">{{ $priceList->title }}</div>
                @endif
                <div class="contact-info">
                    @if(!empty($businessSettings['business_address']))
                        <span>{{ $businessSettings['business_address'] }}</span>
                    @endif
                    @if(!empty($businessSettings['business_phone']))
                        <span> · {{ $businessSettings['business_phone'] }}</span>
                    @endif
                    @if(!empty($businessSettings['business_email']))
                        <span> · {{ $businessSettings['business_email'] }}</span>
                    @endif
                </div>
            </div>
            <div class="meta-card">
                <div><strong>Period:</strong> {{ $priceList->period_month->format('F Y') }}</div>
                <div><strong>Version:</strong> {{ $priceList->version }}</div>
                <div><strong>Effective:</strong> {{ $priceList->effective_date->format('d M Y') }}</div>
                <div><strong>Status:</strong> <span @class(['status-badge', 'draft-status' => $isDraft])>{{ ucfirst($priceList->status) }}</span></div>
            </div>
        </div>

        {{-- Pricing Table --}}
        <div class="table-wrap">
            <table class="pricing-table">
                <thead>
                    <tr>
                        <th class="col-center">#</th>
                        <th class="col-left">Model</th>
                        <th class="col-specs" scope="col">AH / V</th>
                        <th class="col-num">Base Rate</th>
                        <th class="col-num">GST</th>
                        @if((float) $priceList->wht_rate > 0)
                            <th class="col-num">WHT</th>
                        @endif
                        <th class="col-num col-consumer">Consumer Rate</th>
                        @foreach($priceList->discounts as $discount)
                            @php
                                $pct = rtrim(rtrim(number_format((float) $discount->percentage, 3, '.', ''), '0'), '.');
                            @endphp
                            <th class="col-num">{{ $pct }}%</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $index => $row)
                        <tr>
                            <td class="col-center">{{ $index + 1 }}</td>
                            <td class="model">
                                <strong>{{ $row['item']->model_snapshot }}</strong>
                            </td>
                            <td class="col-specs">
                                {{ collect([$row['item']->capacity_snapshot_display, $row['item']->voltage_snapshot_display])->filter(fn($value) => filled($value))->implode(' / ') ?: '—' }}
                            </td>
                            <td class="num">{{ number_format($row['calculation']['base_price'], 0) }}</td>
                            <td class="num">{{ number_format($row['calculation']['gst_amount'], 0) }}</td>
                            @if((float) $priceList->wht_rate > 0)
                                <td class="num">{{ number_format($row['calculation']['wht_amount'], 0) }}</td>
                            @endif
                            <td class="num consumer-rate">{{ number_format($row['calculation']['consumer_price'], 0) }}</td>
                            @foreach($priceList->discounts as $discount)
                                <td class="num">
                                    {{ number_format($row['calculation']['discounted'][(string) $discount->percentage] ?? 0, 0) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Footer & Notes --}}
        <div class="footer-grid">
            <div>
                @if(!empty($priceList->notes))
                    <div class="notes-box">
                        <strong>Policy Notes:</strong><br>{{ $priceList->notes }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    </x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>

</html>
