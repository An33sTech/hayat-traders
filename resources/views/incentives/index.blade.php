@extends('layouts.app')
@section('title', 'Company Incentives')
@section('page_heading', 'Company Incentives')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'year' => ['Year', $year === (int) now()->format('Y') ? null : $year],
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'balance_state' => ['Payment state', ['pending' => 'Pending', 'settled' => 'Fully Received', 'excess' => 'Received Extra']],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Company Policies & Incentives</h1>
        </div>
        @if (auth()->user()->hasPermission('incentives.manage'))
            <a href="{{ route('incentives.create') }}" class="btn btn-dark"><i class="bi bi-plus-lg me-1"></i>New Monthly
                Policy</a>
        @endif
    </div>

    <form class="card-clean p-3 mb-4" method="GET">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-sm-3 col-lg-2">
                <label for="filter-year" class="form-label small">Year</label>
                <input id="filter-year" type="number" class="form-control" name="year" min="2000" max="2100" value="{{ $year }}">
            </div>
            <div class="col-6 col-sm-5 col-lg-4">
                <label for="filter-company-id" class="form-label small">Company</label>
                <select id="filter-company-id" class="form-select" name="company_id">
                    <option value="">All companies</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>
                            {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-4 col-lg-3">
                <label for="filter-balance-state" class="form-label small">Payment State</label>
                <select id="filter-balance-state" class="form-select" name="balance_state">
                    <option value="">All</option>
                    <option value="pending" @selected(request('balance_state') === 'pending')>Pending</option>
                    <option value="settled" @selected(request('balance_state') === 'settled')>Fully Received</option>
                    <option value="excess" @selected(request('balance_state') === 'excess')>Received Extra</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2 justify-content-lg-end">
                <button class="btn btn-dark flex-grow-1 flex-lg-grow-0 px-3">Apply filters</button>
            </div>
        </div>
        <x-applied-filters :filters="$appliedFilters" />
    </form>

    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Expected</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($totals['expected'], 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Actually Credited</div>
                <div class="fs-4 fw-bold text-success">Rs. {{ number_format($totals['received'], 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Still Pending</div>
                <div class="fs-4 fw-bold {{ $totals['pending'] > 0 ? 'text-danger' : 'text-dark' }}">
                    Rs. {{ number_format($totals['pending'], 0) }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Extra / Variance</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format($totals['excess'], 0) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">{{ $year }} Monthly Summary</div>
                    <div class="small text-secondary">Grand totals across the selected filters</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean mb-0">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-end">Expected</th>
                                <th class="text-end">Received</th>
                                <th class="text-end">Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($monthlySummary as $row)
                                @if ($row['expected'] || $row['received'] || $row['pending'])
                                    <tr>
                                        <td class="fw-semibold">{{ $row['month'] }}</td>
                                        <td class="text-end">Rs. {{ number_format($row['expected'], 0) }}</td>
                                        <td class="text-end text-success">Rs. {{ number_format($row['received'], 0) }}</td>
                                        <td class="text-end {{ $row['pending'] > 0 ? 'text-danger fw-semibold' : '' }}">Rs.
                                            {{ number_format($row['pending'], 0) }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            <tr class="table-light fw-bold">
                                <td>Grand Total</td>
                                <td class="text-end">Rs. {{ number_format($totals['expected'], 0) }}</td>
                                <td class="text-end">Rs. {{ number_format($totals['received'], 0) }}</td>
                                <td class="text-end">Rs. {{ number_format($totals['pending'], 0) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card-clean h-100">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Company Summary</div>
                    <div class="small text-secondary">Expected vs actually received</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean mb-0">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th class="text-end">Expected</th>
                                <th class="text-end">Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($companySummary as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['company']->name }}</td>
                                    <td class="text-end">Rs. {{ number_format($row['expected'], 0) }}</td>
                                    <td class="text-end {{ $row['pending'] > 0 ? 'text-danger fw-semibold' : '' }}">Rs.
                                        {{ number_format($row['pending'], 0) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        <x-empty-state title="No policy data for this year." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card-clean">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-bold">Monthly Policies</div>
                <div class="small text-secondary">Expected amount stays separate from the company ledger until actual credit
                    is recorded.</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-clean mb-0">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Company</th>
                        <th class="text-end">Eligible Purchases</th>
                        <th class="text-end">Expected</th>
                        <th class="text-end">Received</th>
                        <th class="text-end">Pending</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($policies as $policy)
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $policy->period_month->format('M Y') }}</div>
                                <div class="small text-secondary">{{ ucfirst($policy->status) }}</div>
                            </td>
                            <td><a class="fw-semibold text-decoration-none"
                                    href="{{ route('incentives.show', $policy) }}">{{ $policy->company->name }}</a></td>
                            <td class="text-end">Rs. {{ number_format((float) $policy->eligible_purchase_amount, 0) }}
                            </td>
                            <td class="text-end fw-semibold">Rs. {{ number_format((float) $policy->expected_amount, 0) }}
                            </td>
                            <td class="text-end text-success">Rs. {{ number_format($policy->received_amount, 0) }}</td>
                            <td class="text-end {{ $policy->pending_amount > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                Rs. {{ number_format($policy->pending_amount, 0) }}</td>
                            <td class="text-end"><a href="{{ route('incentives.show', $policy) }}"
                                    class="btn btn-sm btn-outline-secondary">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state title="No company policies found." :filtered="(bool) $appliedFilters" :paginator="$policies" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($policies->hasPages())
            <div class="p-3 border-top">{{ $policies->links() }}</div>
        @endif
    </div>
@endsection
