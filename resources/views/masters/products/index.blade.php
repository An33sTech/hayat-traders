@extends('layouts.app')
@section('title', 'Battery Products')
@section('page_heading', 'Battery Products')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'status' => ['Status', ['active' => 'Active', 'inactive' => 'Inactive']],
            'low_stock' => ['Stock', request()->boolean('low_stock') ? 'Low stock only' : null],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Battery Products</h1>
        </div>
        @if (auth()->user()->hasPermission('products.manage') && auth()->user()->hasPermission('products.prices'))
            <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Battery</a>
        @endif
    </div>
    <div class="card-clean">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_search" name="search"
                            value="{{ request('search') }}" placeholder="Search battery model, company, capacity...">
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
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="d-flex align-items-center ps-2">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="low_stock"
                            @checked(request()->boolean('low_stock'))>
                        <label class="form-check-label fw-semibold text-dark small" for="low_stock">Low stock only</label>
                    </div>
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>
        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Battery</th>
                        <th>Specs</th>
                        @if (auth()->user()->hasPermission('products.prices'))
                            <th>Purchase</th>
                        @endif
                        <th>
                            Selling</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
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
                                <div class="fw-semibold">{{ $product->company->name }}</div>
                                <div class="small text-secondary">{{ $product->model }}</div>
                            </td>
                            <td>
                                <div>{{ $product->capacity_display ?: '—' }}</div>
                                <div class="small text-secondary">{{ $product->voltage_display ?: '' }}</div>
                            </td>
                            @if (auth()->user()->hasPermission('products.prices'))
                                <td>Rs. {{ number_format((float) $product->purchase_price, 0) }}</td>
                            @endif
                            <td>Rs. {{ number_format((float) $product->selling_price, 0) }}</td>
                            <td><span
                                    class="fw-bold {{ $isLow ? 'text-danger' : '' }}">{{ number_format($product->current_stock) }}</span>
                                units @if ($isLow)
                                    <div class="small text-danger">Low stock</div>
                                @endif
                            </td>
                            <td><span
                                    class="badge {{ $product->is_active ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block"><button
                                        class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                        data-bs-toggle="dropdown">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        @if (auth()->user()->hasPermission('stock.view'))
                                            <li><a class="dropdown-item"
                                                    href="{{ route('stock.ledger', ['product_id' => $product->id]) }}"><i
                                                        class="bi bi-clock-history me-2"></i>Stock Ledger</a></li>
                                        @endif
                                        @if (auth()->user()->hasPermission('products.manage'))
                                            <li><a class="dropdown-item" href="{{ route('products.edit', $product) }}"><i
                                                        class="bi bi-pencil me-2"></i>Edit Battery</a></li>
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('products.toggle-status', $product) }}"
                                                    data-confirm="Change status for {{ $product->company->name }} {{ $product->model }}?"
                                                    data-confirm-title="Confirm Battery Status">@csrf
                                                    @method('PATCH')<button
                                                        class="dropdown-item {{ $product->is_active ? 'text-danger' : 'text-success' }}"><i
                                                            class="bi {{ $product->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} me-2"></i>{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="{{ auth()->user()->hasPermission('products.prices') ? 7 : 6 }}">
                                <x-empty-state title="No battery products found." icon="bi-battery-charging" :filtered="(bool) $appliedFilters" :paginator="$products" />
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
@endsection