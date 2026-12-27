@extends('layouts.app')
@section('title', 'Suppliers')
@section('page_heading', 'Suppliers')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'status' => ['Status', ['active' => 'Active', 'inactive' => 'Inactive']],
        ]);
        $clearFiltersUrl = route('suppliers.index', request()->only('balance_sort'));
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Suppliers</h1>
        </div>
        @if (auth()->user()->hasPermission('suppliers.manage'))
            <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Add Supplier
            </a>
        @endif
    </div>

    <div class="card-clean shadow-sm">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_search" name="search"
                            value="{{ request('search') }}" placeholder="Search supplier name, company, mobile...">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="filter-actions ms-auto">
                    @if (request()->filled('balance_sort'))
                        <input type="hidden" name="balance_sort" value="{{ request('balance_sort') }}">
                    @endif
                    <button type="submit" class="btn btn-primary"><i
                            class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" :clear-url="$clearFiltersUrl" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact</th>
                        @php
                            $nextBalanceSort = match (request('balance_sort')) {
                                'highest_payable' => 'highest_receivable',
                                'highest_receivable' => null,
                                default => 'highest_payable',
                            };
                        @endphp
                        <th class="text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="{{ request()->fullUrlWithQuery(['balance_sort' => $nextBalanceSort, 'page' => 1]) }}"
                                    class="text-decoration-none text-dark d-inline-flex align-items-center gap-1"
                                    title="Click to cycle balance sort">
                                    <span>Current Balance</span>
                                    @if (request('balance_sort') === 'highest_payable')
                                        <span class="badge badge-soft-danger py-1 px-2"
                                            style="font-size: 0.65rem; text-transform: none; letter-spacing: normal;">
                                            <i class="bi bi-arrow-down me-1"></i>Payable
                                        </span>
                                    @elseif(request('balance_sort') === 'highest_receivable')
                                        <span class="badge badge-soft-success py-1 px-2"
                                            style="font-size: 0.65rem; text-transform: none; letter-spacing: normal;">
                                            <i class="bi bi-arrow-down me-1"></i>Receivable
                                        </span>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted ms-1" style="font-size: 0.75rem;"></i>
                                    @endif
                                </a>
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-link btn-sm p-0 text-muted dropdown-toggle dropdown-toggle-split"
                                        type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Sort options">
                                        <span class="visually-hidden">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <h6 class="dropdown-header text-uppercase small" style="font-size: 0.7rem;">Sort
                                                by Balance</h6>
                                        </li>
                                        <li>
                                            <a class="dropdown-item {{ request('balance_sort') === 'highest_payable' ? 'active' : '' }}"
                                                href="{{ request()->fullUrlWithQuery(['balance_sort' => 'highest_payable', 'page' => 1]) }}">
                                                <i class="bi bi-arrow-down text-danger me-2"></i>Highest Payable
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item {{ request('balance_sort') === 'highest_receivable' ? 'active' : '' }}"
                                                href="{{ request()->fullUrlWithQuery(['balance_sort' => 'highest_receivable', 'page' => 1]) }}">
                                                <i class="bi bi-arrow-down text-success me-2"></i>Highest Receivable
                                            </a>
                                        </li>
                                        @if (request()->filled('balance_sort'))
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-secondary"
                                                    href="{{ request()->fullUrlWithQuery(['balance_sort' => null, 'page' => 1]) }}">
                                                    <i class="bi bi-x-circle me-2"></i>Default Sort (Name)
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        @php
                            $balance = $supplier->current_balance;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $supplier->name }}</div>
                                <div class="small text-secondary">{{ $supplier->business_name ?: '—' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $supplier->mobile }}</div>
                                <div class="small text-secondary text-truncate" style="max-width:300px">
                                    {{ $supplier->address ?: '' }}</div>
                            </td>
                            <td>
                                <div
                                    class="fw-bold {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-dark') }}">
                                    Rs. {{ number_format(abs($balance), 0) }}
                                </div>
                                <div class="small text-secondary">{{ $supplier->balance_label }}</div>
                            </td>
                            <td>
                                <span
                                    class="badge {{ $supplier->is_active ? 'badge-soft-success' : 'badge-soft-neutral' }}">
                                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><a class="dropdown-item" href="{{ route('suppliers.show', $supplier) }}"><i
                                                    class="bi bi-journal-text me-2"></i>View Account</a></li>
                                        @if (auth()->user()->hasPermission('payments.make'))
                                            <li><a class="dropdown-item"
                                                    href="{{ route('supplier-payments.create', ['supplier_id' => $supplier->id]) }}"><i
                                                        class="bi bi-cash-stack me-2"></i>Make Payment</a></li>
                                        @endif
                                        @if (auth()->user()->hasPermission('account_adjustments.create'))
                                            <li><a class="dropdown-item"
                                                    href="{{ route('account-adjustments.create', ['party_type' => 'supplier', 'party_id' => $supplier->id]) }}"><i
                                                        class="bi bi-sliders me-2"></i>Adjust Account</a></li>
                                        @endif
                                        @if (auth()->user()->hasPermission('suppliers.manage'))
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li><a class="dropdown-item" href="{{ route('suppliers.edit', $supplier) }}"><i
                                                        class="bi bi-pencil me-2"></i>Edit Supplier</a></li>
                                            <li>
                                                <form method="POST"
                                                    action="{{ route('suppliers.toggle-status', $supplier) }}"
                                                    data-confirm="Change status for {{ $supplier->business_name ?: $supplier->name }}?"
                                                    data-confirm-title="Confirm Supplier Status">
                                                    @csrf @method('PATCH')
                                                    <button
                                                        class="dropdown-item {{ $supplier->is_active ? 'text-danger' : 'text-success' }}">
                                                        <i
                                                            class="bi {{ $supplier->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} me-2"></i>
                                                        {{ $supplier->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state title="No suppliers found" icon="bi-truck" :filtered="(bool) $appliedFilters" :paginator="$suppliers" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="p-3 border-top bg-light-subtle d-flex justify-content-end">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
@endsection
