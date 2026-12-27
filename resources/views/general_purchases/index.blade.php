@extends('layouts.app')
@section('title', 'General Supplier Purchases')
@section('page_heading', 'General Supplier Purchases')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'supplier_id' => ['Supplier', $selectedSupplier?->business_name ?: $selectedSupplier?->name ?: 'Supplier #' . request()->integer('supplier_id')],
            'status' => ['Status', ['active' => 'Active', 'cancelled' => 'Cancelled']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">General Supplier Purchases</h1>
        </div>
        @if (auth()->user()->hasPermission('purchases.create'))
            <a href="{{ route('general-purchases.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New General Purchase
            </a>
        @endif
    </div>
    <div class="card-clean">
        <div class="p-3 border-bottom">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label for="generalPurchaseSearch" class="form-label filter-label">Search</label>
                    <input type="search" id="generalPurchaseSearch" name="search" class="form-control"
                        value="{{ request('search') }}" maxlength="255" placeholder="Purchase number, reference or description">
                </div>
                <div>
                    <label for="generalPurchaseSupplier_search" class="form-label filter-label">Supplier</label>
                    <x-remote-select id="generalPurchaseSupplier" name="supplier_id" :url="route('lookups.suppliers')"
                        placeholder="Filter supplier..." :value="request('supplier_id')"
                        :text="$selectedSupplier?->business_name ?: ($selectedSupplier?->name ?? '')" />
                </div>
                <div>
                    <label for="generalPurchaseStatus" class="form-label filter-label">Status</label>
                    <select id="generalPurchaseStatus" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label for="generalPurchaseFrom" class="form-label filter-label">From date</label>
                    <input id="generalPurchaseFrom" type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div>
                    <label for="generalPurchaseTo" class="form-label filter-label">To date</label>
                    <input id="generalPurchaseTo" type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>
        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Supplier</th>
                        <th>Description</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Due</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        <tr>
                            <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $purchase->purchase_number }}</div>
                                @if ($purchase->reference_no && $purchase->reference_no !== $purchase->purchase_number)
                                    <div class="small text-secondary">{{ $purchase->reference_no }}</div>
                                @endif
                            </td>
                            <td>{{ $purchase->supplier->business_name ?: $purchase->supplier->name }}</td>
                            <td>{{ $purchase->description }}</td>
                            <td class="text-end">Rs. {{ number_format((float) $purchase->amount, 0) }}</td>
                            <td class="text-end {{ (float) $purchase->balance_due > 0 ? 'text-danger' : 'text-success' }}">
                                Rs. {{ number_format((float) $purchase->balance_due, 0) }}</td>
                            <td><x-status-badge :status="$purchase->payment_status" /></td>
                    </tr>@empty<tr>
                            <td colspan="7">
                                <x-empty-state title="No general supplier purchases found." icon="bi-journal-text"
                                    :filtered="(bool) $appliedFilters" :paginator="$purchases"
                                    :action-url="auth()->user()->hasPermission('purchases.create') ? route('general-purchases.create') : null"
                                    action-label="New General Purchase" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())
            <div class="p-3 border-top">{{ $purchases->links() }}</div>
        @endif
    </div>
@endsection
