<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sale->invoice_number }} | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap"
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
            color: #000;
            background: #eef2f6;
            font-size: 11.5px;
            line-height: 1.3;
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
            font-size: 13px;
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

        /* Bill Sheet (Simulates paper pad: 148mm × 210mm standard A5) */
        .bill-sheet {
            width: 148mm;
            min-height: 210mm;
            margin: 0 auto 30px auto;
            padding: 6mm 7mm 7mm 7mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
            border: 1px solid #cbd5e1;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* 1. Pill badge on top */
        .badge-wrap {
            text-align: center;
            margin-bottom: 4px;
        }

        .memo-badge {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            padding: 2.5px 16px;
            border-radius: 20px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* 2. Header: Logo + Business Brand */
        .header-wrap {
            display: grid;
            grid-template-columns: 46mm 1fr;
            gap: 4mm;
            align-items: center;
            margin-bottom: 4mm;
        }

        .brand-logo-col {
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .brand-logo-img {
            max-width: 100%;
            max-height: 22mm;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .brand-text-col {
            text-align: right;
            padding: 0;
        }

        .business-title {
            color: #d61821;
            font-size: 24px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            line-height: 1.1;
            display: inline-block;
            border-bottom: 2px solid #222;
            padding-bottom: 2px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .business-subtitle {
            font-size: 12px;
            font-weight: 700;
            color: #111;
            margin-top: 2px;
            letter-spacing: 0.3px;
        }

        .business-contacts {
            font-size: 9.5px;
            color: #222;
            margin-top: 2px;
            line-height: 1.35;
        }

        /* 3. Meta Rows (No., Date, M/s., Invoice #) */
        .meta-container {
            margin-bottom: 3.5mm;
            font-size: 11px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 2mm;
            gap: 4mm;
        }

        .meta-field {
            display: flex;
            align-items: flex-end;
            gap: 2mm;
        }

        .meta-label {
            font-weight: 800;
            white-space: nowrap;
            color: #000;
        }

        .meta-line {
            border-bottom: 1px solid #000;
            flex: 1;
            padding-bottom: 1px;
            font-weight: 600;
            min-height: 15px;
        }

        .meta-line.bold-no {
            font-size: 15px;
            font-weight: 900;
            letter-spacing: 0.5px;
        }

        /* 4. Table & Watermark */
        .table-wrap {
            position: relative;
            border: 1.5px solid #000;
            background: #fff;
        }

        .watermark-img {
            position: absolute;
            top: 48%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 60%;
            max-height: 55%;
            opacity: 0.08;
            pointer-events: none;
            z-index: 1;
            object-fit: contain;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 2;
            table-layout: fixed;
            background: transparent;
        }

        .invoice-table th {
            background-color: #d61821 !important;
            color: #ffffff !important;
            font-weight: 800;
            font-style: italic;
            font-size: 11px;
            padding: 3mm 2mm;
            border: 1px solid #000;
            border-top: none;
            text-transform: uppercase;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .col-qty {
            width: 11%;
            text-align: center;
        }

        .col-desc {
            width: 53%;
            text-align: left;
        }

        .col-rate {
            width: 18%;
            text-align: right;
        }

        .col-amount {
            width: 18%;
            text-align: right;
        }

        .invoice-table td {
            border: 1px solid #000;
            padding: 1.8mm 2mm;
            font-size: 10.5px;
            vertical-align: middle;
            background: transparent;
        }

        .invoice-table tr.item-row td.col-qty {
            text-align: center;
            font-weight: 700;
        }

        .invoice-table tr.item-row td.col-desc {
            text-align: left;
            font-weight: 600;
        }

        .invoice-table tr.item-row td.col-rate {
            text-align: right;
        }

        .invoice-table tr.item-row td.col-amount {
            text-align: right;
            font-weight: 700;
        }

        .invoice-table tr.empty-row td {
            height: 5.5mm;
        }

        /* Bottom Section of Table */
        .bottom-section-row td {
            border-top: 1.5px solid #000;
            vertical-align: top;
            padding: 2.5mm;
        }

        .urdu-notice-box {
            color: #d61821;
            direction: rtl;
            text-align: right;
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            font-weight: 700;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .urdu-notice-box .note-tag {
            font-weight: 900;
            font-size: 13.5px;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary-table td {
            padding: 1.2mm 1.5mm;
            border: none;
            font-size: 10.5px;
        }

        .summary-table .sum-label {
            text-align: left;
            font-weight: 700;
        }

        .summary-table .sum-val {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
        }

        .summary-table tr.total-row td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 11.5px;
            font-weight: 800;
            background: rgba(0, 0, 0, 0.03);
        }

        /* 5. Footer Signatures */
        .footer-wrap {
            margin-top: auto;
            padding: 6mm 4mm 0 4mm;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .cust-sign {
            font-size: 10px;
            color: #333;
        }

        .auth-signature {
            font-size: 13.5px;
            font-weight: 800;
            font-style: italic;
            color: #000;
            text-align: right;
        }

        /* Print Media Settings */
        @page {
            size: A5 portrait;
            margin: 5mm;
        }

        @media print {
            body {
                background: #fff;
            }

            .screen-toolbar {
                display: none !important;
            }

            .bill-sheet {
                width: 100%;
                min-height: 200mm;
                margin: 0;
                padding: 0;
                border: none;
                box-shadow: none;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .footer-wrap {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    @php
        $previousBalance = (float) $sale->previous_balance_snapshot;
        $initialReceived = (float) $sale->initial_received_snapshot;
        $resultingBalance = (float) $sale->resulting_balance_snapshot;
        $currentAccountBalance = (float) $currentBalance;

        // Minimum rows for pad appearance
        $totalGridRows = 15;
        $itemsCount = $sale->items->count();
        $emptyRowsCount = max(0, $totalGridRows - $itemsCount);
    @endphp

    <div class="screen-toolbar">
        <div style="font-weight: 700; font-size: 14px;">
            Sales Invoice — {{ $sale->invoice_number }}
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('sales.index') }}" class="btn-back">
                ← Back to Invoices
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

    <x-print-preview width="148mm">
    @if ($sale->status === 'cancelled')
        <div
            style="max-width:148mm;margin:0 auto 10px auto;border:2px solid #b42318;padding:8px 12px;color:#b42318;font-weight:700;text-align:center;background:#fef2f2;">
            CANCELLED INVOICE · {{ $sale->cancelled_at?->format('d M Y, h:i A') }} · Reason: {{ $sale->cancel_reason }}
        </div>
    @endif

    <div class="bill-sheet">
        {{-- 1. Top Centered Badge --}}
        <div class="badge-wrap">
            <span class="memo-badge">BILL / CASH MEMO</span>
        </div>

        {{-- 2. Header: Logo on left, Business identity in center --}}
        <div class="header-wrap">
            <div class="brand-logo-col">
                <img src="{{ $businessSettings['logo_invoice_url'] ?? asset('assets/branding/logo-invoice.png') }}"
                    alt="{{ $businessSettings['business_name'] }}" class="brand-logo-img">
            </div>
            <div class="brand-text-col">
                <div class="business-title">{{ strtoupper($businessSettings['business_name']) }}</div>
                @if (!empty($businessSettings['business_subtitle']))
                    <div class="business-subtitle">{{ $businessSettings['business_subtitle'] }}</div>
                @endif
                <div class="business-contacts">
                    <div>
                        @if (!empty($businessSettings['business_email']))
                            <div>Email: {{ $businessSettings['business_email'] }}</div>
                        @endif
                        @if (!empty($businessSettings['business_phone']))
                            <span>{{ $businessSettings['business_phone'] }}</span>
                        @endif
                    </div>
                    @if (!empty($businessSettings['business_address']))
                        <div>{{ $businessSettings['business_address'] }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 3. Bill Information Lines (No., Date, M/s., Invoice #) --}}
        <div class="meta-container">
            <div class="meta-row">
                <!-- <div class="meta-field" style="width: 48%;">
                <span class="meta-label">No.</span>
                <span class="meta-line bold-no">{{ $sale->invoice_number }}</span>
            </div> -->
                <div class="meta-field" style="width: 62%;">
                    <span class="meta-label">M/s.</span>
                    <span class="meta-line">
                        @if ($sale->supplier_id)
                            {{ $sale->customer_display_name }} {{ $sale->supplier->mobile }}
                        @elseif ($sale->customer)
                            {{ $sale->customer->business_name ?: $sale->customer->name }}
                            @if ($sale->customer->mobile)
                                <span style="font-size:9.5px;color:#333;">({{ $sale->customer->mobile }})</span>
                            @endif
                        @else
                            {{ $sale->guest_name ? $sale->guest_name . ' (Cash Guest)' : 'Cash Customer' }}
                            @if ($sale->guest_mobile)
                                <span style="font-size:9.5px;color:#333;">({{ $sale->guest_mobile }})</span>
                            @endif
                        @endif
                    </span>
                </div>
                <div class="meta-field" style="width: 48%;">
                    <span class="meta-label">Date</span>
                    <span class="meta-line">{{ $sale->invoice_date?->format('d-m-Y') }}</span>
                </div>
            </div>
            <div class="meta-row">
                <div class="meta-field" style="width: 34%;">
                    <span class="meta-label">Invoice #</span>
                    <span class="meta-line">{{ $sale->invoice_number }}</span>
                </div>
                @if (!empty($sale->vehicle_number))
                    <div class="meta-field" style="width: 62%;">
                        <span class="meta-label">Vehicle #:</span>
                        <span class="meta-line">{{ $sale->vehicle_number }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- 4. Ruled Grid Table with Watermark --}}
        <div class="table-wrap">
            <img src="{{ $businessSettings['logo_invoice_url'] ?? asset('assets/branding/logo-invoice.png') }}" alt=""
                class="watermark-img">

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th class="col-qty">Qty.</th>
                        <th class="col-desc">DESCRIPTION</th>
                        <th class="col-rate">RATE</th>
                        <th class="col-amount">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr class="item-row">
                            <td class="col-qty">{{ $item->quantity }}</td>
                            <td class="col-desc">
                                {{ $item->company_name_snapshot }} {{ $item->product_model_snapshot }}
                                @if ($item->warranty_months)
                                    <span style="font-size:9px;color:#444;">({{ $item->warranty_months }}M War.)</span>
                                @endif
                                @if (!empty($item->formatted_battery_details))
                                    @php
                                        $hasCodes = collect($item->formatted_battery_details)->contains(
                                            fn($d) => !empty($d['code']),
                                        );
                                    @endphp
                                    <div style="font-size:9px;color:#222;margin-top:2px;line-height:1.35;">
                                        <strong>{{ $hasCodes ? 'Codes:' : 'Units:' }}</strong>
                                        @foreach ($item->formatted_battery_details as $detail)
                                            @if (!empty($detail['code']))
                                                <span style="font-family:monospace;">{{ $detail['code'] }}</span>
                                            @endif @if (!empty($detail['vehicle']))
                                                <span style="color:#555;">(Veh: {{ $detail['vehicle'] }})</span>
                                            @endif{{ !$loop->last ? ', ' : '' }}
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="col-rate">{{ number_format((float) $item->unit_price, 0) }}</td>
                            <td class="col-amount">{{ number_format((float) $item->line_total, 0) }}</td>
                        </tr>
                    @endforeach

                    {{-- Blank Ruled Lines --}}
                    @for ($i = 0; $i < $emptyRowsCount; $i++)
                        <tr class="empty-row">
                            <td class="col-qty"></td>
                            <td class="col-desc"></td>
                            <td class="col-rate"></td>
                            <td class="col-amount"></td>
                        </tr>
                    @endfor

                    {{-- Bottom Notice & Totals Row --}}
                    <tr class="bottom-section-row">
                        <td colspan="2" style="background:#fff;">
                            {{-- Urdu Warranty Disclaimer Notice --}}
                            <div class="urdu-notice-box">
                                <div style="padding-bottom: 6px;"><span class="note-tag">نوٹ: </span>بیٹری ٹوٹنے اور
                                    پھٹنے کی گارنٹی نہیں ہے۔</div>
                                <div>اوور چارجنگ کی گارنٹی نہیں ہے۔</div>
                                @if (!empty($businessSettings['invoice_footer']) && !str_contains($businessSettings['invoice_footer'], 'ٹوٹنے'))
                                    <div
                                        style="font-family:'Plus Jakarta Sans',Arial,sans-serif;font-size:9.5px;color:#222;direction:ltr;text-align:left;margin-top:1.5mm;font-weight:600;">
                                        {{ $businessSettings['invoice_footer'] }}
                                    </div>
                                @endif
                            </div>

                            {{-- Additional notes or scrap adjustment info if any --}}
                            @if ((float) $sale->scrap_amount > 0)
                                <div
                                    style="margin-top:2mm;font-size:9.5px;color:#000;border-top:1px dashed #aaa;padding-top:1.5mm;">
                                    <strong>Old Battery / Scrap Adj:</strong>
                                    @if ((float) $sale->scrap_weight_kg > 0)
                                        {{ number_format((float) $sale->scrap_weight_kg, 3) }} KG (approx. Rs.
                                        {{ number_format((float) $sale->scrap_rate_per_kg, 0) }}/kg); agreed value Rs.
                                        {{ number_format((float) $sale->scrap_amount, 0) }}
                                    @else
                                        Rs. {{ number_format((float) $sale->scrap_amount, 0) }}
                                    @endif
                                </div>
                            @endif
                            @if (!empty($sale->notes))
                                <div style="margin-top:1mm;font-size:9px;color:#444;">
                                    <strong>Note:</strong> {{ $sale->notes }}
                                </div>
                            @endif
                        </td>
                        <td colspan="2" style="padding:0;background:#fff;">
                            <table class="summary-table">
                                @if ((float) $sale->discount_amount > 0 || (float) $sale->scrap_amount > 0)
                                    <tr>
                                        <td class="sum-label">Subtotal:</td>
                                        <td class="sum-val">Rs. {{ number_format((float) $sale->subtotal, 0) }}</td>
                                    </tr>
                                @endif
                                @if ((float) $sale->discount_amount > 0)
                                    <tr>
                                        <td class="sum-label">Discount:</td>
                                        <td class="sum-val">- Rs.
                                            {{ number_format((float) $sale->discount_amount, 0) }}
                                        </td>
                                    </tr>
                                @endif
                                @if ((float) $sale->scrap_amount > 0)
                                    <tr>
                                        <td class="sum-label">Scrap Adj:</td>
                                        <td class="sum-val">- Rs. {{ number_format((float) $sale->scrap_amount, 0) }}
                                        </td>
                                    </tr>
                                @endif
                                <tr class="total-row">
                                    <td class="sum-label" style="color:#d61821;">Total:</td>
                                    <td class="sum-val" style="color:#d61821;">Rs.
                                        {{ number_format((float) $sale->total_amount, 0) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="sum-label">Cash / Paid:</td>
                                    <td class="sum-val">Rs. {{ number_format($initialReceived, 0) }}</td>
                                </tr>
                                <tr>
                                    <td class="sum-label">{{ $sale->supplier_id ? 'On Account' : 'Balance Due' }}:</td>
                                    <td class="sum-val">Rs. {{ number_format((float) $sale->collectible_balance, 0) }}
                                    </td>
                                </tr>
                                @if ($sale->supplier_id && auth()->user()->hasPermission('suppliers.view'))
                                    @foreach(['Previous Balance' => $previousBalance, 'After Sale' => $resultingBalance] as $label => $balance)
                                        <tr>
                                            <td class="sum-label">{{ $label }}:</td>
                                            <td class="sum-val">Rs. {{ number_format(abs($balance)) }} {{ $balance > 0 ? 'Payable' : ($balance < 0 ? 'Receivable' : 'Settled') }}</td>
                                        </tr>
                                    @endforeach
                                @elseif ($sale->customer && $resultingBalance != 0)
                                    <tr style="border-top:1px dashed #aaa;font-size:9.5px;">
                                        <td class="sum-label">Account Balance:</td>
                                        <td class="sum-val">
                                            @if ($resultingBalance > 0)
                                                Rs. {{ number_format($resultingBalance, 0) }} Dr
                                            @else
                                                Rs. {{ number_format(abs($resultingBalance), 0) }} Cr
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- 5. Footer Signatures --}}
        <div class="footer-wrap">
            <div class="auth-signature">
                Signature
            </div>
        </div>
    </div>

    </x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
</body>

</html>