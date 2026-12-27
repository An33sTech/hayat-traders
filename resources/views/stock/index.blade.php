@extends('layouts.app')
@section('title', 'Battery Stock')
@section('page_heading', 'Battery Stock')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'low_stock' => ['Stock', request()->boolean('low_stock') ? 'Low stock only' : null],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Battery Stock</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('stock.adjust'))
                <a href="{{ route('stock.opening') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Opening Stock
                </a>
                <a href="{{ route('stock.adjustment') }}" class="btn btn-primary">
                    <i class="bi bi-sliders me-1"></i> Stock Adjustment
                </a>
            @endif
            <a href="{{ route('stock.ledger') }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Stock Ledger
            </a>
        </div>
    </div>

    {{-- Stock Summary Strip --}}
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="{{ $canViewCost ? 'col-6 col-md-4' : 'col-6' }}">
                <div class="small text-secondary fw-semibold">Total Battery Units</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($totalUnits) }}</div>
            </div>
            <div class="{{ $canViewCost ? 'col-6 col-md-4' : 'col-6' }}">
                <div class="small text-secondary fw-semibold">Low Stock Models</div>
                <div class="fs-4 fw-bold {{ $lowStockCount > 0 ? 'text-danger' : 'text-success' }}">
                    {{ number_format($lowStockCount) }}
                </div>
            </div>
            @if ($canViewCost)
                <div class="col-12 col-md-4">
                    <div class="small text-secondary fw-semibold">Stock Valuation</div>
                    <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($stockValue, 0) }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="card-clean shadow-sm">
        {{-- Responsive Filter Toolbar --}}
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" id="filter_search" name="search" value="{{ request('search') }}"
                            class="form-control border-start-0 ps-0"
                            placeholder="Search battery model, voltage, capacity, or company...">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_company_id">Company</label>
                    <select class="form-select" id="filter_company_id" name="company_id">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex align-items-center ps-2">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="stock_low" name="low_stock" value="1"
                            @checked(request()->boolean('low_stock'))>
                        <label class="form-check-label fw-semibold text-dark small" for="stock_low">Low stock only</label>
                    </div>
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Apply filters
                    </button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Battery Model</th>
                        <th>Ampere</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Alert Level</th>
                        @if ($canViewCost)
                            <th class="text-end">Purchase Value</th>
                        @endif
                        <th class="text-end">Ledger</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            $isLow =
                                $product->low_stock_level > 0 && $product->current_stock <= $product->low_stock_level;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $product->company->name }} {{ $product->model }}</div>
                                <div class="small text-secondary">{{ $product->voltage_display ?: '—' }}</div>
                            </td>
                            <td>{{ $product->capacity_display ?: '—' }}</td>
                            <td class="text-end">
                                <span class="fw-bold fs-6 {{ $isLow ? 'text-danger' : 'text-dark' }}">
                                    {{ number_format($product->current_stock) }}
                                </span>
                                @if ($isLow)
                                    <span class="badge badge-soft-danger ms-2">Low Stock</span>
                                @endif
                            </td>
                            <td class="text-end text-muted">{{ number_format($product->low_stock_level) }}</td>
                            @if ($canViewCost)
                                <td class="text-end fw-semibold text-dark">
                                    Rs.
                                    {{ number_format((float) $product->current_stock * (float) $product->purchase_price, 0) }}
                                </td>
                            @endif
                            <td class="text-end">
                                <a href="{{ route('stock.ledger', ['product_id' => $product->id]) }}"
                                    class="btn btn-sm btn-outline-secondary" title="View Stock Movement Ledger">
                                    <i class="bi bi-clock-history me-1"></i> Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewCost ? 6 : 5 }}">
                                <x-empty-state title="No battery stock records found" icon="bi-box-seam" :filtered="(bool) $appliedFilters" :paginator="$products" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="p-3 border-top bg-light-subtle d-flex justify-content-end">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection