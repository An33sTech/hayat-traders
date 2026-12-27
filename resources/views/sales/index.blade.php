@extends('layouts.app')
@section('title', 'Sales Invoices')
@section('page_heading', 'Sales Invoices')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'vehicle_number' => 'Vehicle number',
            'customer_id' => ['Customer', $selectedCustomer?->business_name ?: $selectedCustomer?->name ?: 'Customer #' . request()->integer('customer_id')],
            'payment_status' => ['Payment status', ['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid']],
            'status' => ['Status', ['active' => 'Active', 'cancelled' => 'Cancelled']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <x-record-header title="Sales Invoices">
        <x-slot:actions>
            @if (auth()->user()->hasPermission('sales.create'))
                <a href="{{ route('sales.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Sales Invoice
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
                            value="{{ request('search') }}" placeholder="Invoice #, customer, mobile, battery...">
                    </div>
                </div>
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_vehicle_number">Vehicle number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-truck"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_vehicle_number" name="vehicle_number"
                            value="{{ request('vehicle_number') }}" placeholder="Search by vehicle number"
                            aria-label="Search by vehicle number" maxlength="255">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_customer_id_search">Customer</label>
                    <x-remote-select id="filter_customer_id" name="customer_id" :url="route('lookups.customers')" placeholder="Filter customer..." :value="request('customer_id')"
                        :text="$selectedCustomer
                            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                            : ''" />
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
                    <input type="date" class="form-control" id="filter_to" name="to" value="{{ request('to') }}" title="To Date"
                        placeholder="To">
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Apply filters
                    </button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <form method="POST" action="{{ route('sales.print-multiple') }}" data-bulk-print data-print-limit="{{ \App\Services\PrintLimits::DOCUMENTS }}" data-print-total="{{ $sales->total() }}">
            @csrf
            <input type="hidden" name="search" value="{{ request('search') }}">
            <input type="hidden" name="vehicle_number" value="{{ request('vehicle_number') }}">
            <input type="hidden" name="customer_id" value="{{ request('customer_id') }}">
            <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">

            <x-scroll-table label="Sales invoices">
                <table class="table table-clean align-middle">
                    <thead>
                        <tr>
                            @if(auth()->user()->hasPermission('sales.print'))<th style="width: 40px;"><input type="checkbox" data-bulk-all aria-label="Select all records on this page" class="form-check-input"></th>@endif
                            <th class="record-reference">Invoice</th>
                            <th>Buyer</th>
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
                        @forelse($sales as $sale)
                            @php($saleStatus = $sale->payment_display_status)
                            <tr>
                                @if(auth()->user()->hasPermission('sales.print'))<td>
                                    <input type="checkbox" name="selected_sales[]" value="{{ $sale->id }}"
                                        data-bulk-item aria-label="Select invoice {{ $sale->invoice_number }}" class="form-check-input">
                                </td>@endif
                                <td class="record-reference">
                                    <a class="fw-bold text-dark text-decoration-none"
                                        href="{{ route('sales.show', $sale) }}">
                                        {{ $sale->invoice_number }}
                                    </a>
                                    <div class="small text-secondary text-capitalize">{{ $sale->initial_payment_method }}
                                    </div>
                                    <div class="d-md-none mt-1"><x-status-badge :status="$saleStatus" /></div>
                                </td>
                                <td>
                                    @if ($sale->supplier_id)
                                        <span class="fw-semibold">{{ $sale->customer_display_name }}</span>
                                    @elseif ($sale->customer)
                                        <div class="fw-semibold text-dark">
                                            {{ $sale->customer->business_name ?: $sale->customer->name }}</div>
                                        @if ($sale->customer->mobile)
                                            <div class="small text-secondary">{{ $sale->customer->mobile }}</div>
                                        @endif
                                    @else
                                        <span class="fw-semibold">{{ $sale->guest_name }}</span>
                                        <span class="badge badge-soft-neutral ms-1">Walk-in Guest</span>
                                        @if ($sale->guest_mobile)
                                            <div class="small text-secondary">{{ $sale->guest_mobile }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $sale->invoice_date?->format('d M Y') }}</div>
                                    <div class="small text-muted">{{ $sale->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="text-end fw-semibold">Rs. {{ number_format((float) $sale->total_amount, 0) }}
                                </td>
                                <td class="text-end text-secondary">
                                    {{ (float) $sale->returned_amount > 0 ? 'Rs. ' . number_format((float) $sale->returned_amount, 0) : '—' }}
                                </td>
                                <td class="text-end text-success fw-medium">Rs.
                                    {{ number_format((float) $sale->paid_amount, 0) }}</td>
                                <td
                                    class="text-end fw-bold {{ (float) $sale->collectible_balance > 0 ? 'text-danger' : '' }}">
                                    @if($sale->supplier_id)
                                        &mdash;
                                    @else
                                        Rs. {{ number_format((float) $sale->collectible_balance, 0) }}
                                    @endif
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <x-status-badge :status="$saleStatus" />
                                </td>
                                <td class="record-actions text-end">
                                    <x-record-menu :label="'Actions for invoice ' . $sale->invoice_number"
                                        :view-url="route('sales.show', $sale)"
                                        :edit-url="$sale->status === 'active' && auth()->user()->hasPermission('sales.update') ? route('sales.edit', $sale) : null"
                                        :print-url="auth()->user()->hasPermission('sales.print') ? route('sales.print', $sale) : null">
                                        @if ($sale->status === 'active')
                                            @if ($sale->customer && $sale->collectible_balance > 0 && auth()->user()->hasPermission('payments.receive') && auth()->user()->hasPermission('customers.view'))
                                                <li><a class="dropdown-item" href="{{ route('customer-receipts.create', ['customer_id' => $sale->customer_id, 'sale_id' => $sale->id]) }}">
                                                    <i class="bi bi-wallet2 me-2" aria-hidden="true"></i>Receive Payment
                                                </a></li>
                                            @endif
                                            @if ($sale->returnable_items_exists && auth()->user()->hasPermission('sales.return'))
                                                <li><a class="dropdown-item" href="{{ route('sales.returns.create', $sale) }}">
                                                    <i class="bi bi-arrow-return-left me-2" aria-hidden="true"></i>Record Sales Return
                                                </a></li>
                                            @endif
                                        @endif
                                    </x-record-menu>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('sales.print') ? 10 : 9 }}">
                                    <x-empty-state title="No sales invoices found" icon="bi-receipt" :action-url="auth()->user()->hasPermission('sales.create') ? route('sales.create') : null" action-label="New Sales Invoice" :filtered="(bool) $appliedFilters" :paginator="$sales" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-scroll-table>

            {{-- Batch Actions Bar (Cleanly placed outside table-responsive) --}}
            <div class="p-3 border-top bg-light-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
                @if(auth()->user()->hasPermission('sales.print'))
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="action" value="selected" data-print-selected data-submit-label="Preparing documents…" disabled class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-printer me-1"></i> Print Selected (<span data-selected-count>0</span>)
                    </button>
                    <button type="submit" name="action" value="filtered" data-print-filtered data-submit-label="Preparing documents…" @disabled($sales->total() === 0 || $sales->total() > \App\Services\PrintLimits::DOCUMENTS) class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-collection me-1"></i> Print All Filtered ({{ $sales->total() }})
                    </button>
                    @if ($sales->total() > \App\Services\PrintLimits::DOCUMENTS)
                        <span class="small text-secondary align-self-center">Narrow filters to {{ \App\Services\PrintLimits::DOCUMENTS }} records or fewer to print all.</span>
                    @endif
                </div>
                @endif
                @if ($sales->hasPages())
                    <div>{{ $sales->links() }}</div>
                @endif
            </div>
        </form>
    </div>
@endsection
