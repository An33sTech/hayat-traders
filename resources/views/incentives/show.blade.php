@extends('layouts.app')
@section('title', 'Company Policy')
@section('page_heading', 'Company Incentives')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="page-title mb-0">{{ $policy->company->name }} · {{ $policy->period_month->format('F Y') }}</h1>
                <span
                    class="badge {{ $policy->status === 'open' ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ ucfirst($policy->status) }}</span>
            </div>
            <div class="page-subtitle">{{ $policy->title ?: 'Monthly company incentive policy' }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('incentives.index') }}" class="btn btn-light border"><i
                    class="bi bi-arrow-left me-1"></i>Back</a>
            @if (auth()->user()->hasPermission('incentives.manage'))
                <a href="{{ route('incentives.edit', $policy) }}" class="btn btn-outline-dark"><i
                        class="bi bi-pencil me-1"></i>Edit Policy</a>
            @endif
        </div>
    </div>

    <div class="alert alert-info border-0 mb-4">
        <i class="bi bi-info-circle me-1"></i>
        <strong>Expected incentive does not change the company balance.</strong> The company ledger is adjusted only when an
        actual credit is recorded below.
    </div>

    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-xl-3">
                <div class="small text-secondary">Eligible Purchases</div>
                <div class="fw-bold fs-5">Rs. {{ number_format((float) $policy->eligible_purchase_amount, 0) }}</div>
                <div class="small text-secondary">System ref: Rs.
                    {{ number_format((float) $policy->system_purchase_amount, 0) }}</div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="small text-secondary">Expected Incentive</div>
                <div class="fw-bold fs-5">Rs. {{ number_format((float) $policy->expected_amount, 0) }}</div>
                <div class="small text-secondary">
                    {{ $policy->calculation_type === 'percentage' ? rtrim(rtrim(number_format((float) $policy->incentive_rate, 4, '.', ''), '0'), '.') . '%' : 'Fixed amount policy' }}
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="small text-secondary">Actually Credited</div>
                <div class="fw-bold fs-5 text-success">Rs. {{ number_format($policy->received_amount, 0) }}</div>
                <div class="small text-secondary">Posted to company ledger</div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="small text-secondary">Still Pending</div>
                <div class="fw-bold fs-5 {{ $policy->pending_amount > 0 ? 'text-danger' : 'text-success' }}">Rs.
                    {{ number_format($policy->pending_amount, 0) }}</div>
                <div class="small text-secondary">
                    {{ $policy->excess_amount > 0 ? 'Extra received: Rs. ' . number_format($policy->excess_amount, 0) : ($policy->pending_amount > 0 ? 'Follow up with company' : 'Expected amount received') }}
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card-clean mb-4">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Policy Details</div>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-secondary">Battery Company</div>
                            <div class="fw-semibold">{{ $policy->company->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-secondary">Policy Month</div>
                            <div class="fw-semibold">{{ $policy->period_month->format('F Y') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-secondary">Current Company Position</div>
                            <div class="fw-semibold">
                                @if ($policy->company->current_balance > 0)
                                    To Pay Rs. {{ number_format($policy->company->current_balance, 0) }}
                                @elseif($policy->company->current_balance < 0)
                                    Company Owes Us Rs. {{ number_format(abs($policy->company->current_balance), 0) }}
                                @else
                                    Settled
                                @endif
                            </div>
                        </div>
                        @if (count($policy->normalized_breakdown) > 0)
                            <div class="col-12">
                                <div class="small text-secondary mb-2 fw-semibold">Incentive Breakdown</div>
                                <div class="table-responsive border rounded-3">
                                    <table class="table table-clean align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Component</th>
                                                <th class="text-end">Percentage</th>
                                                <th class="text-end">Est. Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($policy->normalized_breakdown as $item)
                                                @php
                                                    $rowAmt = round(
                                                        ((float) $policy->eligible_purchase_amount *
                                                            (float) $item['percentage']) /
                                                            100,
                                                        0,
                                                    );
                                                @endphp
                                                <tr>
                                                    <td class="fw-medium">{{ $item['name'] ?: 'Incentive Part' }}</td>
                                                    <td class="text-end fw-semibold">
                                                        {{ rtrim(rtrim(number_format((float) $item['percentage'], 4, '.', ''), '0'), '.') }}%
                                                    </td>
                                                    <td class="text-end text-secondary">Rs. {{ number_format($rowAmt, 0) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                        @if ($policy->notes)
                            <div class="col-12">
                                <div class="small text-secondary">Policy Notes</div>
                                <div class="mt-1" style="white-space:pre-line">{{ $policy->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-clean">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Actual Incentive Credits</div>
                        <div class="small text-secondary">The policy month stays {{ $policy->period_month->format('F Y') }}
                            even if the company credits it later.</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean mb-0">
                        <thead>
                            <tr>
                                <th>Credit Date</th>
                                <th>Reference</th>
                                <th class="text-end">Amount</th>
                                <th>Status</th>
                                <th>Entered By</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($policy->credits->sortByDesc('id') as $credit)
                                <tr class="{{ $credit->status === 'voided' ? 'text-secondary' : '' }}">
                                    <td>{{ $credit->credit_date?->format('d M Y') }}</td>
                                    <td>{{ $credit->reference_no ?: '—' }}</td>
                                    <td
                                        class="text-end fw-semibold {{ $credit->status === 'voided' ? 'text-decoration-line-through' : 'text-success' }}">
                                        Rs. {{ number_format((float) $credit->amount, 0) }}</td>
                                    <td><span
                                            class="badge {{ $credit->status === 'posted' ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ ucfirst($credit->status) }}</span>
                                        @if ($credit->status === 'voided')
                                            <div class="small mt-1">{{ $credit->void_reason }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $credit->creator?->name ?? 'System' }}</td>
                                    <td class="text-end">
                                        @if ($credit->status === 'posted' && auth()->user()->hasPermission('incentives.post'))
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#void-credit-{{ $credit->id }}">Void</button>
                                        @elseif($credit->status === 'pending' && auth()->user()->hasPermission('incentives.post'))
                                            <form method="POST"
                                                action="{{ route('incentives.credits.confirm', [$policy, $credit]) }}"
                                                class="d-inline"
                                                data-confirm="Confirm this incentive credit? This will post it to the ledger."
                                                data-confirm-title="Confirm Incentive Credit">
                                                @csrf @include('components.financial-operation-key')
                                                <button type="submit"
                                                    class="btn btn-sm btn-outline-success">Confirm</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @if ($credit->status === 'posted' && auth()->user()->hasPermission('incentives.post'))
                                    <tr class="collapse" id="void-credit-{{ $credit->id }}">
                                        <td colspan="6" class="bg-light">
                                            <form method="POST"
                                                action="{{ route('incentives.credits.void', [$policy, $credit]) }}"
                                                class="d-flex gap-2 align-items-end"
                                                data-confirm="An equal reversal will be posted to the company ledger. Continue?"
                                                data-confirm-title="Void Incentive Credit">
                                                @csrf @include('components.financial-operation-key')
                                                <div class="flex-grow-1"><label for="void-credit-reason-{{ $credit->id }}" class="form-label small">Reason for
                                                        voiding</label><input id="void-credit-reason-{{ $credit->id }}" type="text" name="void_reason"
                                                        class="form-control" minlength="3" maxlength="1000" required
                                                        placeholder="Explain why this credit is being reversed"></div>
                                                <button class="btn btn-danger">Confirm Void</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-empty-state title="No actual incentive has been credited yet." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            @if (auth()->user()->hasPermission('incentives.post'))
                <div class="card-clean p-4 mb-4">
                    <h5 class="mb-1">Record Actual Company Credit</h5>
                    <div class="small text-secondary mb-3">Use this only when the company actually credits the incentive.
                        This will reduce the company's payable balance.</div>
                    <form method="POST" action="{{ route('incentives.credits.store', $policy) }}">
                        @csrf @include('components.financial-operation-key')
                        <div class="mb-3"><label for="field-credit-date" class="form-label">Credit Date <span
                                    class="text-danger">*</span></label><input id="field-credit-date" type="date" class="form-control"
                                name="credit_date" min="{{ $policy->period_month->format('Y-m-d') }}"
                                value="{{ old('credit_date', now()->format('Y-m-d')) }}" required></div>
                        <div class="mb-3"><label for="field-amount" class="form-label">Amount Credited <span
                                    class="text-danger">*</span></label>
                            <div class="input-group"><span class="input-group-text">Rs.</span><input id="field-amount" type="number"
                                    step="1" min="1" max="9999999999999" class="form-control"
                                    name="amount"
                                    value="{{ old('amount', $policy->pending_amount > 0 ? number_format($policy->pending_amount, 0, '.', '') : '') }}"
                                    required></div>
                        </div>
                        <div class="mb-3"><label for="field-reference-no" class="form-label">Company Reference <span
                                    class="text-secondary fw-normal">(optional)</span></label><input id="field-reference-no" type="text"
                                class="form-control" name="reference_no" maxlength="120"
                                value="{{ old('reference_no') }}" placeholder="Credit note / statement reference"></div>
                        <div class="mb-3"><label for="field-notes" class="form-label">Notes</label>
                            <textarea id="field-notes" class="form-control" name="notes" rows="3" maxlength="3000">{{ old('notes') }}</textarea>
                        </div>
                        <button class="btn btn-dark w-100"><i class="bi bi-check2-circle me-1"></i>Post Actual
                            Credit</button>
                    </form>
                </div>
            @endif

            <div class="card-clean p-4">
                <h5 class="mb-3">How This Works</h5>
                <div class="d-grid gap-3 small">
                    <div>
                        <div class="fw-semibold">1. Monthly policy</div>
                        <div class="text-secondary">Record what the company should give for January, February, March, etc.
                        </div>
                    </div>
                    <div>
                        <div class="fw-semibold">2. Expected amount stays pending</div>
                        <div class="text-secondary">It appears in incentive reports but does not change the company ledger.
                        </div>
                    </div>
                    <div>
                        <div class="fw-semibold">3. Company credits later</div>
                        <div class="text-secondary">Record the actual credit on the date it appears in the company account.
                        </div>
                    </div>
                    <div>
                        <div class="fw-semibold">4. Company balance updates</div>
                        <div class="text-secondary">Only the actual credited amount reduces the amount Hayat Traders has to
                            pay.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
