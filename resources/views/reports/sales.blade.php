@extends('layouts.app')
@section('title', 'Sales Report')
@section('page_heading', 'Sales Report')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }

        @if (request()->boolean('print'))
            .sidebar,
            .topbar {
                display: none !important;
            }

            .main-wrap {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            form.card-clean {
                display: none !important;
            }

            .report-page .page-title,
            .report-page .page-subtitle {
                display: none !important;
            }

            .print-report-heading {
                display: block !important;
            }
        @endif
    </style>
@endpush

@section('content')
    @php
        $salesFilters = [
            'Customer' => $customerId ? ($selectedCustomer?->business_name ?: $selectedCustomer?->name ?: 'Customer #' . $customerId) : null,
            'Payment status' => $paymentStatus ? ucfirst($paymentStatus) : null,
            'Invoice type' => $paymentMethod ? ucfirst($paymentMethod) : null,
        ];
        $appliedFilters = array_filter(['Date range' => \App\Support\AppliedFilters::reportPeriod($from, $to)] + $salesFilters);
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Sales Report</h1>
                <div class="page-subtitle">Sales activity from {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}.
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>
                    Reports</a>
                @if (request()->boolean('print'))
                    <button type="button" class="btn btn-outline-secondary" data-csp-print><i
                            class="bi bi-printer me-1"></i> Print</button>
                @else
                    <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank"
                        class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</a>
                @endif
            </div>
        </div>

        <form method="GET" class="card-clean p-3 mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2"><label for="reportFrom" class="form-label">From</label><input id="reportFrom" type="date" name="from"
                        class="form-control" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                <div class="col-sm-6 col-lg-2"><label for="reportTo" class="form-label">To</label><input id="reportTo" type="date" name="to"
                        class="form-control" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                <div class="col-md-4 col-lg-3"><label for="reportCustomer_search" class="form-label">Customer</label><x-remote-select id="reportCustomer" name="customer_id"
                        :url="route('lookups.customers')" placeholder="All customers / search..." :value="request('customer_id')" :text="$selectedCustomer
                            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                            : ''" />
                </div>
                <div class="col-md-4 col-lg-2"><label for="reportPaymentStatus" class="form-label">Payment Status</label><select id="reportPaymentStatus" name="payment_status"
                        class="form-select">
                        <option value="">All</option>
                        @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-2"><label for="reportPaymentMethod" class="form-label">Invoice Type</label><select id="reportPaymentMethod" name="payment_method"
                        class="form-select">
                        <option value="">All</option>
                        @foreach (['cash' => 'Cash', 'credit' => 'Credit', 'bank' => 'Bank'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button></div>
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Sales Performance & Invoicing Report',
            'subtitle' => 'Battery company sales turnover, discounts, returns & customer collections',
            'period' => $from->format('d M Y') . ' — ' . $to->format('d M Y'),
            'type' => 'Sales Audit',
            'scope' => $salesFilters,
        ])


        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Invoices</div>
                    <div class="fw-bold fs-5">{{ number_format($summary['invoice_count']) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Invoice Sales</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['invoice_value'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Discounts</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['discount'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Sales Returns</div>
                    <div class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['returns'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Net Sales Activity</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['net_activity'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Payments Received</div>
                    <div class="fw-bold fs-5 text-success">Rs. {{ number_format($summary['receipts'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean mb-4 overflow-hidden">
            <div class="p-3 border-bottom">
                <div class="fw-bold">Company-wise Sales</div>
                <div class="small text-secondary">Historical company snapshots are used so old sales stay with the correct
                    battery company.</div>
            </div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th class="text-end">Sold Qty</th>
                            <th class="text-end">Returned Qty</th>
                            <th class="text-end">Net Qty</th>
                            <th class="text-end">Sales Value</th>
                            <th class="text-end">Return Value</th>
                            <th class="text-end">Net Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companySummary as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['company_name'] }}</td>
                                <td class="text-end">{{ number_format($row['sold_qty']) }}</td>
                                <td class="text-end text-danger">{{ number_format($row['returned_qty']) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($row['net_qty']) }}</td>
                                <td class="text-end">Rs. {{ number_format($row['sales_value'], 0) }}</td>
                                <td class="text-end text-danger">Rs. {{ number_format($row['return_value'], 0) }}</td>
                                <td class="text-end fw-semibold">Rs. {{ number_format($row['net_value'], 0) }}</td>
                            </tr>
                        @empty<tr>
                                <td colspan="7">
                                    <x-empty-state title="No company sales in this period." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-6">
                <div class="card-clean overflow-hidden h-100">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">Customer-wise Sales</div>
                        <div class="small text-secondary">Top customers for the selected period.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th class="text-end">Invoices</th>
                                    <th class="text-end">Net Sales</th>
                                    <th class="text-end">Payments</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customerSummary->take(15) as $row)
                                    <tr>
                                        <td>{{ $row['customer']?->business_name ?: ($row['customer']?->name ?: 'Deleted Customer') }}
                                        </td>
                                        <td class="text-end">{{ $row['invoice_count'] }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['net_sales'], 0) }}</td>
                                        <td class="text-end text-success">Rs. {{ number_format($row['receipts'], 0) }}
                                        </td>
                                    </tr>
                                @empty<tr>
                                        <td colspan="4">
                                            <x-empty-state title="No customer activity." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card-clean overflow-hidden h-100">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">Battery Model-wise Sales</div>
                        <div class="small text-secondary">Top battery models after returns.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Battery</th>
                                    <th class="text-end">Sold</th>
                                    <th class="text-end">Returned</th>
                                    <th class="text-end">Net Qty</th>
                                    <th class="text-end">Net Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($productSummary->take(15) as $row)
                                    <tr>
                                        <td>{{ $row['company_name'] }} {{ $row['model_name'] }}</td>
                                        <td class="text-end">{{ $row['sold_qty'] }}</td>
                                        <td class="text-end text-danger">{{ $row['returned_qty'] }}</td>
                                        <td class="text-end fw-semibold">{{ $row['net_qty'] }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['net_value'], 0) }}</td>
                                    </tr>
                                @empty<tr>
                                        <td colspan="5">
                                            <x-empty-state title="No battery sales." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-clean p-3 mb-4">
            <div class="fw-bold mb-2">Invoice Type Breakdown</div>
            <div class="row g-3">
                <div class="col-4">
                    <div class="small text-secondary">Cash</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['cash_invoice_value'], 0) }}</div>
                </div>
                <div class="col-4">
                    <div class="small text-secondary">Credit</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['credit_invoice_value'], 0) }}</div>
                </div>
                <div class="col-4">
                    <div class="small text-secondary">Bank</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['bank_invoice_value'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Sales Invoices</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Invoice</th>
                            <th>Buyer</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $sale)
                            <tr>
                                <td>{{ $sale->invoice_date?->format('d M Y') }}</td>
                                <td><a href="{{ route('sales.show', $sale) }}"
                                        class="fw-semibold">{{ $sale->invoice_number }}</a></td>
                                <td>{{ $sale->customer_display_name }}</td>
                                <td>{{ ucfirst($sale->initial_payment_method) }}</td>
                                <td><x-status-badge :status="$sale->payment_display_status" /></td>
                                <td class="text-end">Rs. {{ number_format((float) $sale->total_amount, 0) }}</td>
                                <td class="text-end text-success">Rs. {{ number_format((float) $sale->paid_amount, 0) }}
                                </td>
                                <td class="text-end">
                                    @if($sale->supplier_id)
                                        &mdash;
                                    @else
                                        <span @class(['text-danger' => $sale->collectible_balance > 0])>Rs. {{ number_format($sale->collectible_balance, 0) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty<tr>
                                <td colspan="8">
                                    <x-empty-state title="No sales found in this period." :filtered="!$isPrint && (bool) $appliedFilters" :paginator="$sales" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($sales, 'hasPages') && $sales->hasPages())
                <div class="p-3 no-print">{{ $sales->links() }}</div>
            @endif
        </div>
        @include('reports._print_footer')
    </div>
    @if (request()->boolean('print'))
        @push('scripts')
            <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                window.addEventListener('DOMContentLoaded', () => {
                    window.print();
                });
            </script>
        @endpush
    @endif
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
@endpush
