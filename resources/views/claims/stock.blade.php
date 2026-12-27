@extends('layouts.app')
@section('title', 'Claim Stock Inventory')
@section('page_heading', 'Claim Stock Inventory')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Claim Stock Inventory</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('claims.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-shield-check me-1"></i> Claims Register
            </a>
            @if (auth()->user()->hasPermission('claims.dispatch'))
                <a href="{{ route('claim-dispatches.create') }}" class="btn btn-primary">
                    <i class="bi bi-truck me-1" aria-hidden="true"></i>New Claim Dispatch
                </a>
            @endif
        </div>
    </div>

    {{-- Claim Stock Summary Strip --}}
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">In Shop Shelf (Pending Dispatch)</div>
                <div class="fs-4 fw-bold text-info-emphasis">{{ number_format($stockSummary['total_in_store']) }} <span
                        class="fs-6 fw-normal text-muted">batteries</span></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">With Company (Decision or Return Pending)</div>
                <div class="fs-4 fw-bold text-warning-emphasis">{{ number_format($stockSummary['total_with_company']) }}
                    <span class="fs-6 fw-normal text-muted">batteries</span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-secondary fw-semibold">Total Pending Claim Inventory</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format($stockSummary['grand_total']) }} <span
                        class="fs-6 fw-normal text-muted">batteries</span></div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card-clean p-3 mb-4 shadow-sm">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <label for="claimStockCompany" class="form-label">Battery company</label>
                <select id="claimStockCompany" class="form-select" name="company_id" data-csp-submit-on-change>
                    <option value="">All Battery Companies</option>
                    @foreach ($companies as $comp)
                        <option value="{{ $comp->id }}" @selected(request('company_id') == $comp->id)>{{ $comp->name }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="btn btn-primary">Apply filters</button></noscript>
        </form>
        <x-applied-filters :filters="$appliedFilters" />
    </div>

    <div class="row g-4 mb-4">
        {{-- Company-Wise Summary --}}
        <div class="col-lg-5">
            <div class="card-clean shadow-sm h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="fw-bold text-dark"><i class="bi bi-buildings me-2 text-primary"></i>Company-Wise Claim
                        Summary</div>
                    <span class="badge bg-light text-secondary">{{ count($stockSummary['by_company']) }} Companies</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th class="text-center">In Shop</th>
                                <th class="text-center">With Co.</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Dispatch</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockSummary['by_company'] as $compSummary)
                                <tr>
                                    <td>
                                        <a href="{{ route('claims.index', ['company_id' => $compSummary['company_id']]) }}"
                                            class="fw-semibold text-decoration-none">
                                            {{ $compSummary['company_name'] }}
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge bg-info-subtle text-info border border-info-subtle">{{ $compSummary['in_store'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $compSummary['with_company'] }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-dark">{{ $compSummary['total'] }}</td>
                                    <td class="text-end">
                                        @if ($compSummary['in_store'] > 0)
                                            <a href="{{ route('claim-dispatches.create', ['company_id' => $compSummary['company_id']]) }}"
                                                class="btn btn-sm btn-outline-primary" title="Dispatch in-store units">
                                                <i class="bi bi-truck"></i>
                                            </a>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5"><x-empty-state title="No pending claims in stock." :filtered="(bool) $appliedFilters" /></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Model-Wise Detailed Breakdown --}}
        <div class="col-lg-7">
            <div class="card-clean shadow-sm h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="fw-bold text-dark"><i class="bi bi-battery-charging me-2 text-primary"></i>Model-Wise
                        Traceability (Company + Model)</div>
                    <span class="badge bg-light text-secondary">{{ count($stockSummary['by_product']) }} Models</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Battery Model</th>
                                <th class="text-center">In Shop</th>
                                <th class="text-center">With Company</th>
                                <th class="text-end">Total Units</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockSummary['by_product'] as $prodSummary)
                                <tr>
                                    <td class="text-secondary small fw-medium">{{ $prodSummary['company_name'] }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $prodSummary['model'] }}</div>
                                        <div class="small text-muted">{{ $prodSummary['capacity'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge bg-info-subtle text-info border border-info-subtle">{{ $prodSummary['in_store'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $prodSummary['with_company'] }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-dark">{{ $prodSummary['total'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5"><x-empty-state title="No model records found." :filtered="(bool) $appliedFilters" /></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('change', event => { if (event.target.matches('[data-csp-submit-on-change]')) event.target.form.submit(); });
</script>
@endpush
