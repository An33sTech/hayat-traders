@extends('layouts.app')
@section('title', $company->name . ' Account')
@section('page_heading', 'Company Account')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <a href="{{ route('companies.index') }}" class="small text-secondary"><i
                    class="bi bi-arrow-left me-1"></i>Companies</a>
            <div class="d-flex align-items-center gap-2 mt-2 mb-1">
                <h1 class="page-title mb-0">{{ $company->name }}</h1>
                <span
                    class="badge {{ $company->is_active ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ $company->is_active ? 'Active' : 'Inactive' }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('companies.statement', array_filter(['company' => $company->id, 'from' => $from, 'to' => $to])) }}"
                target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Statement</a>
            @if (auth()->user()->hasPermission('companies.manage'))
                <a href="{{ route('companies.edit', $company) }}" class="btn btn-outline-secondary"><i
                        class="bi bi-pencil me-1"></i> Edit Company</a>
            @endif
        </div>
    </div>

    <div class="card-clean p-3 mb-4">
        <form class="row g-2 align-items-end" method="GET">
            <div class="col-sm-5 col-md-3">
                <label for="field-from" class="form-label">From</label>
                <input id="field-from" type="date" name="from" class="form-control" value="{{ $from }}">
            </div>
            <div class="col-sm-5 col-md-3">
                <label for="field-to" class="form-label">To</label>
                <input id="field-to" type="date" name="to" class="form-control" value="{{ $to }}">
            </div>
            <div class="col-auto"><button class="btn btn-primary">Apply Period</button></div>
            @if ($from || $to)
                <div class="col-auto"><a href="{{ route('companies.show', $company) }}" class="btn btn-light border">All
                        Time</a></div>
            @endif
            <div class="col-12">
                <div class="small text-secondary">Product, stock and company balances are current. Sales, purchases and
                    returns follow the optional period filter.</div>
            </div>
        </form>
    </div>

    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-lg-3">
                <div class="small text-secondary fw-semibold">Battery Models</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($summary['product_count']) }}</div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="small text-secondary fw-semibold">Stock Units</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($summary['stock_units']) }}</div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="small text-secondary fw-semibold">Net Company Sales</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($summary['net_sales'], 0) }}</div>
                <div class="small text-secondary">Sales Rs. {{ number_format($summary['sales_value'], 0) }} · Returns Rs.
                    {{ number_format($summary['sales_returns'], 0) }}</div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="small text-secondary fw-semibold">Net Company Purchases</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($summary['net_purchases'], 0) }}</div>
                <div class="small text-secondary">Purchases Rs. {{ number_format($summary['purchase_value'], 0) }} ·
                    Returns
                    Rs. {{ number_format($summary['purchase_returns'], 0) }}</div>
            </div>
        </div>
    </div>

    @if (auth()->user()->hasPermission('incentives.view'))
        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-4">
                    <div class="small text-secondary fw-semibold">Expected Incentives</div>
                    <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($summary['expected_incentives'], 0) }}</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="small text-secondary fw-semibold">Received Incentives</div>
                    <div class="fs-4 fw-bold text-success">Rs. {{ number_format($summary['received_incentives'], 0) }}
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-secondary fw-semibold">Pending Incentives</div>
                    <div class="fs-4 fw-bold {{ $summary['pending_incentives'] > 0 ? 'text-danger' : 'text-success' }}">
                        Rs. {{ number_format($summary['pending_incentives'], 0) }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Recent Company Sales</div>
                        <div class="small text-secondary">Invoices containing {{ $company->name }} products</div>
                    </div>
                    @if (auth()->user()->hasPermission('sales.view'))
                        <a href="{{ route('reports.sales') }}" class="btn btn-sm btn-outline-secondary">Business Sales
                            Report</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th class="text-end">Invoice Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSales as $sale)
                                <tr>
                                    <td><a href="{{ route('sales.show', $sale) }}"
                                            class="fw-semibold">{{ $sale->invoice_number }}</a></td>
                                    <td>{{ $sale->customer_display_name }}</td>
                                    <td>{{ $sale->invoice_date?->format('d M Y') }}</td>
                                    <td class="text-end">Rs. {{ number_format((float) $sale->net_amount, 0) }}</td>
                                </tr>
                            @empty<tr>
                                    <td colspan="4">
                                        <x-empty-state title="No sales found for this company." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Recent Company Purchases</div>
                        <div class="small text-secondary">Battery purchases from {{ $company->name }}</div>
                    </div>
                    @if (auth()->user()->hasPermission('purchases.view'))
                        <a href="{{ route('reports.purchases', ['company_id' => $company->id]) }}" class="btn btn-sm btn-outline-secondary">Business
                            Purchase Report</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Purchase</th>
                                <th>Company</th>
                                <th>Date</th>
                                <th class="text-end">Purchase Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPurchases as $purchase)
                                <tr>
                                    <td><a href="{{ route('purchases.show', $purchase) }}"
                                            class="fw-semibold">{{ $purchase->purchase_number }}</a></td>
                                    <td>{{ $purchase->counterparty?->name }}</td>
                                    <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                                    <td class="text-end">@if ($purchase->postedInvoice)
                                        <a href="{{ route('company-invoices.show', $purchase->postedInvoice) }}">{{ $purchase->postedInvoice->invoice_number }}</a>
                                    @elseif ($purchase->isCompanyReceipt()) Unbilled
                                    @else Rs. {{ number_format((float) $purchase->net_amount, 0) }}
                                    @endif</td>
                                </tr>
                            @empty<tr>
                                    <td colspan="4">
                                        <x-empty-state title="No purchases found for this company." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card-clean">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Battery Models & Stock</div>
                        <div class="small text-secondary">Current product catalogue and stock position</div>
                    </div>
                    @if (auth()->user()->hasPermission('products.view'))
                        <a href="{{ route('products.index', ['company_id' => $company->id]) }}"
                            class="btn btn-sm btn-outline-secondary">View All Products</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Ampere</th>
                                <th>Voltage</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Selling Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td class="fw-semibold">{{ $product->model }}</td>
                                    <td>{{ $product->capacity_display ?: '—' }}</td>
                                    <td>{{ $product->voltage_display ?: '—' }}</td>
                                    <td
                                        class="text-end {{ $product->low_stock_level > 0 && $product->current_stock <= $product->low_stock_level ? 'text-danger fw-semibold' : '' }}">
                                        {{ number_format($product->current_stock) }}</td>
                                    <td class="text-end">Rs. {{ number_format((float) $product->selling_price, 0) }}</td>
                                </tr>
                            @empty<tr>
                                    <td colspan="5">
                                        <x-empty-state title="No products for this company." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($products->hasPages())
                    <div class="p-3 border-top">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card-clean h-100">
            </div>
        </div>
    </div>

    <div class="row g-4">
        @if (auth()->user()->hasPermission('price_lists.view'))
            <div class="col-xl-6">
                <div class="card-clean h-100">
                    <div class="p-3 border-bottom d-flex justify-content-between">
                        <div>
                            <div class="fw-bold">Recent Price Lists</div>
                            <div class="small text-secondary">Monthly/versioned pricing</div>
                        </div><a href="{{ route('price-lists.index', ['company_id' => $company->id]) }}"
                            class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Version</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($priceLists as $priceList)
                                    <tr>
                                        <td><a href="{{ route('price-lists.show', $priceList) }}"
                                                class="fw-semibold">{{ $priceList->period_month?->format('F Y') }}</a>
                                        </td>
                                        <td>v{{ $priceList->version }}</td>
                                        <td>{{ ucfirst($priceList->status) }}</td>
                                </tr>@empty<tr>
                                        <td colspan="3">
                                            <x-empty-state title="No price lists yet." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
        @if (auth()->user()->hasPermission('incentives.view'))
            <div class="col-xl-6">
                <div class="card-clean h-100">
                    <div class="p-3 border-bottom d-flex justify-content-between">
                        <div>
                            <div class="fw-bold">Recent Incentive Policies</div>
                            <div class="small text-secondary">Expected, received and pending company incentives</div>
                        </div><a href="{{ route('incentives.index', ['company_id' => $company->id]) }}"
                            class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th class="text-end">Expected</th>
                                    <th class="text-end">Received</th>
                                    <th class="text-end">Pending</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($policies as $policy)
                                    <tr>
                                        <td><a href="{{ route('incentives.show', $policy) }}"
                                                class="fw-semibold">{{ $policy->period_month?->format('F Y') }}</a></td>
                                        <td class="text-end">Rs. {{ number_format((float) $policy->expected_amount, 0) }}
                                        </td>
                                        <td class="text-end text-success">Rs.
                                            {{ number_format($policy->received_amount, 0) }}</td>
                                        <td class="text-end {{ $policy->pending_amount > 0 ? 'text-danger' : '' }}">Rs.
                                            {{ number_format($policy->pending_amount, 0) }}</td>
                                </tr>@empty<tr>
                                        <td colspan="4">
                                            <x-empty-state title="No incentive policies yet." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
