@extends('layouts.app')
@section('title', 'Company Invoices')
@section('page_heading', 'Company Invoices')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'company_id' => ['Company', $company?->name],
        ]);
    @endphp

    <x-record-header title="Company Invoices">
        <x-slot:actions>
            <a href="{{ route('purchases.index', ['billing' => 'unbilled', 'company_id' => $company?->id]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-box-seam me-1" aria-hidden="true"></i>Unbilled Receipts
            </a>
            @if (auth()->user()->hasPermission('purchases.create'))
                <a href="{{ route('company-invoices.create', request()->only('company_id')) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Company Invoice
                </a>
            @endif
        </x-slot:actions>
    </x-record-header>

    <div class="card-clean shadow-sm">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-select">
                    <label class="form-label filter-label" for="invoice_filter_company_search">Company</label>
                    <x-remote-select id="invoice_filter_company" name="company_id" :url="route('lookups.companies')"
                        placeholder="Filter company..." :value="$company?->id" :text="$company?->name ?? ''" />
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>
        <div class="table-responsive">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th>Invoice #</th><th>Company</th><th>Invoice Date</th><th>Stock Receipt</th>
                        <th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr @class(['opacity-75' => $invoice->status === 'voided'])>
                            <td>
                                <a class="fw-bold text-dark text-decoration-none" href="{{ route('company-invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                                <div class="small text-secondary">{{ $invoice->company_reference }}</div>
                            </td>
                            <td class="fw-semibold">{{ $invoice->company->name }}</td>
                            <td class="text-nowrap">{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td><a href="{{ route('purchases.show', $invoice->purchase) }}">{{ $invoice->purchase->purchase_number }}</a></td>
                            <td class="text-end text-nowrap fw-semibold">Rs. {{ number_format((float) $invoice->total_amount) }}</td>
                            <td @class(['text-end text-nowrap fw-semibold', 'text-danger' => $invoice->balance_due > 0])>Rs. {{ number_format($invoice->balance_due) }}</td>
                            <td><x-status-badge :status="$invoice->payment_status" :label="$invoice->payment_status_label" /></td>
                            <td class="text-end">
                                <x-record-menu :label="'Actions for company invoice ' . $invoice->invoice_number"
                                    :view-url="route('company-invoices.show', $invoice)"
                                    :print-url="route('company-invoices.print', $invoice)" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state title="No company invoices found." icon="bi-receipt"
                                    :action-url="auth()->user()->hasPermission('purchases.create') ? route('company-invoices.create') : null"
                                    action-label="New Company Invoice" :filtered="(bool) $appliedFilters" :paginator="$invoices" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="p-3 border-top">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
