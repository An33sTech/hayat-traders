@extends('layouts.app')
@section('title', 'Company Claim Dispatches')
@section('page_heading', 'Company Claim Dispatches')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'status' => ['Status', ['submitted' => 'Submitted / With Company', 'partially_settled' => 'Partially Settled', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Company Claim Dispatches</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('claims.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-shield-check me-1"></i> Claims Register
            </a>
            <a href="{{ route('claim-dispatches.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> New Claim Dispatch
            </a>
        </div>
    </div>

    <div class="card-clean shadow-sm">
        <div class="p-3 border-bottom">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label for="dispatchFilterSearch" class="form-label filter-label">Search</label>
                    <input id="dispatchFilterSearch" type="search" class="form-control" name="search" value="{{ request('search') }}"
                        placeholder="Dispatch #, representative, company...">
                </div>
                <div class="filter-select">
                    <label for="dispatchFilterCompany" class="form-label filter-label">Company</label>
                    <select id="dispatchFilterCompany" class="form-select" name="company_id">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>
                                {{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label for="dispatchFilterStatus" class="form-label filter-label">Status</label>
                    <select id="dispatchFilterStatus" class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="submitted" @selected(request('status') === 'submitted')>Submitted / With Company
                        </option>
                        <option value="partially_settled" @selected(request('status') === 'partially_settled')>Partially
                            Settled</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="filter-date">
                    <label for="dispatchFilterFrom" class="form-label filter-label">From</label>
                    <input id="dispatchFilterFrom" type="date" class="form-control" name="from" value="{{ request('from') }}">
                </div>
                <div class="filter-date">
                    <label for="dispatchFilterTo" class="form-label filter-label">To</label>
                    <input id="dispatchFilterTo" type="date" class="form-control" name="to" value="{{ request('to') }}">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th>Dispatch #</th>
                        <th>Date</th>
                        <th>Company</th>
                        <th>Representative</th>
                        <th class="text-center">Batteries Handed Over</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dispatches as $dsp)
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('claim-dispatches.show', $dsp) }}">
                                    {{ $dsp->dispatch_number }}
                                </a>
                                <div class="small text-secondary">Created by {{ $dsp->creator->name ?? 'System' }}</div>
                            </td>
                            <td>{{ $dsp->dispatch_date?->format('d M Y') }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $dsp->company->name }}</span>
                            </td>
                            <td>
                                @if ($dsp->representative_name)
                                    <div class="fw-medium text-dark">{{ $dsp->representative_name }}</div>
                                    @if ($dsp->representative_phone)
                                        <div class="small text-secondary">{{ $dsp->representative_phone }}</div>
                                    @endif
                                @else
                                    <span class="text-muted small">Not specified</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6">{{ $dsp->claims_count ?? $dsp->total_batteries }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $dsp->status_badge_class }}">{{ $dsp->status_label }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('claim-dispatches.show', $dsp) }}"
                                        class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye me-1"></i>View
                                    </a>
                                    @if (auth()->user()->hasPermission('claims.print'))
                                        <a href="{{ route('claim-dispatches.print', $dsp) }}" target="_blank"
                                            class="btn btn-sm btn-outline-dark" title="Print Handover Challan">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"><x-empty-state title="No claim dispatches found." icon="bi-truck" :filtered="(bool) $appliedFilters" :paginator="$dispatches" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($dispatches->hasPages())
            <div class="p-3 border-top">
                {{ $dispatches->links() }}
            </div>
        @endif
    </div>
@endsection
