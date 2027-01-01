@extends('layouts.app')
@section('title', 'Daily Cash & Bank Movement Report - ' . $date->format('d M Y'))
@section('page_heading', 'Daily Cash & Bank Movement Report')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        .summary-card {
            min-height: 118px;
        }

        .report-empty {
            padding: 20px 16px;
            border: 1px solid #e5e7eb;
            background: #fafafa;
            color: #6c757d;
            text-align: center;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .report-section-title {
            font-size: 1rem;
            font-weight: 700;
        }

        .invoice-report-table thead th,
        .claim-report-table thead th {
            white-space: normal;
        }

        .invoice-report-table :is(th, td) {
            padding-inline: 8px;
        }

        .invoice-report-table .record-reference {
            overflow-wrap: anywhere;
        }

        @media print {
            .invoice-report-table,
            .claim-report-table {
                table-layout: fixed;
                width: 100%;
                overflow-wrap: anywhere;
            }

            .invoice-report-table thead th:first-child {
                width: 4%;
            }

            .invoice-report-table.table :is(th, td) {
                padding-inline: 3px !important;
            }

            .no-print {
                display: none !important;
            }

            .print-report-heading {
                display: block !important;
            }

            .print-report-heading .print-report-title-bar {
                display: none !important;
            }

            body {
                background: #fff !important;
                font-size: 11px !important;
                color: #000 !important;
            }

            .card-clean {
                border: 1px solid #dee2e6 !important;
                box-shadow: none !important;
                break-inside: avoid;
                margin-bottom: 12px !important;
                padding: 10px !important;
            }

            .table {
                border-color: #dee2e6 !important;
                font-size: 11px !important;
                margin-bottom: 0 !important;
            }

            .table th,
            .table td {
                padding: 4px 6px !important;
            }

            .table tfoot th,
            .table tfoot td {
                font-weight: bold !important;
                background-color: #f8f9fa !important;
            }

            .report-empty {
                background: #fff !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $currency = 'Rs.';
        $appliedFilters = array_filter([
            'Report date' => $date->isToday() ? null : $date->format('d M Y'),
            'Opening cash' => $openingBalances !== null ? $currency . ' ' . number_format($openingBalances['cash'], 2) : null,
            'Opening bank' => $openingBalances !== null ? $currency . ' ' . number_format($openingBalances['bank'], 2) : null,
        ]);
    @endphp
    <div class="report-page">
        {{-- Header & Action Buttons --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="page-title mb-1">Daily Cash & Bank Movement Report</h1>
                <div class="page-subtitle text-muted">Sales and payment summary for <span
                        class="fw-semibold text-dark">{{ $date->format('l, d F Y') }}</span></div>
            </div>
            <div class="d-flex gap-2 no-print">
                @if(auth()->user()->hasPermission('reports.view'))
                    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                            class="bi bi-arrow-left me-1"></i> Back to Reports</a>
                @endif
                <button type="button" class="btn btn-primary" data-csp-print><i class="bi bi-printer me-1"></i>
                    Print</button>
            </div>
        </div>

        {{-- Date Selection Form --}}
        <form method="GET" class="card-clean p-3 mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-sm-5 col-lg-3">
                    <label for="reportDate" class="form-label small fw-semibold">Report Date</label>
                    <input id="reportDate" type="date" name="date" class="form-control" value="{{ $date->toDateString() }}"
                        max="{{ today()->toDateString() }}">
                </div>
                @if($completeTenderScope)
                    <div class="col-sm-4 col-lg-3">
                        <label for="openingCash" class="form-label small fw-semibold">Opening cash (optional)</label>
                        <input id="openingCash" type="number" name="opening_cash" min="0" step="0.01" class="form-control"
                            value="{{ old('opening_cash', $openingBalances['cash'] ?? '') }}">
                        @error('opening_cash')
                        <div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4 col-lg-3">
                        <label for="openingBank" class="form-label small fw-semibold">Opening bank (optional)</label>
                        <input id="openingBank" type="number" name="opening_bank" step="0.01" class="form-control"
                            value="{{ old('opening_bank', $openingBalances['bank'] ?? '') }}">
                        @error('opening_bank')
                        <div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 small text-muted">Enter both verified opening balances to calculate closing amounts.
                        These inputs are not saved.</div>
                @endif
                <div class="col-auto">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Show Report</button>
                </div>
                @unless ($appliedFilters)
                    <div class="col-auto">
                        <a href="{{ route('reports.daily') }}" class="btn btn-light border"><i
                                class="bi bi-calendar-event me-1"></i> Today</a>
                    </div>
                @endunless
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        {{-- Print Header --}}
        @include('reports._print_header', [
            'title' => 'Daily Cash & Bank Movement Report',
            'subtitle' => 'Customer Payments, Sales Invoices & Daily Summary',
            'period' => $date->format('l, d F Y'),
            'type' => 'Daily Movement',
        ])

        {{-- SECTION 1: PREVIOUS (PARTY RECOVERIES) --}}
        <div class="card-clean p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                        Customer Payments Received
                    </h5>
                    <div class="small text-muted mt-1">Payments received against previous customer balances.</div>
                </div>
                <div class="d-flex gap-3 align-items-center small">
                    <span class="text-muted">{{ $dailySummary['recovery_parties_count'] }}
                        {{ Str::plural('Payment', $dailySummary['recovery_parties_count']) }}</span>
                    <span class="fw-semibold text-dark">Received: {{ $currency }}
                        {{ number_format($dailySummary['recovery_total'], 2) }}</span>
                </div>
            </div>

            @if($recoveryBreakdown->isEmpty())
                <div class="report-empty">No customer payments received for this date.</div>
            @else
                <x-scroll-table label="Customer payments received">
                    <table class="table table-clean align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th class="record-reference" style="width: 130px;">Receipt No.</th>
                                <th style="width: 90px;">Time</th>
                                <th>Customer</th>
                                <th class="text-end" style="width: 140px;">Cash</th>
                                <th class="text-end" style="width: 140px;">Bank</th>
                                <th>Reference / Remarks</th>
                                <th class="text-end" style="width: 150px;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recoveryBreakdown as $item)
                                @php
                                    $receipt = $item['receipt'];
                                @endphp
                                <tr>
                                    <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                    <td class="record-reference">
                                        <span
                                            class="fw-semibold text-dark">{{ $receipt->payment_number ?? ('#' . $receipt->id) }}</span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $receipt->created_at ? $receipt->created_at->format('h:i A') : '-' }}
                                    </td>
                                    <td>
                                        <span
                                            class="fw-semibold text-dark">{{ $receipt->customer?->name ?? 'Unknown Customer' }}</span>
                                        @if($receipt->customer?->phone)
                                            <span class="small text-muted d-block">{{ $receipt->customer->phone }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($item['cash'] > 0)
                                            <span class="fw-semibold text-dark">{{ number_format($item['cash'], 2) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($item['bank'] > 0)
                                            <span class="fw-semibold text-dark">{{ number_format($item['bank'], 2) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $receipt->reference_no ?: ($receipt->notes ?: '-') }}
                                    </td>
                                    <td class="text-end fw-bold text-dark">
                                        {{ number_format($item['total'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($recoveryBreakdown->isNotEmpty())
                            <tfoot class="bg-light-subtle border-top">
                                <tr>
                                    <th colspan="4" class="text-end fw-bold">
                                        Total ({{ $dailySummary['recovery_parties_count'] }}
                                        {{ Str::plural('Payment', $dailySummary['recovery_parties_count']) }}):
                                    </th>
                                    <th class="text-end fw-semibold text-dark">
                                        {{ number_format($dailySummary['recovery_cash'], 2) }}
                                    </th>
                                    <th class="text-end fw-semibold text-dark">
                                        {{ number_format($dailySummary['recovery_bank'], 2) }}
                                    </th>
                                    <th></th>
                                    <th class="text-end fw-bold text-dark">
                                        {{ number_format($dailySummary['recovery_total'], 2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </x-scroll-table>
            @endif
        </div>

        {{-- SECTION 2: TODAY'S SALES INVOICES --}}
        <div class="card-clean p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                        Sales Invoices
                    </h5>
                    <div class="small text-muted mt-1">Sales invoices created on the selected date.</div>
                </div>
                <div class="d-flex gap-3 align-items-center small">
                    <span class="text-muted">{{ $sales->count() }} {{ Str::plural('Invoice', $sales->count()) }}</span>
                    <span class="fw-semibold text-dark">Sales total: {{ $currency }}
                        {{ number_format($dailySummary['invoice_total_billed'], 2) }}</span>
                </div>
            </div>

            @if($salesBreakdown->isEmpty())
                <div class="report-empty">No sales invoices for this date.</div>
            @else
                @php
                    $hasInvoiceScrap = $sales->contains(fn ($sale) => $sale->scrap_weight_kg > 0 || $sale->scrap_amount > 0);
                @endphp
                <x-scroll-table label="Sales invoices for the selected date">
                    <table class="table table-clean align-middle invoice-report-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th class="record-reference">Invoice Details</th>
                                <th>Buyer</th>
                                <th class="text-end">Invoice Total</th>
                                @if($hasInvoiceScrap)
                                    <th class="text-end">Scrap Credit</th>
                                @endif
                                <th class="text-end">Cash Received on Date</th>
                                <th class="text-end">Bank Received on Date</th>
                                <th class="text-end">Balance Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($salesBreakdown as $item)
                                @php
                                    $sale = $item['sale'];
                                @endphp
                                <tr>
                                    <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                    <td class="record-reference">
                                        <span class="fw-semibold text-dark">{{ $sale->invoice_number }}</span>
                                        @if(filled($sale->vehicle_number))
                                            <div class="small">Vehicle: {{ $sale->vehicle_number }}</div>
                                        @endif
                                        @foreach($sale->items->sortBy('id') as $invoiceItem)
                                            <div class="small">{{ $invoiceItem->product_model_snapshot }} &times; {{ $invoiceItem->quantity }}</div>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if($sale->supplier_id)
                                            <span class="fw-semibold">{{ $sale->customer_display_name }}</span>
                                            @if($sale->total_amount > $sale->scrap_amount + $item['paid_as_of'])
                                                <div class="small">On account: {{ number_format($sale->total_amount - $sale->scrap_amount - $item['paid_as_of'], 2) }}</div>
                                            @endif
                                        @elseif($sale->customer)
                                            <span class="fw-semibold text-dark">{{ $sale->customer->name }}</span>
                                        @else
                                            <span class="text-dark">{{ $sale->guest_name ?: 'Walk-in Customer' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-dark">
                                        {{ number_format($sale->total_amount, 2) }}
                                    </td>
                                    @if($hasInvoiceScrap)
                                        <td class="text-end">
                                            @if($sale->scrap_weight_kg > 0 || $sale->scrap_amount > 0)
                                                <span class="fw-semibold">{{ number_format($sale->scrap_amount, 2) }}</span>
                                                @if($sale->scrap_weight_kg > 0)
                                                    <div class="small text-muted">{{ number_format($sale->scrap_weight_kg, 3) }} kg × {{ $currency }} {{ number_format($sale->scrap_rate_per_kg, 2) }}/kg</div>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="text-end">
                                        @if($item['cash'] > 0)
                                            <span class="fw-semibold text-dark">{{ number_format($item['cash'], 2) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($item['bank'] > 0)
                                            <span class="fw-semibold text-dark">{{ number_format($item['bank'], 2) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($salesAsOf[$sale->id]['balance_as_of'] > 0)
                                            <span
                                                class="text-danger fw-bold">{{ number_format($salesAsOf[$sale->id]['balance_as_of'], 2) }}</span>
                                        @else
                                            <span class="text-muted">0.00</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($salesBreakdown->isNotEmpty())
                            <tfoot class="bg-light-subtle border-top">
                                <tr>
                                    <th colspan="3" class="text-end fw-bold">
                                        Total ({{ $sales->count() }} {{ Str::plural('Invoice', $sales->count()) }}):
                                    </th>
                                    <th class="text-end fw-bold text-dark">
                                        {{ number_format($dailySummary['invoice_total_billed'], 2) }}
                                    </th>
                                    @if($hasInvoiceScrap)
                                        <th class="text-end fw-bold">
                                            {{ number_format($sales->sum('scrap_amount'), 2) }}
                                            <div class="small text-muted">{{ number_format($sales->sum('scrap_weight_kg'), 3) }} kg</div>
                                        </th>
                                    @endif
                                    <th class="text-end fw-semibold text-dark">
                                        {{ number_format($dailySummary['invoice_cash'], 2) }}
                                    </th>
                                    <th class="text-end fw-semibold text-dark">
                                        {{ number_format($dailySummary['invoice_bank'], 2) }}
                                    </th>
                                    <th class="text-end fw-bold text-danger">
                                        {{ number_format($dailySummary['invoice_total_credit'], 2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </x-scroll-table>
            @endif
        </div>

        @if($access['claims'])
            <div class="card-clean p-3 mb-4">
                <h5 class="mb-3 text-dark report-section-title">Warranty Claims</h5>
                @if($claimRows->isEmpty())
                    <div class="report-empty">No warranty claim activity on this date.</div>
                @else
                    <x-scroll-table label="Warranty claim activity on the selected date">
                        <table class="table table-clean align-middle claim-report-table">
                            <thead>
                                <tr>
                                    <th>Claim No.</th>
                                    <th>Customer</th>
                                    <th>Battery Details</th>
                                    <th>Activity on Date</th>
                                    @if($access['customerPayments'])
                                        <th class="text-end">Money Received</th>
                                        <th class="text-end">Money Refunded</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($claimRows as $row)
                                    <tr>
                                        <td>{{ $row['claim']->claim_number }}</td>
                                        <td>{{ $row['claim']->customer_display_name }}</td>
                                        <td>
                                            {{ $row['claim']->product?->model ?? '—' }}
                                            @if($row['replacementOnDate'] && $row['claim']->replacementProduct)
                                                <div class="small">Replacement: {{ $row['claim']->replacementProduct->model }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach($row['activities'] as $activity)
                                                <div>{{ $activity }}</div>
                                            @endforeach
                                        </td>
                                        @if($access['customerPayments'])
                                            <td class="text-end">{{ $row['received'] ? number_format($row['received'], 2) : '—' }}</td>
                                            <td class="text-end">{{ $row['refunded'] ? number_format($row['refunded'], 2) : '—' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4">Total ({{ $claimRows->count() }} {{ Str::plural('claim', $claimRows->count()) }})</th>
                                    @if($access['customerPayments'])
                                        <th class="text-end">{{ $currency }} {{ number_format($claimRows->sum('received'), 2) }}</th>
                                        <th class="text-end">{{ $currency }} {{ number_format($claimRows->sum('refunded'), 2) }}</th>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </x-scroll-table>
                @endif
            </div>
        @endif

        {{-- SECTION 3: CREDIT INVOICES CREATED TODAY --}}
        <div class="card-clean p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                        Invoices with Balance Due
                    </h5>
                    <div class="small text-muted mt-1">Invoices issued on this date with a balance outstanding at the end of
                        the selected date (currently posted records).</div>
                </div>
                <div class="d-flex gap-3 align-items-center small">
                    <span class="text-muted">{{ $creditSales->count() }}
                        {{ Str::plural('Invoice', $creditSales->count()) }}</span>
                    <span class="fw-semibold text-dark">Balance due: {{ $currency }}
                        {{ number_format($dailySummary['credit_invoices_total_balance'], 2) }}</span>
                </div>
            </div>

            @if($creditSales->isEmpty())
                <div class="report-empty">No invoices with an outstanding balance.</div>
            @else
                <x-scroll-table label="Invoices with balance due">
                    <table class="table table-clean align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th class="record-reference" style="width: 130px;">Invoice No.</th>
                                <th style="width: 90px;">Time</th>
                                <th>Customer</th>
                                <th class="text-end" style="width: 140px;">Invoice Total</th>
                                <th class="text-end" style="width: 140px;">Amount Paid</th>
                                <th class="text-end" style="width: 150px;">Balance Due</th>
                                <th class="text-center" style="width: 130px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($creditSales as $sale)
                                @php
                                    $unpaid = $salesAsOf[$sale->id]['paid_as_of'] <= 0;
                                @endphp
                                <tr>
                                    <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                    <td class="record-reference">
                                        <span class="fw-semibold text-dark">{{ $sale->invoice_number }}</span>
                                        <div class="d-md-none no-print mt-1">
                                            <x-status-badge :status="$unpaid ? 'unpaid' : 'partial'" :label="$unpaid ? 'Unpaid' : 'Part paid'" />
                                        </div>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $sale->created_at ? $sale->created_at->format('h:i A') : '-' }}
                                    </td>
                                    <td>
                                        @if($sale->customer)
                                            <span class="fw-semibold text-dark">{{ $sale->customer->name }}</span>
                                            @if($sale->customer->phone)
                                                <span class="small text-muted d-block">{{ $sale->customer->phone }}</span>
                                            @endif
                                        @else
                                            <span class="text-dark">{{ $sale->guest_name ?: 'Walk-in Customer' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-dark">
                                        {{ number_format($sale->total_amount, 2) }}
                                    </td>
                                    <td class="text-end">
                                        @if($salesAsOf[$sale->id]['paid_as_of'] > 0)
                                            <span
                                                class="fw-semibold text-dark">{{ number_format($salesAsOf[$sale->id]['paid_as_of'], 2) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <span
                                            class="text-danger fw-bold">{{ number_format($salesAsOf[$sale->id]['balance_as_of'], 2) }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($unpaid)
                                            <span class="small fw-semibold text-danger">Unpaid</span>
                                        @else
                                            <span class="small fw-semibold text-warning-emphasis">Part paid</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($creditSales->isNotEmpty())
                            <tfoot class="bg-light-subtle border-top">
                                <tr>
                                    <th colspan="4" class="text-end fw-bold">
                                        Total ({{ $creditSales->count() }} {{ Str::plural('Invoice', $creditSales->count()) }}):
                                    </th>
                                    <th class="text-end fw-bold text-dark">
                                        {{ number_format($dailySummary['credit_invoices_total_billed'], 2) }}
                                    </th>
                                    <th class="text-end fw-semibold text-dark">
                                        {{ number_format($dailySummary['credit_invoices_total_paid'], 2) }}
                                    </th>
                                    <th class="text-end fw-bold text-danger">
                                        {{ number_format($dailySummary['credit_invoices_total_balance'], 2) }}
                                    </th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </x-scroll-table>
            @endif
        </div>

        @if($scrapperPayments->isNotEmpty())
            <div class="card-clean p-3 mb-4">
                <h5 class="report-section-title mb-3">Scrapper Payments</h5>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead><tr>
                            <th>Number</th><th>Scrapper</th><th>Method / Reference</th>
                            <th class="text-end">Received</th><th class="text-end">Paid</th>
                        </tr></thead>
                        <tbody>
                            @foreach($scrapperPayments as $payment)
                                <tr>
                                    <td>{{ $payment->payment_number }}</td>
                                    <td>{{ $payment->scrapper->business_name ?: $payment->scrapper->name }}</td>
                                    <td class="text-break">{{ ucfirst($payment->method) }} {{ $payment->reference_no }}</td>
                                    @foreach(['scrapper_receipt', 'scrapper_payment'] as $type)
                                        <td class="text-end">{{ $payment->payment_type === $type ? number_format($payment->amount, 2) : '-' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- SECTION 4: DAILY EXPENSES --}}
        @if($access['expenses'])
            <div class="card-clean p-3 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                            Daily Expenses
                        </h5>
                        <div class="small text-muted mt-1">Shop and daily operational expenses paid on the selected date.</div>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge bg-light text-dark border px-2 py-1">
                            {{ $expenses->count() }} {{ Str::plural('Expense', $expenses->count()) }}
                        </span>
                        <span class="badge bg-light text-danger border px-2 py-1">
                            Total: {{ $currency }} {{ number_format($dailySummary['expense_total'], 2) }}
                        </span>
                    </div>
                </div>

                @if($expenses->isEmpty())
                    <div class="text-center py-3 text-muted small border rounded bg-light-subtle">
                        No daily expenses recorded on this date.
                    </div>
                @else
                    <x-scroll-table label="Daily expenses">
                        <table class="table table-clean align-middle">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th class="record-reference" style="width: 130px;">Expense #</th>
                                    <th>Title</th>
                                    <th>Notes</th>
                                    <th class="text-end" style="width: 140px;">Cash</th>
                                    <th class="text-end" style="width: 140px;">Bank</th>
                                    <th class="text-end" style="width: 150px;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($expenses as $expense)
                                    <tr>
                                        <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                        <td class="record-reference fw-semibold text-dark">{{ $expense->expense_number }}</td>
                                        <td class="fw-semibold text-dark">{{ $expense->title }}</td>
                                        <td class="small text-muted">{{ $expense->notes ?: '—' }}</td>
                                        <td class="text-end">
                                            @if($expense->method === 'cash')
                                                <span class="text-dark fw-semibold">{{ number_format((float) $expense->amount, 2) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($expense->method === 'bank')
                                                <span class="text-dark fw-semibold">{{ number_format((float) $expense->amount, 2) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold text-danger">
                                            {{ number_format((float) $expense->amount, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-light-subtle border-top">
                                <tr>
                                    <th colspan="4" class="text-end fw-bold">
                                        Total ({{ $expenses->count() }} {{ Str::plural('Expense', $expenses->count()) }}):
                                    </th>
                                    <th class="text-end fw-bold text-dark">
                                        {{ number_format($dailySummary['expense_cash'], 2) }}
                                    </th>
                                    <th class="text-end fw-bold text-dark">
                                        {{ number_format($dailySummary['expense_bank'], 2) }}
                                    </th>
                                    <th class="text-end fw-bold text-danger">
                                        {{ number_format($dailySummary['expense_total'], 2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </x-scroll-table>
                @endif
            </div>

        @endif

        {{-- SECTION 5: DAILY SUMMARY --}}
        <div class="card-clean p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                        Daily Summary
                    </h5>
                    <div class="small text-muted mt-1">Posted cash and bank inflows less all authorized outflows on the
                        selected date. Net movement excludes opening balances. Voids and corrections restate earlier
                        reports.</div>
                </div>
            </div>

            @if(!$completeTenderScope)
                <div class="alert alert-warning small">Partial report: your permissions exclude one or more cash/bank
                    categories. These totals are not business-wide totals.</div>
            @endif
            {{-- 3 Key Summary Cards --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <div class="p-3 border rounded-2 bg-white summary-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-secondary">Net Cash Movement</span>
                        </div>
                        <div class="fs-4 fw-bold text-dark mt-2">
                            {{ $currency }} {{ number_format($dailySummary['net_cash_in_hand'], 2) }}
                        </div>
                        <div class="small text-muted mt-1">
                            Received: {{ number_format($dailySummary['total_cash_in_hand'], 0) }} &minus; Outflows:
                            {{ number_format($cashReconciliation['total_cash_out'], 0) }}
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="p-3 border rounded-2 bg-white summary-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-secondary">Net Bank Movement</span>
                        </div>
                        <div class="fs-4 fw-bold text-dark mt-2">
                            {{ $currency }} {{ number_format($dailySummary['net_bank_inflow'], 2) }}
                        </div>
                        <div class="small text-muted mt-1">
                            Received: {{ number_format($dailySummary['total_bank_inflow'], 0) }} &minus; Outflows:
                            {{ number_format($cashReconciliation['total_bank_out'], 0) }}
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="p-3 border rounded-2 bg-white summary-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-secondary">Net Closing Total</span>
                        </div>
                        <div class="fs-4 fw-bold text-dark mt-2">
                            {{ $currency }} {{ number_format($dailySummary['net_total_closing'], 2) }}
                        </div>
                        <div class="small text-muted mt-1">
                            Received: {{ number_format($dailySummary['grand_total_received'], 0) }} &minus; Outflows:
                            {{ number_format($cashReconciliation['total_cash_out'] + $cashReconciliation['total_bank_out'], 0) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Summary Table --}}
            <x-scroll-table label="Daily cash and bank summary" class="mb-3">
                <table class="table table-clean align-middle">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-end" style="width: 22%;">Cash</th>
                            <th class="text-end" style="width: 22%;">Bank</th>
                            <th class="text-end" style="width: 24%;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $tenderLabels = [
                                'guest_sales' => 'Guest sale receipts',
                                'customer_receipts' => 'Customer receipts (including recoveries and claim charges)',
                                'scrapper_receipts' => 'Receipts from scrappers',
                                'scrapper_payments' => 'Payments to scrappers',
                                'supplier_refunds' => 'Supplier receipts and refunds',
                                'scrap_sales' => 'Scrap sales',
                                'company_payments' => 'Company payments',
                                'supplier_payments' => 'Supplier payments',
                                'general_purchases' => 'General purchase payments',
                                'customer_refunds' => 'Customer refunds (including claims)',
                                'guest_returns' => 'Guest sale refunds',
                                'scrap_purchases' => 'Scrap purchases',
                                'expenses' => 'Daily expenses',
                            ];
                        @endphp
                        @foreach(['in', 'out'] as $direction)
                            @foreach($cashReconciliation['cash_' . $direction . '_breakdown'] as $key => $cash)
                                @php
                                    $bank = $cashReconciliation['bank_' . $direction . '_breakdown'][$key];
                                    $sign = $direction === 'out' ? -1 : 1;
                                @endphp
                                @if($cash != 0 || $bank != 0)
                                    <tr class="{{ $direction === 'out' ? 'text-danger' : '' }}">
                                        <td class="fw-semibold">{{ $tenderLabels[$key] }}</td>
                                        <td class="text-end">{{ number_format($cash * $sign, 2) }}</td>
                                        <td class="text-end">{{ number_format($bank * $sign, 2) }}</td>
                                        <td class="text-end fw-semibold">{{ number_format(($cash + $bank) * $sign, 2) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                            <tr class="fw-bold border-top">
                                <td>Total {{ $direction === 'in' ? 'inflows' : 'outflows' }}</td>
                                <td class="text-end">
                                    {{ number_format($cashReconciliation['total_cash_' . $direction] * $sign, 2) }}</td>
                                <td class="text-end">
                                    {{ number_format($cashReconciliation['total_bank_' . $direction] * $sign, 2) }}</td>
                                <td class="text-end">
                                    {{ number_format(($cashReconciliation['total_cash_' . $direction] + $cashReconciliation['total_bank_' . $direction]) * $sign, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light-subtle border-top">
                        <tr class="table-active">
                            <th class="fw-bold">NET DAILY MOVEMENT</th>
                            <th class="text-end fw-bold text-dark fs-6">
                                {{ number_format($dailySummary['net_cash_in_hand'], 2) }}
                            </th>
                            <th class="text-end fw-bold text-dark fs-6">
                                {{ number_format($dailySummary['net_bank_inflow'], 2) }}
                            </th>
                            <th class="text-end fw-bold text-dark fs-6">
                                {{ number_format($dailySummary['net_total_closing'], 2) }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </x-scroll-table>

            @if($openingBalances !== null)
                <x-scroll-table label="Calculated balances" class="mt-3">
                    <table class="table table-sm table-bordered align-middle mb-2">
                        <thead>
                            <tr>
                                <th>Calculated balances</th>
                                <th class="text-end">Cash</th>
                                <th class="text-end">Bank</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Entered opening balances</td>
                                <td class="text-end">{{ number_format($openingBalances['cash'], 2) }}</td>
                                <td class="text-end">{{ number_format($openingBalances['bank'], 2) }}</td>
                                <td class="text-end">{{ number_format($openingBalances['cash'] + $openingBalances['bank'], 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td>Net movement</td>
                                <td class="text-end">{{ number_format($dailySummary['net_cash_in_hand'], 2) }}</td>
                                <td class="text-end">{{ number_format($dailySummary['net_bank_inflow'], 2) }}</td>
                                <td class="text-end">{{ number_format($dailySummary['net_total_closing'], 2) }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td>Calculated closing balances</td>
                                <td class="text-end">{{ number_format($openingBalances['closing_cash'], 2) }}</td>
                                <td class="text-end">{{ number_format($openingBalances['closing_bank'], 2) }}</td>
                                <td class="text-end">
                                    {{ number_format($openingBalances['closing_cash'] + $openingBalances['closing_bank'], 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </x-scroll-table>
                <div class="small text-muted">Calculated from manually entered opening balances; not a verified bank or
                    cash-drawer balance.</div>
            @endif

            {{-- Today's Sales & Udhaar Info Strip --}}
            <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3 small text-muted">
                <div>
                    <span class="fw-semibold text-dark">Sales:</span> {{ $currency }}
                    {{ number_format($dailySummary['invoice_total_billed'], 2) }}
                </div>
                <div>
                    <span class="fw-semibold text-dark">Received:</span> {{ $currency }}
                    {{ number_format($dailySummary['invoice_total_paid'], 2) }}
                </div>
                <div>
                    <span class="fw-semibold text-dark">Balance Due:</span> {{ $currency }}
                    {{ number_format($dailySummary['credit_invoices_total_balance'], 2) }}
                </div>
            </div>
        </div>

        @if(!empty($showProfit) && !empty($profitSummary))
            {{-- SECTION 6: DAILY PROFIT / LOSS --}}
            <div class="card-clean p-3 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="mb-0 text-dark d-flex align-items-center gap-2 report-section-title">
                            Daily Profit / Loss
                        </h5>
                        <div class="small text-muted mt-1">Based on net sales, item purchase cost (COGS), and daily expenses.
                        </div>
                    </div>
                    <div class="small fw-bold {{ $profitSummary['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $profitSummary['net_profit'] >= 0 ? 'Net Profit:' : 'Net Loss:' }}
                        {{ $currency }} {{ number_format(abs($profitSummary['net_profit']), 2) }}
                    </div>
                </div>

                <x-scroll-table label="Profit summary">
                    <table class="table table-clean align-middle">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="text-end" style="width: 28%;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold text-dark">
                                    Net Sales
                                    @if($profitSummary['sale_returns'] > 0)
                                        <span class="small text-muted fw-normal">(Gross:
                                            {{ number_format($profitSummary['gross_sales'], 2) }} &minus; Returns:
                                            {{ number_format($profitSummary['sale_returns'], 2) }})</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold text-dark">{{ number_format($profitSummary['net_sales'], 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-danger">Cost of Goods Sold (Less)</td>
                                <td class="text-end fw-semibold text-danger">
                                    {{ $profitSummary['cogs'] > 0 ? '- ' . number_format($profitSummary['cogs'], 2) : '0.00' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-dark">Gross Profit</td>
                                <td
                                    class="text-end fw-bold {{ $profitSummary['gross_profit'] >= 0 ? 'text-dark' : 'text-danger' }}">
                                    {{ number_format($profitSummary['gross_profit'], 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-danger">Daily Expenses (Less)</td>
                                <td class="text-end fw-semibold text-danger">
                                    {{ $profitSummary['expenses'] > 0 ? '- ' . number_format($profitSummary['expenses'], 2) : '0.00' }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-light-subtle border-top">
                            <tr class="table-active">
                                <th class="fw-bold">{{ $profitSummary['net_profit'] >= 0 ? 'NET PROFIT' : 'NET LOSS' }}</th>
                                <th
                                    class="text-end fw-bold fs-6 {{ $profitSummary['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $currency }} {{ number_format($profitSummary['net_profit'], 2) }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </x-scroll-table>
            </div>
        @endif
    </div>
@endsection
@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
@endpush
