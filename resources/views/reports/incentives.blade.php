@extends('layouts.app')
@section('title', 'Company Incentive Report')
@section('page_heading', 'Company Incentive Report')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }
    </style>
@endpush

@section('content')
    @php
        $companyFilter = request()->integer('company_id') ? ($companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')) : null;
        $appliedFilters = array_filter([
            'Year' => $year === (int) now()->format('Y') ? null : $year,
            'Company' => $companyFilter,
        ]);
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Company Incentive Report</h1>
                <div class="page-subtitle">Expected, received and pending company incentives for {{ $year }}.</div>
            </div>
            <div class="d-flex gap-2 no-print"><a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                        class="bi bi-arrow-left me-1"></i> Reports</a><button type="button" class="btn btn-outline-secondary"
                    data-csp-print><i class="bi bi-printer me-1"></i> Print</button></div>
        </div>

        <form method="GET" class="card-clean p-3 mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-sm-4 col-lg-2"><label for="reportYear" class="form-label">Year</label><input id="reportYear" type="number" name="year"
                        class="form-control" min="2000" max="2100" value="{{ $year }}"></div>
                <div class="col-md-5 col-lg-4"><label for="reportCompany" class="form-label">Company</label><select id="reportCompany" name="company_id"
                        class="form-select">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select></div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button></div>
            </div>
            <x-applied-filters :filters="$appliedFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Company Battery Incentives & Rebates Report',
            'subtitle' =>
                'Target volume eligibility, accrued manufacturer incentives, credited amounts & pending claims',
            'period' => 'Year ' . $year,
            'type' => 'Incentives Audit',
            'scope' => [
                'Company' => $companyFilter,
            ],
        ])

        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Expected</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['expected'], 0) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Received / Credited</div>
                    <div class="fw-bold fs-5 text-success">Rs. {{ number_format($summary['received'], 0) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Pending</div>
                    <div class="fw-bold fs-5 {{ $summary['pending'] > 0 ? 'text-danger' : '' }}">Rs.
                        {{ number_format($summary['pending'], 0) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Extra / Variance</div>
                    <div class="fw-bold fs-5">Rs. {{ number_format($summary['excess'], 0) }}</div>
                </div>
            </div>
        </div>

        <div class="card-clean mb-4 overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Monthly Summary</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th class="text-end">Expected</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthly as $row)
                            <tr>
                                <td>{{ $row['month'] }}</td>
                                <td class="text-end">Rs. {{ number_format($row['expected'], 0) }}</td>
                                <td class="text-end text-success">Rs. {{ number_format($row['received'], 0) }}</td>
                                <td class="text-end {{ $row['pending'] > 0 ? 'text-danger' : '' }}">Rs.
                                    {{ number_format($row['pending'], 0) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold">
                            <td>Grand Total</td>
                            <td class="text-end">Rs. {{ number_format($summary['expected'], 0) }}</td>
                            <td class="text-end">Rs. {{ number_format($summary['received'], 0) }}</td>
                            <td class="text-end">Rs. {{ number_format($summary['pending'], 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-clean overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Company Policies</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Company</th>
                            <th class="text-end">Eligible Purchase</th>
                            <th>Policy</th>
                            <th class="text-end">Expected</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary['policies']->sortBy('period_month') as $policy)
                            <tr>
                                <td>{{ $policy->period_month?->format('M Y') }}</td>
                                <td><a href="{{ route('incentives.show', $policy) }}"
                                        class="fw-semibold">{{ $policy->company?->name }}</a></td>
                                <td class="text-end">Rs. {{ number_format((float) $policy->eligible_purchase_amount, 0) }}
                                </td>
                                <td>{{ $policy->calculation_type === 'percentage' ? number_format((float) $policy->incentive_rate, 2) . '%' : 'Fixed' }}
                                </td>
                                <td class="text-end">Rs. {{ number_format((float) $policy->expected_amount, 0) }}</td>
                                <td class="text-end text-success">Rs. {{ number_format($policy->received_amount, 0) }}</td>
                                <td class="text-end {{ $policy->pending_amount > 0 ? 'text-danger' : '' }}">Rs.
                                    {{ number_format($policy->pending_amount, 0) }}</td>
                        </tr>@empty<tr>
                                <td colspan="7">
                                    <x-empty-state title="No incentive policies found for this year." :filtered="(bool) $appliedFilters" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('reports._print_footer')
    </div>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
@endpush
