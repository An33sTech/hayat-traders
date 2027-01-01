@extends('layouts.app')
@section('title', 'Battery Purchases')
@section('page_heading', 'Battery Purchases')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $selectedCompany?->name ?? 'Company #' . request()->integer('company_id')],
            'supplier_id' => ['Supplier', $selectedSupplier?->business_name ?: $selectedSupplier?->name ?: 'Supplier #' . request()->integer('supplier_id')],
            'source' => ['Source', ['supplier' => 'Supplier', 'company' => 'Company (all)', 'company_receipt' => 'Company Stock Receipt', 'legacy_company' => 'Company Purchase Bill']],
            'billing' => ['Receipt billing', ['unbilled' => 'Unbilled Receipts']],
            'payment_status' => ['Payment status', ['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid']],
            'status' => ['Status', ['active' => 'Active', 'cancelled' => 'Cancelled']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <x-record-header title="Battery Purchases">
        <x-slot:actions>
            @if (auth()->user()->hasPermission('purchases.create'))
                <a href="{{ route('purchases.create', ['source' => request('source')]) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Battery Purchase
                </a>
            @endif
        </x-slot:actions>
    </x-record-header>

    <div class="card-clean shadow-sm">
        {{-- Responsive Filter Toolbar --}}
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_search" name="search"
                            value="{{ request('search') }}" placeholder="Purchase #, invoice #, supplier...">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_company_id_search">Company</label>
                    <x-remote-select id="filter_company_id" name="company_id" :url="route('lookups.companies')"
                        placeholder="Filter company..." :value="request('company_id')" :text="$selectedCompany?->name ?? ''" />
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_supplier_id_search">Supplier</label>
                    <x-remote-select id="filter_supplier_id" name="supplier_id" :url="route('lookups.suppliers')"
                        placeholder="Filter supplier..." :value="request('supplier_id')" :text="$selectedSupplier?->business_name ?: ($selectedSupplier?->name ?? '')" />
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_source">Source</label>
                    <select class="form-select" id="filter_source" name="source">
                        <option value="">All Sources</option>
                        @foreach (['supplier' => 'Supplier', 'company' => 'Company (all)', 'company_receipt' => 'Company Stock Receipt', 'legacy_company' => 'Company Purchase Bill'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('source') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_billing">Receipt Billing</label>
                    <select class="form-select" id="filter_billing" name="billing">
                        <option value="">All Documents</option>
                        <option value="unbilled" @selected(request('billing') === 'unbilled')>Unbilled Receipts</option>
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_payment_status">Payment status</label>
                    <select class="form-select" id="filter_payment_status" name="payment_status">
                        <option value="">All Payments</option>
                        @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_from">From date</label>
                    <input type="date" class="form-control" id="filter_from" name="from" value="{{ request('from') }}"
                        title="From Date" placeholder="From">
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_to">To date</label>
                    <input type="date" class="form-control" id="filter_to" name="to" value="{{ request('to') }}"
                        title="To Date" placeholder="To">
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Apply filters
                    </button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <form method="POST" action="{{ route('purchases.print-multiple') }}" data-bulk-print data-print-limit="{{ \App\Services\PrintLimits::DOCUMENTS }}"
            data-print-total="{{ $purchases->total() }}">
            @csrf
            <input type="hidden" name="search" value="{{ request('search') }}">
            <input type="hidden" name="supplier_id" value="{{ request('supplier_id') }}">
            <input type="hidden" name="company_id" value="{{ request('company_id') }}">
            <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
            <input type="hidden" name="billing" value="{{ request('billing') }}">
            <input type="hidden" name="source" value="{{ request('source') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">

            <x-scroll-table label="Battery purchases">
                <table class="table table-clean align-middle">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" data-bulk-all
                                    aria-label="Select all records on this page" class="form-check-input"></th>
                            <th class="record-reference">Purchase #</th>
                            <th>Purchased From</th>
                            <th>Date</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Returned</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Still Due</th>
                            <th class="d-none d-md-table-cell">Status</th>
                            <th class="record-actions text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $purchase)
                            @php
                                $purchaseStatus = match (true) {
                                    $purchase->status === 'cancelled' => 'cancelled',
                                    $purchase->isCompanyReceipt() => $purchase->postedInvoice ? 'invoiced' : 'unbilled',
                                    default => $purchase->payment_status,
                                };
                            @endphp
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_purchases[]" value="{{ $purchase->id }}"
                                        data-bulk-item aria-label="Select purchase {{ $purchase->purchase_number }}"
                                        class="form-check-input">
                                </td>
                                <td class="record-reference">
                                    <a class="fw-bold text-dark text-decoration-none"
                                        href="{{ route('purchases.show', $purchase) }}">
                                        {{ $purchase->purchase_number }}
                                    </a>
                                    <div class="small text-secondary">
                                        {{ $purchase->isCompanyReceipt() ? 'Stock Receipt' : ($purchase->supplier_invoice_number ?: 'Purchase Bill') }}
                                    </div>
                                    <div class="d-md-none mt-1"><x-status-badge :status="$purchaseStatus" /></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $purchase->counterparty?->name }}</div>
                                </td>
                                <td>
                                    <div>{{ $purchase->purchase_date?->format('d M Y') }}</div>
                                    <div class="small text-muted">{{ $purchase->created_at->format('h:i A') }}</div>
                                </td>
                                @if ($purchase->isCompanyReceipt())
                                    <td colspan="4" class="text-end text-secondary">Stock receipt</td>
                                @else
                                <td class="text-end fw-semibold">Rs.
                                    {{ number_format((float) $purchase->total_amount, 0) }}
                                </td>
                                <td class="text-end text-secondary">
                                    {{ (float) $purchase->returned_amount > 0 ? 'Rs. ' . number_format((float) $purchase->returned_amount, 0) : '—' }}
                                </td>
                                <td class="text-end text-success fw-medium">Rs.
                                    {{ number_format((float) $purchase->paid_amount, 0) }}
                                </td>
                                <td class="text-end fw-bold {{ (float) $purchase->balance_due > 0 ? 'text-danger' : '' }}">
                                    Rs. {{ number_format((float) $purchase->balance_due, 0) }}
                                </td>
                                @endif
                                <td class="d-none d-md-table-cell">
                                    <x-status-badge :status="$purchaseStatus" />
                                </td>
                                <td class="record-actions text-end">
                                    <x-record-menu :label="'Actions for purchase ' . $purchase->purchase_number"
                                        :view-url="route('purchases.show', $purchase)"
                                        :edit-url="$purchase->status === 'active' && !$purchase->postedInvoice && auth()->user()->hasPermission('purchases.update') ? route('purchases.edit', $purchase) : null"
                                        :print-url="route('purchases.print', $purchase)">
                                        @if ($purchase->status === 'active' && $purchase->stocked_returnable_items_exists && auth()->user()->hasPermission('purchases.return'))
                                            <li><a class="dropdown-item" href="{{ route('purchases.returns.create', $purchase) }}">
                                                <i class="bi bi-arrow-return-left me-2" aria-hidden="true"></i>Record Purchase Return
                                            </a></li>
                                        @endif
                                    </x-record-menu>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <x-empty-state title="No purchases found" icon="bi-bag-check"
                                        :action-url="auth()->user()->hasPermission('purchases.create') ? route('purchases.create', ['source' => request('source')]) : null" action-label="New Battery Purchase" :filtered="(bool) $appliedFilters" :paginator="$purchases" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-scroll-table>

            {{-- Batch Actions Bar --}}
            <div class="p-3 border-top bg-light-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="action" value="selected" data-print-selected
                        data-submit-label="Preparing documents…" disabled class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-printer me-1"></i> Print Selected (<span data-selected-count>0</span>)
                    </button>
                    <button type="submit" name="action" value="filtered" data-print-filtered
                        data-submit-label="Preparing documents…" @disabled($purchases->total() === 0 || $purchases->total() > \App\Services\PrintLimits::DOCUMENTS)
                        class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-collection me-1"></i> Print All Filtered ({{ $purchases->total() }})
                    </button>
                    @if ($purchases->total() > \App\Services\PrintLimits::DOCUMENTS)
                        <span class="small text-secondary align-self-center">Narrow filters to {{ \App\Services\PrintLimits::DOCUMENTS }} records or fewer to print all.</span>
                    @endif
                </div>
                @if ($purchases->hasPages())
                    <div>{{ $purchases->links() }}</div>
                @endif
            </div>
        </form>
    </div>

@endsection
