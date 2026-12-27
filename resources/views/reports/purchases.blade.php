@extends('layouts.app')
@section('title', 'Purchase Report')
@section('page_heading', 'Purchase Report')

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
        $purchaseFilters = [
            'Battery company' => $companyId ? ($selectedCompany?->name ?? 'Company #' . $companyId) : null,
            'Payment status' => $paymentStatus ? ucfirst($paymentStatus) : null,
            'Purchase type' => $paymentMethod ? ucfirst($paymentMethod) : null,
        ];
        $appliedFilters = array_filter(['Date range' => \App\Support\AppliedFilters::reportPeriod($from, $to)] + $purchaseFilters);
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Purchase Report</h1>
                <div class="page-subtitle">Purchase activity from {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}.
                </div>
            </div>
            <div class="d-flex gap-2 no-print"><a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                        class="bi bi-arrow-left me-1"></i> Reports</a>
                @if (request()->boolean('print'))
                    <button type="button" class="btn btn-outline-secondary" data-csp-print><i
                        class="bi bi-printer me-1"></i> Print</button>@else<a
                        href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank"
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
                <div class="col-md-4 col-lg-3"><label for="reportCompany_search" class="form-label">Battery Company</label><x-remote-select
                        id="reportCompany" name="company_id" :url="route('lookups.companies')" placeholder="All companies / search..." :value="request('company_id')"
                        :text="$selectedCompany?->name ?? ''" /></div>
                <div class="col-md-4 col-lg-2"><label for="reportPaymentStatus" class="form-label">Payment Status</label><select id="reportPaymentStatus" name="payment_status"
                        class="form-select">
                        <option value="">All</option>
                        @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-2"><label for="reportPaymentMethod" class="form-label">Purchase Type</label><select id="reportPaymentMethod" name="payment_method"
                        class="form-select">
                        <option value="">All</option>
                        @foreach (['cash' => 'Cash', 'credit' => 'Credit', 'bank' => 'Bank'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button></div>
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Purchase & Procurement Report',
            'subtitle' => 'Company battery stock intake, returns, company payments & split',
            'period' => $from->format('d M Y') . ' — ' . $to->format('d M Y'),
            'type' => 'Procurement Audit',
            'scope' => $purchaseFilters,
        ])


        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Purchases</div>
                    <div class="fw-bold fs-5">{{ number_format($summary['purchase_count']) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Purchase Value</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['purchase_value'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Purchase Returns</div>
                    <div class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['returns'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Net Purchase Activity</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['net_activity'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Company Payments</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['payments'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Payment Split</div>
                    <div class="small fw-semibold">Cash: Rs. {{ number_format($summary['cash_payments'], 0) }}</div>
                    <div class="small fw-semibold">Bank: Rs. {{ number_format($summary['bank_payments'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean mb-4 overflow-hidden">
            <div class="p-3 border-bottom">
                <div class="fw-bold">Company-wise Purchases</div>
                <div class="small text-secondary">Based on historical company snapshots saved with purchase items.</div>
            </div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th class="text-end">Purchased Qty</th>
                            <th class="text-end">Returned Qty</th>
                            <th class="text-end">Net Qty</th>
                            <th class="text-end">Purchase Value</th>
                            <th class="text-end">Return Value</th>
                            <th class="text-end">Net Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companySummary as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['company_name'] }}</td>
                                <td class="text-end">{{ number_format($row['purchased_qty']) }}</td>
                                <td class="text-end text-danger">{{ number_format($row['returned_qty']) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($row['net_qty']) }}</td>
                                <td class="text-end">Rs. {{ number_format($row['purchase_value'], 0) }}</td>
                                <td class="text-end text-danger">Rs. {{ number_format($row['return_value'], 0) }}</td>
                                <td class="text-end fw-semibold">Rs. {{ number_format($row['net_value'], 0) }}</td>
                        </tr>@empty<tr>
                                <td colspan="7">
                                    <x-empty-state title="No company purchases in this period." />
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
                        <div class="fw-bold">Company Account Activity</div>
                        <div class="small text-secondary">Battery-company purchases, returns and posted payments for the
                            selected period.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th class="text-end">Purchases</th>
                                    <th class="text-end">Net Value</th>
                                    <th class="text-end">Payments</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($companyAccountSummary->take(15) as $row)
                                    <tr>
                                        <td>{{ $row['company']?->name ?? 'Deleted Company' }}</td>
                                        <td class="text-end">{{ $row['purchase_count'] }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['net_purchases'], 0) }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['payments'], 0) }}</td>
                                </tr>@empty<tr>
                                        <td colspan="4">
                                            <x-empty-state title="No company account activity." />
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
                        <div class="fw-bold">Battery Model-wise Purchases</div>
                        <div class="small text-secondary">Top battery models after purchase returns.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Battery</th>
                                    <th class="text-end">Purchased</th>
                                    <th class="text-end">Returned</th>
                                    <th class="text-end">Net Qty</th>
                                    <th class="text-end">Net Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($productSummary->take(15) as $row)
                                    <tr>
                                        <td>{{ $row['company_name'] }} {{ $row['model_name'] }}</td>
                                        <td class="text-end">{{ $row['purchased_qty'] }}</td>
                                        <td class="text-end text-danger">{{ $row['returned_qty'] }}</td>
                                        <td class="text-end fw-semibold">{{ $row['net_qty'] }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['net_value'], 0) }}</td>
                                </tr>@empty<tr>
                                        <td colspan="5">
                                            <x-empty-state title="No battery purchases." />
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
            <div class="fw-bold mb-2">Purchase Type Breakdown</div>
            <div class="row g-3">
                <div class="col-4">
                    <div class="small text-secondary">Cash</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['cash_purchase_value'], 0) }}</div>
                </div>
                <div class="col-4">
                    <div class="small text-secondary">Credit</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['credit_purchase_value'], 0) }}</div>
                </div>
                <div class="col-4">
                    <div class="small text-secondary">Bank</div>
                    <div class="fw-bold">Rs. {{ number_format($summary['bank_purchase_value'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Purchases</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Purchase</th>
                            <th>Company</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $purchase)
                            <tr>
                                <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                                <td><a href="{{ route('purchases.show', $purchase) }}"
                                        class="fw-semibold">{{ $purchase->purchase_number }}</a></td>
                                <td>{{ $purchase->counterparty?->name ?? '—' }}</td>
                                <td>{{ ucfirst($purchase->initial_payment_method) }}</td>
                                <td><x-status-badge :status="$purchase->payment_status" /></td>
                                <td class="text-end">Rs. {{ number_format((float) $purchase->total_amount, 0) }}</td>
                                <td class="text-end">Rs. {{ number_format((float) $purchase->paid_amount, 0) }}</td>
                                <td class="text-end {{ (float) $purchase->balance_due > 0 ? 'text-danger' : '' }}">Rs.
                                    {{ number_format((float) $purchase->balance_due, 0) }}</td>
                        </tr>@empty<tr>
                                <td colspan="8">
                                    <x-empty-state title="No purchases found in this period." :filtered="!$isPrint && (bool) $appliedFilters" :paginator="$purchases" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($purchases, 'hasPages') && $purchases->hasPages())
                <div class="p-3 no-print">{{ $purchases->links() }}</div>
            @endif
        </div>
        @if ($companyInvoices->isNotEmpty() || (!$isPrint && $companyInvoices->hasPages()))
            <div class="card-clean overflow-hidden mt-4">
                <div class="p-3 border-bottom fw-bold">Company Invoices by Invoice Date</div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead><tr><th>Invoice Date</th><th>Invoice</th><th>Company</th><th>Status</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th></tr></thead>
                        <tbody>
                            @forelse ($companyInvoices as $invoice)
                                <tr>
                                    <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                                    <td><a href="{{ route('company-invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
                                    <td>{{ $invoice->company->name }}</td>
                                    <td><x-status-badge :status="$invoice->payment_status" /></td>
                                    <td class="text-end">Rs. {{ number_format((float) $invoice->total_amount) }}</td>
                                    <td class="text-end">Rs. {{ number_format($invoice->paid_amount) }}</td>
                                    <td class="text-end">Rs. {{ number_format($invoice->balance_due) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><x-empty-state title="No company invoices found in this period." :paginator="$companyInvoices" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($companyInvoices, 'hasPages') && $companyInvoices->hasPages())
                    <div class="p-3 no-print">{{ $companyInvoices->links() }}</div>
                @endif
            </div>
        @endif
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
