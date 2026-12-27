@extends('layouts.app')
@section('title', 'Accounts Report')
@section('page_heading', 'Accounts Report')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }
    </style>
@endpush

@section('content')
    @php
        $appliedFilters = [
            'Balances as of' => $asOf->isToday() ? null : $asOf->format('d M Y'),
            'Payment dates' => $access['payments'] ? \App\Support\AppliedFilters::reportPeriod($from, $to) : null,
        ];
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Accounts Report</h1>
                <div class="page-subtitle">Balances as of {{ $asOf->format('d M Y') }} and cash/bank account movements from
                    {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}.</div>
            </div>
            <div class="d-flex gap-2 no-print"><a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                        class="bi bi-arrow-left me-1"></i> Reports</a><button type="button" class="btn btn-outline-secondary"
                    data-csp-print><i class="bi bi-printer me-1"></i> Print</button></div>
        </div>

        <form method="GET" class="card-clean p-3 mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2"><label for="reportFrom" class="form-label">Payments From</label><input id="reportFrom" type="date"
                        name="from" class="form-control" value="{{ $from->toDateString() }}"
                        max="{{ today()->toDateString() }}"></div>
                <div class="col-sm-6 col-lg-2"><label for="reportTo" class="form-label">Payments To</label><input id="reportTo" type="date"
                        name="to" class="form-control" value="{{ $to->toDateString() }}"
                        max="{{ today()->toDateString() }}"></div>
                <div class="col-sm-6 col-lg-2"><label for="reportAsOf" class="form-label">Balances As Of</label><input id="reportAsOf" type="date"
                        name="as_of" class="form-control" value="{{ $asOf->toDateString() }}"
                        max="{{ today()->toDateString() }}"></div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button></div>
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Accounts & Financial Ledger Position Report',
            'subtitle' => 'Customer receivables, supplier payables, credit balances & cash flow settlements',
            'type' => 'Financial Position',
            'scope' => [
                'Balances as of' => $asOf->format('d M Y'),
                'Payment dates' => $access['payments'] ? $from->format('d M Y') . ' — ' . $to->format('d M Y') : null,
            ],
        ])


        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                @if ($access['customers'])
                    <div class="col-6 col-xl-3">
                        <div class="small text-secondary">Customer Outstanding</div>
                        <div class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['customer_receivable'], 0) }}
                        </div>
                        <div class="small text-secondary">Customers have to pay us</div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="small text-secondary">Customer Credit</div>
                        <div class="fw-bold fs-5">Rs. {{ number_format($summary['customer_credit'], 0) }}</div>
                        <div class="small text-secondary">We owe / customer has credit</div>
                    </div>
                @endif
                @if ($access['suppliers'])
                    <div class="col-6 col-xl-3">
                        <div class="small text-secondary">Supplier To Pay</div>
                        <div class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['supplier_payable'], 0) }}
                        </div>
                        <div class="small text-secondary">We have to pay suppliers</div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="small text-secondary">Supplier Owes Us</div>
                        <div class="fw-bold fs-5">Rs. {{ number_format($summary['supplier_receivable'], 0) }}</div>
                    </div>
                @endif
            </div>
        </div>

        @if ($access['payments'])
            <div class="card-clean p-3 mb-4">
                <div class="row g-3 align-items-center">
                    @if ($access['customers'])
                        <div class="col-6 col-xl-3">
                            <div class="small text-secondary">Customer Payments Received</div>
                            <div class="fw-bold fs-5 text-success">Rs.
                                {{ number_format($summary['customer_receipts'], 0) }}</div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="small text-secondary">Customer Credit Paid Back</div>
                            <div class="fw-bold fs-5 text-danger">Rs.
                                {{ number_format($summary['customer_credit_settlements'], 0) }}</div>
                        </div>
                    @endif
                    @if ($access['suppliers'])
                        <div class="col-6 col-xl-3">
                            <div class="small text-secondary">Supplier Payments Made</div>
                            <div class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['supplier_payments'], 0) }}
                            </div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="small text-secondary">Supplier Receivable Received</div>
                            <div class="fw-bold fs-5 text-success">Rs.
                                {{ number_format($summary['supplier_receivable_settlements'], 0) }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="row g-4">
            @if ($access['customers'])
                <div class="col-xl-6">
                    <div class="card-clean overflow-hidden">
                        <div class="p-3 border-bottom">
                            <div class="fw-bold">Customer Balances</div>
                            <div class="small text-secondary">Positive amount = customer has to pay Hayat Traders. Negative
                                amount = customer credit.</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Mobile</th>
                                        <th class="text-end">Balance</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customerRows as $row)
                                        @php
                                            $party = $row['party'];
                                        @endphp<tr>
                                            <td><a href="{{ route('customers.show', $party) }}"
                                                    class="fw-semibold">{{ $party->business_name ?: $party->name }}</a>
                                            </td>
                                            <td>{{ $party->mobile ?: '-' }}</td>
                                            <td
                                                class="text-end {{ $row['balance'] > 0 ? 'text-danger' : ($row['balance'] < 0 ? 'text-success' : '') }}">
                                                Rs. {{ number_format(abs($row['balance']), 0) }}</td>
                                            <td>{{ $row['balance'] > 0 ? 'Outstanding' : ($row['balance'] < 0 ? 'Customer Credit' : 'Settled') }}
                                            </td>
                                    </tr>@empty<tr>
                                            <td colspan="4">
                                                <x-empty-state title="No customer balances for this date." :paginator="$customerRows" />
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3 border-top no-print">{{ $customerRows->links() }}</div>
                    </div>
                </div>
            @endif
            @if ($access['suppliers'])
                <div class="col-xl-6">
                    <div class="card-clean overflow-hidden">
                        <div class="p-3 border-bottom">
                            <div class="fw-bold">Supplier Balances</div>
                            <div class="small text-secondary">Positive amount = Hayat Traders has to pay. Negative amount =
                                supplier owes Hayat Traders.</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Supplier</th>
                                        <th>Mobile</th>
                                        <th class="text-end">Balance</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($supplierRows as $row)
                                        @php
                                            $party = $row['party'];
                                        @endphp<tr>
                                            <td><a href="{{ route('suppliers.show', $party) }}"
                                                    class="fw-semibold">{{ $party->business_name ?: $party->name }}</a>
                                            </td>
                                            <td>{{ $party->mobile ?: '-' }}</td>
                                            <td
                                                class="text-end {{ $row['balance'] > 0 ? 'text-danger' : ($row['balance'] < 0 ? 'text-success' : '') }}">
                                                Rs. {{ number_format(abs($row['balance']), 0) }}</td>
                                            <td>{{ $row['balance'] > 0 ? 'To Pay' : ($row['balance'] < 0 ? 'Supplier Owes Us' : 'Settled') }}
                                            </td>
                                    </tr>@empty<tr>
                                            <td colspan="4">
                                                <x-empty-state title="No supplier balances for this date." :paginator="$supplierRows" />
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3 border-top no-print">{{ $supplierRows->links() }}</div>
                    </div>
                </div>
            @endif
        </div>
        @include('reports._print_footer')
    </div>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
@endpush
