@php
    $d = $defaults ?? [];
    $editing = isset($policy);
    $initialBreakdown = old('breakdown', $d['breakdown'] ?? []);
    if (!is_array($initialBreakdown)) {
        $initialBreakdown = [];
    }
    $formattedBreakdown = [];
    foreach ($initialBreakdown as $k => $item) {
        if (is_array($item)) {
            $formattedBreakdown[] = [
                'name' => $item['name'] ?? '',
                'percentage' => $item['percentage'] ?? '',
            ];
        } elseif (is_numeric($item)) {
            $formattedBreakdown[] = [
                'name' => is_string($k) ? ucfirst($k) : '',
                'percentage' => $item,
            ];
        }
    }
@endphp

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card-clean p-4">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h5 class="mb-1">Monthly Company Policy</h5>
                    <div class="text-secondary small">Record what the company should give for this month.</div>
                </div>
                @if($editing && $policy->credits->isNotEmpty())
                    <span class="badge text-bg-warning">Actual credit already posted</span>
                @endif
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="company_id" class="form-label">Battery Company <span class="text-danger">*</span></label>
                    <select class="form-select" name="company_id" id="company_id" required>
                        <option value="">Select company</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) old('company_id', $d['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="period_month" class="form-label">Policy Month <span class="text-danger">*</span></label>
                    <input type="month" class="form-control" name="period_month" id="period_month" value="{{ old('period_month', $d['period_month'] ?? now()->format('Y-m')) }}" required>
                </div>
                <div class="col-md-8">
                    <label for="field-title" class="form-label">Policy Title <span class="text-secondary fw-normal">(optional)</span></label>
                    <input id="field-title" type="text" class="form-control" name="title" maxlength="180" value="{{ old('title', $d['title'] ?? '') }}" placeholder="e.g. September Dealer Incentive Policy">
                </div>
            </div>

            <hr class="my-4">

            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="system_purchase_amount" class="form-label">System Purchase Reference</label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input type="text" class="form-control bg-light" id="system_purchase_amount" value="{{ number_format((float) old('system_purchase_amount', $d['system_purchase_amount'] ?? 0), 0, '.', '') }}" readonly>
                        <button type="button" class="btn btn-outline-secondary" id="refresh-basis"><i class="bi bi-arrow-repeat"></i> Refresh</button>
                    </div>
                    <div class="form-text">Purchases of this company's batteries, less purchase returns recorded in the selected month.</div>
                </div>
                <div class="col-md-6">
                    <label for="eligible_purchase_amount" class="form-label">Eligible Purchase Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input type="number" step="1" min="0" max="9999999999999" class="form-control" name="eligible_purchase_amount" id="eligible_purchase_amount" value="{{ old('eligible_purchase_amount', number_format((float) ($d['eligible_purchase_amount'] ?? 0), 0, '.', '')) }}" required>
                    </div>
                    <div class="form-text">You can change this to match the company's statement/policy if their eligible amount differs from our system reference.</div>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <label for="calculation_type" class="form-label">Incentive Type</label>
                    <select class="form-select" name="calculation_type" id="calculation_type" required>
                        <option value="percentage" @selected(old('calculation_type', $d['calculation_type'] ?? 'percentage') === 'percentage')>Percentage</option>
                        <option value="fixed" @selected(old('calculation_type', $d['calculation_type'] ?? 'percentage') === 'fixed')>Fixed Amount</option>
                    </select>
                </div>
                <div class="col-md-4" id="rate-wrap">
                    <label for="incentive_rate" class="form-label">Incentive Percentage</label>
                    <div class="input-group">
                        <input type="number" step="0.0001" min="0.0001" max="100" class="form-control" name="incentive_rate" id="incentive_rate" value="{{ old('incentive_rate', $d['incentive_rate'] ?? 0) }}">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-4" id="fixed-wrap">
                    <label for="expected_amount" class="form-label">Expected Incentive Amount</label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input type="number" step="1" min="0" max="9999999999999" class="form-control" name="expected_amount" id="expected_amount" value="{{ old('expected_amount', number_format((float) ($d['expected_amount'] ?? 0), 0, '.', '')) }}">
                    </div>
                </div>
            </div>

            <!-- Dynamic Incentive Breakdown -->
            <div class="col-12" id="breakdown-section" style="display:none;">
                <hr class="my-4">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold">Incentive Breakdown (Percentages)</h6>
                        <div class="text-secondary small">Add custom percentage parts (e.g. Cash Discount, Volume Target, Special Scheme).</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-dark" id="btn-add-breakdown">
                        <i class="bi bi-plus-circle me-1"></i>Add Incentive Percentage
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-clean align-middle mb-2" id="breakdown-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;">Incentive Name / Description</th>
                                <th style="width: 160px;">Percentage (%)</th>
                                <th style="width: 170px;">Est. Amount (Rs.)</th>
                                <th style="width: 50px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="breakdown-tbody">
                            <!-- Dynamic rows will be inserted here via JS -->
                        </tbody>
                    </table>
                </div>

                <div id="breakdown-empty-hint" class="text-center py-3 text-secondary small border border-dashed rounded bg-light" style="display: none;">
                    No breakdown items added yet. Click <strong>"Add Incentive Percentage"</strong> above to specify custom incentive parts.
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                    <div class="small text-secondary">
                        Breakdown Total: <strong id="breakdown-total" class="fs-6">0.00</strong>%
                    </div>
                    <div id="breakdown-status-badge"></div>
                </div>
            </div>

            <div class="alert alert-light border mt-4 mb-0 d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <div class="small text-secondary">Expected Incentive</div>
                    <div class="fs-4 fw-bold" id="expected-preview">Rs. 0</div>
                </div>
                <div class="small text-secondary" style="max-width:460px">Expected incentive is for tracking only. The company balance changes only when you later record an <strong>Actual Incentive Credit</strong>.</div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card-clean p-4 mb-4">
            <label for="policyStatus" class="form-label">Policy Status</label>
            <select id="policyStatus" class="form-select" name="status" required>
                <option value="open" @selected(old('status', $d['status'] ?? 'open') === 'open')>Open</option>
                <option value="closed" @selected(old('status', $d['status'] ?? 'open') === 'closed')>Closed</option>
            </select>
            <div class="form-text">Closing a policy does not remove it and does not block late company credits.</div>
        </div>

        <div class="card-clean p-4">
            <label for="field-notes" class="form-label fw-semibold">Policy Notes</label>
            <textarea id="field-notes" class="form-control" name="notes" rows="8" maxlength="5000" placeholder="Monthly scheme details, conditions, target notes, exclusions, etc.">{{ old('notes', $d['notes'] ?? '') }}</textarea>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end mt-4">
    <a href="{{ $editing ? route('incentives.show', $policy) : route('incentives.index') }}" class="btn btn-light border">Cancel</a>
    <button type="submit" class="btn btn-dark px-4"><i class="bi bi-check2-circle me-1"></i>{{ $editing ? 'Update Policy' : 'Save Policy' }}</button>
</div>

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(() => {
    const type = document.getElementById('calculation_type');
    const eligible = document.getElementById('eligible_purchase_amount');
    const rate = document.getElementById('incentive_rate');
    const fixed = document.getElementById('expected_amount');
    const rateWrap = document.getElementById('rate-wrap');
    const fixedWrap = document.getElementById('fixed-wrap');
    const preview = document.getElementById('expected-preview');
    const system = document.getElementById('system_purchase_amount');
    const company = document.getElementById('company_id');
    const month = document.getElementById('period_month');
    const refresh = document.getElementById('refresh-basis');

    // Dynamic Breakdown Elements
    const breakdownSection = document.getElementById('breakdown-section');
    const breakdownTable = document.getElementById('breakdown-table');
    const breakdownTbody = document.getElementById('breakdown-tbody');
    const breakdownEmptyHint = document.getElementById('breakdown-empty-hint');
    const breakdownTotal = document.getElementById('breakdown-total');
    const breakdownStatusBadge = document.getElementById('breakdown-status-badge');
    const btnAddBreakdown = document.getElementById('btn-add-breakdown');

    const initialBreakdownData = @json($formattedBreakdown);

    let breakdownRowIndex = 0;

    const money = value => new Intl.NumberFormat('en-PK', {minimumFractionDigits: 0, maximumFractionDigits: 0}).format(Number(value || 0));

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function addBreakdownRow(name = '', percentage = '') {
        const idx = breakdownRowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'breakdown-row';
        tr.dataset.index = idx;

        tr.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm breakdown-name" name="breakdown[${idx}][name]" value="${escapeHtml(name)}" placeholder="e.g. Cash Discount, Target Bonus" maxlength="120">
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="100" class="form-control breakdown-percent" name="breakdown[${idx}][percentage]" value="${percentage !== '' && percentage !== null ? percentage : ''}" placeholder="0.00">
                    <span class="input-group-text">%</span>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rs.</span>
                    <input type="text" class="form-control bg-light breakdown-amount-preview text-end" value="0" readonly>
                </div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1 btn-remove-breakdown" title="Remove row">
                    <i class="bi bi-trash3"></i>
                </button>
            </td>
        `;

        breakdownTbody.appendChild(tr);

        const percentInput = tr.querySelector('.breakdown-percent');
        const removeBtn = tr.querySelector('.btn-remove-breakdown');

        percentInput.addEventListener('input', updateBreakdownCalculations);
        removeBtn.addEventListener('click', () => {
            tr.remove();
            updateBreakdownCalculations();
        });

        updateBreakdownCalculations();
    }

    function updateBreakdownCalculations() {
        const rows = breakdownTbody.querySelectorAll('.breakdown-row');
        const eligibleVal = Number(eligible.value || 0);
        let totalPercent = 0;

        if (rows.length === 0) {
            breakdownEmptyHint.style.display = '';
            breakdownTable.style.display = 'none';
        } else {
            breakdownEmptyHint.style.display = 'none';
            breakdownTable.style.display = '';
        }

        rows.forEach(tr => {
            const percentInput = tr.querySelector('.breakdown-percent');
            const amountInput = tr.querySelector('.breakdown-amount-preview');
            const pVal = parseFloat(percentInput.value) || 0;
            totalPercent += pVal;
            const rowAmount = Math.round((eligibleVal * pVal) / 100);
            amountInput.value = money(rowAmount);
        });

        breakdownTotal.textContent = totalPercent.toFixed(2);

        const rateVal = parseFloat(rate.value) || 0;
        if (rows.length > 0) {
            const diff = totalPercent - rateVal;
            if (Math.abs(diff) <= 0.001) {
                breakdownStatusBadge.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Matches overall rate (${rateVal}%)</span>`;
            } else if (diff > 0) {
                breakdownStatusBadge.innerHTML = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-exclamation-triangle me-1"></i>Exceeds overall rate by ${diff.toFixed(2)}%</span>`;
            } else {
                breakdownStatusBadge.innerHTML = `<span class="badge bg-info-subtle text-info border border-info-subtle"><i class="bi bi-info-circle me-1"></i>Remaining: ${Math.abs(diff).toFixed(2)}%</span>`;
            }
        } else {
            breakdownStatusBadge.innerHTML = '';
        }
    }

    function updateExpected() {
        const isPercentage = type.value === 'percentage';
        rateWrap.style.display = isPercentage ? '' : 'none';
        fixedWrap.style.display = isPercentage ? 'none' : '';
        rate.required = isPercentage;
        fixed.required = !isPercentage;
        const amount = isPercentage
            ? (Number(eligible.value || 0) * Number(rate.value || 0) / 100)
            : Number(fixed.value || 0);
        preview.textContent = 'Rs. ' + money(amount);
        updateBreakdownVisibility();
        updateBreakdownCalculations();
    }

    function updateBreakdownVisibility() {
        const show = type.value === 'percentage';
        breakdownSection.style.display = show ? '' : 'none';
    }

    async function refreshBasis(copyToEligible = false) {
        if (!company.value || !month.value) return;
        refresh.disabled = true;
        const oldText = refresh.innerHTML;
        refresh.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const params = new URLSearchParams({company_id: company.value, period_month: month.value});
            const response = await fetch(`{{ route('incentives.purchase-basis') }}?${params.toString()}`, {headers: {'Accept': 'application/json'}});
            if (!response.ok) throw new Error('Unable to calculate purchase reference.');
            const data = await response.json();
            system.value = Number(data.amount || 0).toFixed(0);
            if (copyToEligible || Number(eligible.value || 0) === 0) {
                eligible.value = Number(data.amount || 0).toFixed(0);
                updateExpected();
            }
        } catch (error) {
            alert(error.message || 'Unable to calculate purchase reference.');
        } finally {
            refresh.disabled = false;
            refresh.innerHTML = oldText;
        }
    }

    // Populate initial breakdown rows
    if (Array.isArray(initialBreakdownData) && initialBreakdownData.length > 0) {
        initialBreakdownData.forEach(item => {
            addBreakdownRow(item.name || '', item.percentage || '');
        });
    } else {
        updateBreakdownCalculations();
    }

    btnAddBreakdown.addEventListener('click', () => {
        addBreakdownRow('', '');
    });

    [type, eligible, rate, fixed].forEach(el => el?.addEventListener('input', updateExpected));
    type.addEventListener('change', updateExpected);
    refresh.addEventListener('click', () => refreshBasis(true));
    [company, month].forEach(el => el.addEventListener('change', () => refreshBasis(false)));

    updateExpected();
})();
</script>
@endpush
