@extends('layouts.app')
@section('title', 'New Company Claim Dispatch')
@section('page_heading', 'New Company Claim Dispatch')
@section('content')
    <div class="mb-4">
        <a href="{{ route('claim-dispatches.index') }}" class="small text-secondary text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i>Back to Dispatches
        </a>
        <h1 class="page-title mt-2">New Company Claim Dispatch Challan</h1>
    </div>

    <form method="POST" action="{{ route('claim-dispatches.store') }}" id="dispatchForm">
        @csrf @include('components.financial-operation-key')

        <div class="row g-4">
            {{-- Left Column: Company & Claims Selection --}}
            <div class="col-lg-8">
                <div class="card-clean mb-4 shadow-sm">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div class="fw-bold text-dark"><i class="bi bi-buildings me-2 text-primary"></i>Step 1: Select
                            Battery Company</div>
                    </div>
                    <div class="p-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="companySelect" class="form-label small text-secondary mb-1">Company <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" name="company_id" id="companySelect"
                                    data-csp-company-url="{{ route('claim-dispatches.create') }}"
                                    required>
                                    <option value="">Select Company to Dispatch...</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected($selectedCompanyId == $company->id)>
                                            {{ $company->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="field-dispatch-date" class="form-label small text-secondary mb-1">Dispatch Date <span
                                        class="text-danger">*</span></label>
                                <input id="field-dispatch-date" type="date" class="form-control" name="dispatch_date"
                                    value="{{ old('dispatch_date', now()->toDateString()) }}" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-clean mb-4 shadow-sm">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="fw-bold text-dark"><i class="bi bi-battery-charging me-2 text-primary"></i>Step 2:
                            Select Defective Batteries to Hand Over</div>
                        @if ($pendingClaims->isNotEmpty())
                            <div class="form-check m-0">
                                <input class="form-check-input" type="checkbox" id="selectAllCheckbox" checked>
                                <label class="form-check-label small fw-semibold text-dark" for="selectAllCheckbox">Select
                                    All</label>
                            </div>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-clean align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Claim #</th>
                                    <th>Intake Date</th>
                                    <th>Battery Model</th>
                                    <th>Serial / Warranty #</th>
                                    <th>Customer</th>
                                    <th>Replacement</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (!$selectedCompanyId)
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i
                                                class="bi bi-arrow-up-circle display-6 d-block mb-2 text-primary opacity-50"></i>
                                            Please select a battery company above to load pending claims in your store.
                                        </td>
                                    </tr>
                                @elseif($pendingClaims->isEmpty())
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i
                                                class="bi bi-check2-circle display-6 d-block mb-2 text-success opacity-50"></i>
                                            No pending defective batteries currently in store for this company. All claims
                                            are either already dispatched or settled.
                                        </td>
                                    </tr>
                                @else
                                    @foreach ($pendingClaims as $claim)
                                        <tr>
                                            <td>
                                                <input class="form-check-input claim-checkbox" type="checkbox"
                                                    name="claim_ids[]" value="{{ $claim->id }}" checked
                                                    aria-label="Include claim {{ $claim->claim_number }}" data-csp-claim-count>
                                            </td>
                                            <td>
                                                <a href="{{ route('claims.show', $claim) }}" target="_blank"
                                                    class="fw-semibold text-decoration-none">
                                                    {{ $claim->claim_number }}
                                                </a>
                                            </td>
                                            <td>{{ $claim->claim_date?->format('d M Y') }}</td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $claim->product->model }}</div>
                                                <div class="small text-muted">{{ $claim->product->capacity_display }}</div>
                                            </td>
                                            <td>
                                                @if ($claim->serial_number)
                                                    <div class="font-monospace small">SN: {{ $claim->serial_number }}</div>
                                                @endif
                                                @if ($claim->warranty_card_no)
                                                    <div class="font-monospace small">WC: {{ $claim->warranty_card_no }}
                                                    </div>
                                                @endif
                                                @if (!$claim->serial_number && !$claim->warranty_card_no)
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $claim->customer_display_name }}</td>
                                            <td>
                                                @if ($claim->replacement_issued)
                                                    <span class="badge bg-success-subtle text-success">Issued</span>
                                                @else
                                                    <span class="badge badge-soft-warning">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Right Column: Representative & Confirmation --}}
            <div class="col-lg-4">
                <div class="card-clean mb-4 shadow-sm">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold text-dark"><i class="bi bi-person-badge me-2 text-primary"></i>Company
                            Representative Details</div>
                    </div>
                    <div class="p-3">
                        <div class="mb-3">
                            <label for="field-representative-name" class="form-label small text-secondary mb-1">Representative / Driver Name</label>
                            <input id="field-representative-name" type="text" class="form-control" name="representative_name"
                                value="{{ old('representative_name') }}" placeholder="e.g. Tariq Mehmood (Van Driver)">
                        </div>

                        <div class="mb-3">
                            <label for="field-representative-phone" class="form-label small text-secondary mb-1">Representative Phone</label>
                            <input id="field-representative-phone" type="tel" class="form-control" name="representative_phone"
                                value="{{ old('representative_phone') }}" placeholder="0300-1234567">
                        </div>

                        <div class="mb-3">
                            <label for="field-notes" class="form-label small text-secondary mb-1">Dispatch Remarks</label>
                            <textarea id="field-notes" class="form-control" name="notes" rows="3"
                                placeholder="Gate pass details, van registration number, or delivery notes...">{{ old('notes') }}</textarea>
                        </div>

                        <hr class="my-3">

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <span class="text-secondary fw-semibold">Batteries to Hand Over:</span>
                            <span class="h4 mb-0 fw-bold text-primary" id="selectedBatteriesCount">
                                {{ $pendingClaims->count() }}
                            </span>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm"
                                {{ $pendingClaims->isEmpty() ? 'disabled' : '' }}>
                                <i class="bi bi-truck me-2"></i>Create Dispatch Challan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const claimCheckboxes = document.querySelectorAll('.claim-checkbox');
            const countDisplay = document.getElementById('selectedBatteriesCount');

            window.updateSelectedCount = function() {
                const checked = document.querySelectorAll('.claim-checkbox:checked').length;
                if (countDisplay) {
                    countDisplay.textContent = checked;
                }
            };

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    claimCheckboxes.forEach(cb => {
                        cb.checked = selectAllCheckbox.checked;
                    });
                    updateSelectedCount();
                });
            }

            updateSelectedCount();
        });
    </script>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('change', event => { if (event.target.matches('[data-csp-claim-count]')) window.updateSelectedCount(); });
document.addEventListener('change', event => { if (event.target.matches('[data-csp-company-url]')) { const url = new URL(event.target.dataset.cspCompanyUrl, window.location.origin); url.searchParams.set('company_id', event.target.value); window.location.assign(url.href); } });
</script>
@endpush
