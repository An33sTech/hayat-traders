@extends('layouts.app')
@section('title', 'Scrap Report')
@section('page_heading', 'Scrap Report')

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
        $scrapFilters = [
            'Customer' => request()->filled('customer_id') ? ($selectedCustomer?->business_name ?: $selectedCustomer?->name ?: 'Customer #' . request()->integer('customer_id')) : null,
            'Supplier' => request()->filled('supplier_id') ? ($selectedSupplier?->business_name ?: $selectedSupplier?->name ?: 'Supplier #' . request()->integer('supplier_id')) : null,
            'Transaction type' => request()->filled('transaction_type') ? request()->string('transaction_type')->headline() : null,
        ];
        $appliedFilters = array_filter(['Date range' => \App\Support\AppliedFilters::reportPeriod($from, $to)] + $scrapFilters);
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Scrap Report</h1>
                <div class="page-subtitle">Scrap activity from {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}.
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
                <div class="col-md-4 col-lg-2"><label for="reportCustomer_search" class="form-label">Customer</label><x-remote-select id="reportCustomer" name="customer_id"
                        :url="route('lookups.customers')" placeholder="All customers / search..." :value="request('customer_id')" :text="$selectedCustomer
                            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                            : ''" />
                </div>
                <div class="col-md-4 col-lg-2"><label for="reportSupplier_search" class="form-label">Supplier</label><x-remote-select id="reportSupplier" name="supplier_id"
                        :url="route('lookups.suppliers')" placeholder="All suppliers / search..." :value="request('supplier_id')" :text="$selectedSupplier
                            ? ($selectedSupplier->business_name ?: $selectedSupplier->name) .
                                ($selectedSupplier->mobile ? ' · ' . $selectedSupplier->mobile : '')
                            : ''" />
                </div>
                <div class="col-md-4 col-lg-2"><label for="reportTransactionType" class="form-label">Transaction Type</label><select
                        id="reportTransactionType" name="transaction_type" class="form-select">
                        <option value="">All Types</option>
                        @foreach ($transactionTypes as $type)
                            <option value="{{ $type }}" @selected(request('transaction_type') === $type)>
                                {{ str($type)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button></div>
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Scrap & Old Battery Audit Report',
            'subtitle' => 'Scrap in/out weight (KG), valuation, exchange credits & warehouse closing scrap stock',
            'period' => $from->format('d M Y') . ' — ' . $to->format('d M Y'),
            'type' => 'Scrap Audit',
            'scope' => $scrapFilters,
        ])

        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Scrap In</div>
                    <div class="fw-bold fs-5 text-success">{{ number_format($summary['in_kg'], 3) }} KG</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Scrap Out</div>
                    <div class="fw-bold fs-5 text-danger">{{ number_format($summary['out_kg'], 3) }} KG</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Closing Stock</div>
                    <div class="fw-bold fs-5">{{ number_format($summary['closing_kg'], 3) }} KG</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Purchased Value</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['purchase_value'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Sold Value</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['sale_value'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="small text-secondary">Exchange Credit</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['exchange_value'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Scrap Transactions</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Party</th>
                            <th class="text-end">Weight</th>
                            <th class="text-end">Rate/KG</th>
                            <th class="text-end">Amount</th>
                            <th>Payment</th>
                            <th class="text-end">Stock After</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td>{{ $tx->transaction_date?->format('d M Y') }}</td>
                                <td>{{ $tx->transaction_number }}@if ($tx->reversalOf)
                                        <div class="small text-secondary">Reverses
                                            {{ $tx->reversalOf->transaction_number }}</div>
                                    @endif
                                </td>
                                <td>{{ str($tx->transaction_type)->replace('_', ' ')->title() }}</td>
                                <td>{{ ucfirst($tx->status) }}</td>
                                <td>
                                    @if ($tx->customer)
                                        {{ $tx->customer->business_name ?: $tx->customer->name }} (Customer)
                                    @elseif($tx->supplier)
                                        {{ $tx->supplier->business_name ?: $tx->supplier->name }} (Supplier)
                                    @elseif($tx->guest_name !== null)
                                        {{ $tx->guest_name === 'Walk-in Customer' ? $tx->guest_name : $tx->guest_name . ' (Walk-in)' }}
                                    @elseif($tx->sale)
                                        {{ $tx->sale->invoice_number }}@else-
                                    @endif
                                </td>
                                <td class="text-end">{{ number_format((float) $tx->weight_kg, 3) }} KG</td>
                                <td class="text-end">
                                    Rs. {{ rtrim(rtrim(number_format($tx->rate_per_kg, 2), '0'), '.') }}
                                </td>
                                <td class="text-end">
                                    Rs. {{ number_format($tx->total_amount, 0) }}
                                </td>
                                <td>{{ ucfirst($tx->payment_method) }}</td>
                                <td class="text-end fw-semibold">{{ number_format((float) $tx->stock_after_kg, 3) }} KG
                                </td>
                            </tr>@empty<tr>
                                    <td colspan="10">
                                        <x-empty-state title="No scrap transactions found in this period." :filtered="!$isPrint && (bool) $appliedFilters" :paginator="$transactions" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($transactions, 'hasPages') && $transactions->hasPages())
                    <div class="p-3 no-print">{{ $transactions->links() }}</div>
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
