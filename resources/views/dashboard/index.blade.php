@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_heading', 'Dashboard')
@section('content')
    @php
        $user = auth()->user();
        $currency = 'Rs.';
    @endphp

    {{-- 1. TOP HEADER & REPORT SHORTCUTS --}}
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Warehouse Dashboard</h1>
            <div class="page-subtitle">Daily business overview for {{ now()->format('l, d F Y') }}.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($access['dailyReport'])
                <a href="{{ route('reports.daily') }}" class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i>
                    Today's Closing Report</a>
            @endif
            @if ($access['reports'])
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                        class="bi bi-bar-chart-line me-1"></i> Reports</a>
            @endif
            <span class="badge text-bg-success px-3 py-2 d-inline-flex align-items-center shadow-sm">
                <i class="bi bi-check-circle-fill me-1"></i> System Active
            </span>
        </div>
    </div>

    {{-- 2. TOP ROW: 5 QUICK ACTION BUTTONS --}}
    <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3 mb-4">
        @if ($user->hasPermission('sales.create'))
            <div class="col">
                <a class="quick-action-card primary-action h-100 w-100" href="{{ route('sales.create') }}">
                    <i class="bi bi-receipt-cutoff"></i>
                    <span><strong>New Sale</strong><small>Create customer invoice</small></span>
                </a>
            </div>
        @endif
        @if ($user->hasPermission('payments.receive') && $user->hasPermission('customers.view'))
            <div class="col">
                <a class="quick-action-card h-100 w-100" href="{{ route('customer-receipts.create') }}">
                    <i class="bi bi-wallet2 text-success"></i>
                    <span><strong>Receive Payment</strong><small>Customer receipt</small></span>
                </a>
            </div>
        @endif
        @if ($user->hasPermission('purchases.create'))
            <div class="col">
                <a class="quick-action-card h-100 w-100" href="{{ route('purchases.create') }}">
                    <i class="bi bi-bag-plus"></i>
                    <span><strong>New Purchase</strong><small>Battery purchase</small></span>
                </a>
            </div>
        @endif
        @if ($user->hasPermission('payments.make') && $user->hasPermission('suppliers.view'))
            <div class="col">
                <a class="quick-action-card h-100 w-100" href="{{ route('supplier-payments.create') }}">
                    <i class="bi bi-cash-stack text-danger"></i>
                    <span><strong>Supplier Payment</strong><small>Record payment</small></span>
                </a>
            </div>
        @endif
        @if ($user->hasPermission('customers.manage'))
            <div class="col">
                <a class="quick-action-card h-100 w-100" href="{{ route('customers.create') }}">
                    <i class="bi bi-person-plus"></i>
                    <span><strong>Add Customer</strong><small>Create customer account</small></span>
                </a>
            </div>
        @endif
    </div>

    {{-- 3. TODAY'S SNAPSHOT (CLASSIC 4-CARD ROW) --}}
    <div class="row g-3 mb-4">
        @if ($access['sales'])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('sales.index') }}" class="text-decoration-none">
                    <div class="card-clean p-3 h-100">
                        <div class="small text-secondary fw-semibold">Today's Sales</div>
                        <div class="fs-4 fw-bold text-success mt-1">{{ $currency }}
                            {{ number_format($todayStats['salesAmount'], 0) }}</div>
                        <div class="small text-muted mt-1">{{ $todayStats['salesCount'] }}
                            {{ Str::plural('invoice', $todayStats['salesCount']) }}</div>
                    </div>
                </a>
            </div>
        @endif

        @if ($access['sales'] || $access['customerPayments'])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('reports.daily') }}" class="text-decoration-none">
                    <div class="card-clean p-3 h-100">
                        <div class="small text-secondary fw-semibold">Today's Collection</div>
                        <div class="fs-4 fw-bold text-dark mt-1">{{ $currency }}
                            {{ number_format($todayStats['collectedAmount'], 0) }}</div>
                        <div class="small text-muted mt-1">Cash &amp; bank received today</div>
                    </div>
                </a>
            </div>
        @endif

        @if ($access['purchases'])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('purchases.index') }}" class="text-decoration-none">
                    <div class="card-clean p-3 h-100">
                        <div class="small text-secondary fw-semibold">Today's Purchases</div>
                        <div class="fs-4 fw-bold text-primary mt-1">{{ $currency }}
                            {{ number_format($todayStats['purchasesAmount'], 0) }}</div>
                        <div class="small text-muted mt-1">{{ $todayStats['purchasesCount'] }}
                            {{ Str::plural('bill', $todayStats['purchasesCount']) }}</div>
                    </div>
                </a>
            </div>
        @endif

        @if ($access['expenses'])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('expenses.index') }}" class="text-decoration-none">
                    <div class="card-clean p-3 h-100">
                        <div class="small text-secondary fw-semibold">Today's Expenses</div>
                        <div class="fs-4 fw-bold text-danger mt-1">{{ $currency }}
                            {{ number_format($todayStats['expensesAmount'], 0) }}</div>
                        <div class="small text-muted mt-1">{{ $todayStats['expensesCount'] }}
                            {{ Str::plural('expense', $todayStats['expensesCount']) }}</div>
                    </div>
                </a>
            </div>
        @endif
    </div>

    {{-- 4. ACCOUNT BALANCES & STOCK OVERVIEW --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="fw-bold">Account Balances</div>
                    <span class="small text-muted">Current ledger totals</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle mb-0">
                        <tbody>
                            @if ($access['customers'])
                                <tr>
                                    <td class="fw-semibold text-dark">Customers (To Collect)</td>
                                    <td class="text-end fw-bold text-danger">{{ $currency }}
                                        {{ number_format($balances['customersReceivable'], 0) }}</td>
                                    <td class="text-end" style="width: 110px;">
                                        <a href="{{ route('customers.index') }}"
                                            class="btn btn-sm btn-outline-secondary">View</a>
                                    </td>
                                </tr>
                            @endif
                            @if ($access['companies'])
                                <tr>
                                    <td class="fw-semibold text-dark">Battery Companies (To Pay)</td>
                                    <td class="text-end fw-bold text-danger">{{ $currency }}
                                        {{ number_format($balances['companiesPayable'], 0) }}</td>
                                    <td class="text-end">
                                        @if ($access['companyPayments'] && $user->hasPermission('payments.make'))
                                            <a href="{{ route('company-payments.create') }}"
                                                class="btn btn-sm btn-outline-primary">Pay</a>
                                        @else
                                            <a href="{{ route('companies.index') }}"
                                                class="btn btn-sm btn-outline-secondary">View</a>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @if ($access['suppliers'])
                                <tr>
                                    <td class="fw-semibold text-dark">Suppliers (To Pay)</td>
                                    <td class="text-end fw-bold text-danger">{{ $currency }}
                                        {{ number_format($balances['suppliersPayable'], 0) }}</td>
                                    <td class="text-end">
                                        @if ($access['supplierPayments'] && $user->hasPermission('payments.make'))
                                            <a href="{{ route('supplier-payments.create') }}"
                                                class="btn btn-sm btn-outline-primary">Pay</a>
                                        @else
                                            <a href="{{ route('suppliers.index') }}"
                                                class="btn btn-sm btn-outline-secondary">View</a>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @if ($access['scrappers'])
                                <tr>
                                    <td class="fw-semibold text-dark">Scrappers Balance</td>
                                    <td class="text-end fw-bold text-dark">{{ $currency }}
                                        {{ number_format(abs($balances['scrappersBalance']), 0) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('scrappers.index') }}"
                                            class="btn btn-sm btn-outline-secondary">View</a>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="fw-bold">Stock &amp; Claims</div>
                    <span class="small text-muted">Current inventory status</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle mb-0">
                        <tbody>
                            @if ($access['stock'])
                                <tr>
                                    <td class="fw-semibold text-dark">Battery Stock On Hand</td>
                                    <td class="text-end fw-bold text-success">
                                        {{ number_format($inventory['stockUnits'], 0) }} Units</td>
                                    <td class="text-end" style="width: 110px;">
                                        <a href="{{ route('stock.index') }}"
                                            class="btn btn-sm btn-outline-secondary">Stock</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-dark">Low Stock Models</td>
                                    <td
                                        class="text-end fw-bold {{ $inventory['lowStockCount'] > 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $inventory['lowStockCount'] }}
                                        {{ Str::plural('Model', $inventory['lowStockCount']) }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('stock.index') }}"
                                            class="btn btn-sm btn-outline-secondary">Check</a>
                                    </td>
                                </tr>
                            @endif
                            @if ($access['scrap'])
                                <tr>
                                    <td class="fw-semibold text-dark">Scrap Stock On Hand</td>
                                    <td class="text-end fw-bold text-dark">
                                        {{ number_format($inventory['scrapStockKg'], 2) }} KG</td>
                                    <td class="text-end">
                                        <a href="{{ route('scrap.index') }}"
                                            class="btn btn-sm btn-outline-secondary">Scrap</a>
                                    </td>
                                </tr>
                            @endif
                            @if ($access['claims'])
                                <tr>
                                    <td class="fw-semibold text-dark">Pending Warranty Recoveries</td>
                                    <td class="text-end fw-bold text-primary">{{ $inventory['openClaimsCount'] }}
                                        {{ Str::plural('Claim', $inventory['openClaimsCount']) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('claims.index') }}"
                                            class="btn btn-sm btn-outline-secondary">Claims</a>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. RECENT SALES & PURCHASES --}}
    @if ($access['sales'] || $access['purchases'])
        <div class="row g-4 mb-4">
            @if ($access['sales'])
                <div class="{{ $access['purchases'] ? 'col-xl-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold">Recent Sales Invoices</div>
                            <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentSales as $sale)
                                        <tr>
                                            <td><a class="fw-semibold text-decoration-none"
                                                    href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a>
                                            </td>
                                            <td>{{ $sale->customer_display_name }}</td>
                                            <td class="text-nowrap text-secondary small">
                                                {{ $sale->invoice_date?->format('d M Y') }}</td>
                                            <td
                                                class="text-end {{ $sale->status === 'cancelled' ? 'text-decoration-line-through text-secondary' : 'fw-semibold' }}">
                                                {{ $currency }} {{ number_format((float) $sale->net_amount, 0) }}
                                            </td>
                                            <td class="text-end">
                                                @if ($sale->status === 'cancelled')
                                                    <span class="badge badge-soft-neutral">Cancelled</span>
                                                @elseif((float) $sale->collectible_balance <= 0)
                                                    <span class="badge badge-soft-success">Paid</span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis">Due
                                                        {{ $currency }}
                                                        {{ number_format((float) $sale->collectible_balance, 0) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5"><x-empty-state title="No sales recorded yet." /></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($access['purchases'])
                <div class="{{ $access['sales'] ? 'col-xl-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold">Recent Battery Purchases</div>
                            <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-outline-secondary">View
                                All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Bill #</th>
                                        <th>Company</th>
                                        <th>Date</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPurchases as $purchase)
                                        <tr>
                                            <td><a class="fw-semibold text-decoration-none"
                                                    href="{{ route('purchases.show', $purchase) }}">{{ $purchase->purchase_number }}</a>
                                            </td>
                                            <td>{{ $purchase->counterparty?->name }}</td>
                                            <td class="text-nowrap text-secondary small">
                                                {{ $purchase->purchase_date?->format('d M Y') }}</td>
                                            <td
                                                class="text-end {{ $purchase->status === 'cancelled' ? 'text-decoration-line-through text-secondary' : 'fw-semibold' }}">
                                                {{ $purchase->isCompanyReceipt() ? ($purchase->postedInvoice ? 'Invoiced' : 'Unbilled') : $currency.' '.number_format((float) $purchase->net_amount, 0) }}
                                            </td>
                                            <td class="text-end">
                                                @if ($purchase->status === 'cancelled')
                                                    <span class="badge badge-soft-neutral">Cancelled</span>
                                                @elseif((float) $purchase->balance_due <= 0)
                                                    <span class="badge badge-soft-success">Paid</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger-emphasis">Due
                                                        {{ $currency }}
                                                        {{ number_format((float) $purchase->balance_due, 0) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5"><x-empty-state title="No purchases recorded yet." /></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- 6. PENDING CUSTOMER BALANCES & TODAY'S EXPENSES --}}
    @if ($access['customers'] || $access['expenses'])
        <div class="row g-4">
            @if ($access['customers'])
                <div class="{{ $access['expenses'] ? 'col-xl-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold">Pending Customer Balances</div>
                            <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-secondary">All
                                Customers</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Mobile</th>
                                        <th class="text-end">Balance Due</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topDueCustomers as $customer)
                                        <tr>
                                            <td>
                                                <a href="{{ route('customers.show', $customer) }}"
                                                    class="fw-semibold text-decoration-none">
                                                    {{ $customer->business_name ?: $customer->name }}
                                                </a>
                                            </td>
                                            <td class="text-secondary small">{{ $customer->mobile ?: '—' }}</td>
                                            <td class="text-end fw-bold text-danger">{{ $currency }}
                                                {{ number_format((float) $customer->current_balance_cached, 0) }}</td>
                                            <td class="text-end">
                                                @if ($user->hasPermission('payments.receive'))
                                                    <a href="{{ route('customer-receipts.create', ['customer_id' => $customer->id]) }}"
                                                        class="btn btn-sm btn-outline-success">Collect</a>
                                                @else
                                                    <a href="{{ route('customers.show', $customer) }}"
                                                        class="btn btn-sm btn-outline-secondary">View</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4"><x-empty-state title="No pending customer balances." /></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($access['expenses'])
                <div class="{{ $access['customers'] ? 'col-xl-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold">Today's Expenses</div>
                            <div class="d-flex gap-2">
                                @if(auth()->user()->hasPermission('expenses.create'))
                                <a href="{{ route('expenses.create') }}" class="btn btn-sm btn-outline-primary"><i
                                        class="bi bi-plus-lg me-1"></i>Add Expense</a>
                                @endif
                                <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-secondary">View
                                    All</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Method</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($todayExpenses as $expense)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $expense->title }}</td>
                                            <td class="text-secondary small">{{ ucfirst($expense->method) }}</td>
                                            <td class="text-end fw-bold text-danger">{{ $currency }}
                                                {{ number_format((float) $expense->amount, 0) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3"><x-empty-state title="No expenses recorded today." /></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

@endsection
