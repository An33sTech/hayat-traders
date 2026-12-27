<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Statement - {{ $party->business_name ?: $party->name }} | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">

    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            background: #e5e7eb;
            font-size: 11px;
            line-height: 1.4;
        }

        .screen-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #1f2937;
            color: #fff;
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            margin-bottom: 20px;
        }
        .screen-toolbar a, .screen-toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-print {
            background: #111827;
            color: #fff;
            border-color: #4b5563;
        }
        .btn-print:hover { background: #000; }
        .btn-back { background: #374151; color: #f3f4f6; }
        .btn-back:hover { background: #4b5563; }

        .date-filter-form {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            padding: 4px 10px;
            border-radius: 4px;
        }
        .date-filter-form input[type="date"] {
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 3px 6px;
            font-size: 12px;
            color: #111827;
        }
        .date-filter-form button {
            padding: 4px 10px;
            background: #f59e0b;
            color: #111827;
            font-size: 12px;
            font-weight: 700;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .print-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px auto;
            padding: 12mm 14mm;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.12);
            border: 1px solid #d1d5db;
            display: flex;
            flex-direction: column;
        }

        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 10px;
            border-bottom: 2px solid #111827;
            margin-bottom: 12px;
        }
        .brand-info h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }
        .brand-info p {
            margin: 2px 0 0 0;
            font-size: 10.5px;
            color: #374151;
        }
        .brand-logo {
            max-width: 130px;
            max-height: 46px;
            object-fit: contain;
        }

        .doc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #9ca3af;
            border-bottom: 1px solid #9ca3af;
            background: #f9fafb;
            padding: 7px 10px;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #111827;
        }
        .doc-meta-right {
            text-align: right;
            font-size: 10.5px;
            color: #374151;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }
        .info-box {
            border: 1px solid #9ca3af;
            padding: 8px 10px;
        }
        .info-box-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #111827;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 3px;
            font-size: 10.5px;
        }
        .info-label { color: #4b5563; }
        .info-value { font-weight: 600; color: #111827; text-align: right; }

        table.ledger-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.ledger-table th {
            background: #f3f4f6;
            color: #111827;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #9ca3af;
            text-align: left;
        }
        table.ledger-table td {
            padding: 6px 8px;
            border: 1px solid #d1d5db;
            font-size: 10.5px;
            vertical-align: top;
        }
        table.ledger-table tfoot td {
            background: #f3f4f6;
            border: 1px solid #9ca3af;
            font-weight: 700;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-mono { font-variant-numeric: tabular-nums; }
        .bal-tag {
            font-size: 9px;
            font-weight: 600;
            color: #4b5563;
            margin-left: 3px;
        }

        .signatures-area {
            display: flex;
            justify-content: space-between;
            margin-top: auto;
            padding-top: 28px;
            break-inside: avoid;
        }
        .sig-block {
            width: 190px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #374151;
            margin-bottom: 4px;
        }
        .sig-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #111827;
        }
        .sig-sub {
            font-size: 8.5px;
            color: #4b5563;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 12mm;
            }
            body {
                background: #fff;
                color: #000;
                font-size: 10.5px;
            }
            .screen-toolbar { display: none !important; }
            .print-sheet {
                width: 100%;
                min-height: 274mm;
                margin: 0;
                padding: 0;
                border: none;
                box-shadow: none;
            }
            table.ledger-table thead {
                display: table-header-group !important;
            }
            table.ledger-table tbody tr {
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

@php
    $isCustomer = $partyType === 'customer';
    $chargeColLabel = $partyType === 'supplier' ? 'Credit' : ($isCustomer ? 'Bill / Charge' : 'Bill / Purchase');
    $paidColLabel = $partyType === 'supplier' ? 'Debit' : 'Paid / Return';

    $balanceTag = function (float $val) use ($isCustomer, $partyType): string {
        if ($val > 0.005) {
            return $isCustomer ? '(Due)' : '(Payable)';
        }
        if ($val < -0.005) {
            return $partyType === 'supplier' ? '(Receivable)' : '(Adv)';
        }
        return '';
    };

    // For customer: positive = Debit (Bill/Charge), negative = Credit (Paid/Return)
    // For supplier/company/scrapper: positive = Credit (Bill/Purchase), negative = Debit (Paid/Return)
    $totalCharges = $isCustomer ? (float) $totalDebits : (float) $totalCredits;
    $totalPayments = $isCustomer ? (float) $totalCredits : (float) $totalDebits;
@endphp

<div class="screen-toolbar">
    <div style="font-weight: 700; font-size: 13.5px;">
        Statement of Account - {{ $party->business_name ?: $party->name }}
    </div>
    <form method="GET" class="date-filter-form">
        <label for="statement-from" style="font-size: 12px; color: #d1d5db;">From</label>
        <input id="statement-from" type="date" name="from" value="{{ $from?->toDateString() }}">
        <label for="statement-to" style="font-size: 12px; color: #d1d5db;">To</label>
        <input id="statement-to" type="date" name="to" value="{{ $to?->toDateString() }}">
        <button type="submit">Apply filters</button>
    </form>
    <div style="display: flex; gap: 8px;">
        <button type="button" data-csp-print class="btn-print">Print</button>
        <a href="#" data-csp-back class="btn-back">&larr; Back</a>
    </div>
</div>

<x-print-preview width="210mm">
<div class="print-sheet">
    {{-- Brand Header --}}
    <div class="brand-header">
        <div class="brand-info">
            <h1>{{ $businessSettings['business_name'] }}</h1>
            <p>{{ $businessSettings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }}</p>
            <p>Phone: {{ $businessSettings['business_phone'] ?? '-' }} | Email: {{ $businessSettings['business_email'] ?? '-' }}</p>
        </div>
        <div>
            @if(!empty($businessSettings['logo_main_url']))
                <img src="{{ $businessSettings['logo_main_url'] }}" alt="{{ $businessSettings['business_name'] }}" class="brand-logo">
            @endif
        </div>
    </div>

    {{-- Title Bar --}}
    <div class="doc-title-bar">
        <div class="doc-title">{{ ucfirst($partyType) }} Statement of Account</div>
        <div class="doc-meta-right">
            @if($from && $to)
                Period: <strong>{{ $from->format('d M Y') }}</strong> to <strong>{{ $to->format('d M Y') }}</strong>
            @else
                Complete Account History
            @endif
            &nbsp;&bull;&nbsp; Printed: {{ now()->format('d M Y') }}
        </div>
    </div>

    {{-- Account Info & Summary --}}
    <div class="info-grid">
        <div class="info-box">
            <div class="info-box-title">Party Details</div>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value">{{ $party->business_name ?: $party->name }}</span>
            </div>
            @if($party->contact_person || ($party->business_name && $party->name))
                <div class="info-row">
                    <span class="info-label">Contact Person:</span>
                    <span class="info-value">{{ $party->contact_person ?: $party->name }}</span>
                </div>
            @endif
            @if($party->mobile || $party->phone)
                <div class="info-row">
                    <span class="info-label">Phone:</span>
                    <span class="info-value">{{ $party->mobile ?: $party->phone }}</span>
                </div>
            @endif
            @if($party->address)
                <div class="info-row">
                    <span class="info-label">Address:</span>
                    <span class="info-value">{{ $party->address }}</span>
                </div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-box-title">Account Summary</div>
            @if($from)
                <div class="info-row">
                    <span class="info-label">Opening Balance:</span>
                    <span class="info-value font-mono">
                        Rs. {{ number_format(abs($openingBalance), 0) }} {{ $balanceTag((float) $openingBalance) }}
                    </span>
                </div>
            @endif
            <div class="info-row">
                <span class="info-label">Total {{ $chargeColLabel }}:</span>
                <span class="info-value font-mono">Rs. {{ number_format($totalCharges, 0) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Total {{ $paidColLabel }}:</span>
                <span class="info-value font-mono">Rs. {{ number_format($totalPayments, 0) }}</span>
            </div>
            <div class="info-row" style="font-weight: 700; border-top: 1px solid #9ca3af; padding-top: 4px; margin-top: 4px;">
                <span class="info-label" style="color: #111827;">Closing Balance:</span>
                <span class="info-value font-mono" style="font-size: 11.5px;">
                    Rs. {{ number_format(abs($closingBalance), 0) }}
                    <span style="font-weight: 600;">
                        ({{ $closingBalance > 0 ? ($isCustomer ? 'Receivable / Due' : 'Amount Payable') : ($closingBalance < 0 ? ($isCustomer ? 'Advance Credit' : 'Party Owes Us') : 'Settled') }})
                    </span>
                </span>
            </div>
            @if($partyType === 'company' && ($pendingIncentivesTotal ?? 0) > 0)
                <div class="info-row" style="margin-top: 4px; padding-top: 4px; border-top: 1px dashed #d1d5db;">
                    <span class="info-label">Pending Incentives (Unconfirmed):</span>
                    <span class="info-value font-mono">Rs. {{ number_format($pendingIncentivesTotal, 0) }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Ledger Entries Table --}}
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 82px;">Date</th>
                <th>Particulars / Details</th>
                @if($isCustomer)
                    <th style="width: 76px;">Payment Type</th>
                @endif
                <th style="width: 105px;" class="text-end">{{ $chargeColLabel }}</th>
                <th style="width: 105px;" class="text-end">{{ $paidColLabel }}</th>
                <th style="width: 120px;" class="text-end">Balance</th>
            </tr>
        </thead>
        <tbody>
            @if(abs($openingBalance) > 0.005)
                @php
                    $openCharge = $openingBalance > 0 ? abs($openingBalance) : 0;
                    $openPaid = $openingBalance < 0 ? abs($openingBalance) : 0;
                @endphp
                <tr style="background: #f9fafb; font-weight: 600;">
                    <td>{{ $from ? $from->format('d/m/Y') : '-' }}</td>
                    <td>Brought Forward Opening Balance</td>
                    @if($isCustomer)
                        <td>&mdash;</td>
                    @endif
                    <td class="text-end font-mono">{{ $openCharge > 0 ? 'Rs. '.number_format($openCharge, 0) : '-' }}</td>
                    <td class="text-end font-mono">{{ $openPaid > 0 ? 'Rs. '.number_format($openPaid, 0) : '-' }}</td>
                    <td class="text-end font-mono">
                        Rs. {{ number_format(abs($openingBalance), 0) }}
                        <span class="bal-tag">{{ $balanceTag((float) $openingBalance) }}</span>
                    </td>
                </tr>
            @endif

            @forelse($entries as $entry)
                @php
                    $chargeAmt = $isCustomer ? (float) $entry->debit : (float) $entry->credit;
                    $paidAmt = $isCustomer ? (float) $entry->credit : (float) $entry->debit;
                    $balAfter = (float) $entry->balance_after;
                    $entryLabel = ucwords(str_replace('_', ' ', $entry->entry_type));
                    $detail = trim((string) $entry->note);
                    if ($isCustomer) {
                        $entryLabel = match ($entry->entry_type) {
                            'opening' => 'Opening Balance',
                            'sale' => 'Sales Invoice',
                            'sale_return' => 'Sales Return',
                            default => $entryLabel,
                        };
                        $detail = preg_replace('/^'.preg_quote($entryLabel, '/').'(?:\s+|$)/i', '', $detail);
                    }
                @endphp
                <tr>
                    <td style="white-space: nowrap;">{{ $entry->entry_date?->format('d/m/Y') }}</td>
                    <td>
                        <strong>{{ $entryLabel }}</strong>
                        @if($detail !== '')
                            <span style="color: #4b5563;">- {{ $detail }}</span>
                        @endif
                        @if(!empty($entry->vehicle_number))
                            <span style="color: #374151; font-weight: 600;">(Veh: {{ $entry->vehicle_number }})</span>
                        @endif
                        @foreach($entry->invoice_items ?? [] as $item)
                            <div>{{ $item->product_model_snapshot }} x {{ $item->quantity }}</div>
                        @endforeach
                        @if($isCustomer && $entry->relationLoaded('replacementClaim'))
                            @php($claim = $entry->replacementClaim)
                            <div style="overflow-wrap: anywhere;">
                                <div>Defective: {{ $claim->product?->model ?? '—' }}@if(filled($claim->serial_number)) · S/N {{ $claim->serial_number }}@endif</div>
                                <div>Replacement: {{ $claim->replacementProduct?->model ?? '—' }}@if(filled($claim->replacement_serial)) · S/N {{ $claim->replacement_serial }}@endif</div>
                                @if((float) $claim->charges_amount === 0.0)
                                    <div>No charge</div>
                                @endif
                            </div>
                        @endif
                        @if($entry->statement_scrap_credit > 0)
                            <div>Scrap credit: Rs. {{ number_format($entry->statement_scrap_credit) }}</div>
                        @endif
                        @foreach($entry->statement_receipts ?? [] as $receipt)
                            <div>Receipt {{ $receipt->reference->payment_number }} &middot; Rs. {{ number_format($receipt->credit) }}</div>
                        @endforeach
                    </td>
                    @if($isCustomer)
                        <td style="overflow-wrap: anywhere;">
                            @if($entry->statement_receipts)
                                @foreach($entry->statement_receipts as $receipt)
                                    <div>{{ ucfirst($receipt->payment_method) }}@if(filled($receipt->payment_reference)) / {{ $receipt->payment_reference }}@endif</div>
                                @endforeach
                            @else
                                {{ $entry->payment_method && $entry->payment_method !== 'none' ? ucwords(str_replace('_', ' ', $entry->payment_method)) : '-' }}
                                @if(filled($entry->payment_reference))
                                    / {{ $entry->payment_reference }}
                                @endif
                            @endif
                        </td>
                    @endif
                    <td class="text-end font-mono">
                        {{ $chargeAmt > 0 ? 'Rs. '.number_format($chargeAmt, 0) : '-' }}
                    </td>
                    <td class="text-end font-mono">
                        {{ $paidAmt > 0 ? 'Rs. '.number_format($paidAmt, 0) : '-' }}
                    </td>
                    <td class="text-end font-mono" style="font-weight: 700;">
                        Rs. {{ number_format(abs($balAfter), 0) }}
                        @if($balAfter != 0)
                            <span class="bal-tag">{{ $balanceTag($balAfter) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isCustomer ? 6 : 5 }}" class="text-center" style="padding: 20px; color: #6b7280;">
                        No ledger transactions found in the selected period.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="{{ $isCustomer ? 3 : 2 }}" class="text-end">Total Period Activity:</td>
                <td class="text-end font-mono">Rs. {{ number_format($totalCharges, 0) }}</td>
                <td class="text-end font-mono">Rs. {{ number_format($totalPayments, 0) }}</td>
                <td class="text-end font-mono">
                    Rs. {{ number_format(abs($closingBalance), 0) }}
                    <span class="bal-tag">{{ $balanceTag((float) $closingBalance) }}</span>
                </td>
            </tr>
        </tfoot>
    </table>

    @if($partyType === 'company' && isset($pendingIncentives) && $pendingIncentives->isNotEmpty())
        <div style="margin-top: 14px;">
            <div style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #374151; margin-bottom: 5px;">
                Pending Incentives (Not Yet Confirmed in Ledger)
            </div>
            <table class="ledger-table">
                <thead>
                    <tr>
                        <th style="width: 82px;">Date</th>
                        <th>Policy Month / Details</th>
                        <th style="width: 120px;">Reference</th>
                        <th style="width: 120px;" class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingIncentives as $pending)
                        <tr>
                            <td style="white-space: nowrap;">{{ $pending->credit_date?->format('d/m/Y') }}</td>
                            <td>
                                <strong>Pending Incentive</strong>
                                @if($pending->policy?->period_month)
                                    <span style="color: #4b5563;">- {{ $pending->policy->period_month->format('F Y') }}</span>
                                @endif
                                @if($pending->notes)
                                    <span style="color: #6b7280;">({{ $pending->notes }})</span>
                                @endif
                            </td>
                            <td>{{ $pending->reference_no ?: '-' }}</td>
                            <td class="text-end font-mono">Rs. {{ number_format((float) $pending->amount, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end">Total Pending Incentives:</td>
                        <td class="text-end font-mono">Rs. {{ number_format($pendingIncentivesTotal ?? 0, 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    {{-- Signature (Always anchored to bottom right of page) --}}
    <div class="signatures-area" style="justify-content: flex-end;">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Signature</div>
        </div>
    </div>
</div>

</x-print-preview>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
document.addEventListener('click', event => { if (event.target.closest('[data-csp-back]')) { event.preventDefault(); window.history.back(); } });
</script>
</body>
</html>
