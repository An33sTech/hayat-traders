@extends('layouts.app')
@section('title', 'Claim ' . $claim->claim_number)
@section('page_heading', 'Claim ' . $claim->claim_number)
@section('content')
@php
    $user = auth()->user();
    $canEdit = $claim->isOpen() && $user->hasPermission('claims.create');
    $canSettle = $claim->isOpen() && $user->hasPermission('claims.settle');
    $replacementProducts = $allReplacementProducts->filter(fn ($product) => $product->current_stock > 0);
    $canReplace = $claim->isOpen() && !$claim->replacement_issued && $replacementProducts->isNotEmpty() && $user->hasPermission('claims.replace');
    $canPrintSettlement = $user->hasPermission('claims.print') && in_array($claim->status, ['settled', 'rejected'], true);
@endphp
<x-record-header :title="$claim->claim_number" :back-url="route('claims.index')" back-label="Back to Claims Register">
    <x-slot:status><span class="badge {{ $claim->status_badge_class }}">{{ $claim->status_label }}</span></x-slot:status>
    <x-slot:subtitle>Intake date {{ $claim->claim_date?->format('d M Y') }} &middot; Created by {{ $claim->creator->name ?? 'System' }}</x-slot:subtitle>
    <x-slot:actions>
        @if ($canEdit)
            <a href="{{ route('claims.edit', $claim) }}" class="btn {{ $canSettle || $canReplace ? 'btn-outline-secondary' : 'btn-primary' }}">
                <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit Claim
            </a>
        @endif
        @if ($user->hasPermission('claims.print'))
            <a href="{{ route('claims.print', $claim) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>Print
            </a>
        @endif
        @if ($canPrintSettlement)
            <a href="{{ route('claims.settlement-print', $claim) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-file-earmark-check me-1" aria-hidden="true"></i>Print Settlement
            </a>
        @endif
        @if ($canReplace)
            <button type="button" class="btn {{ $canSettle ? 'btn-outline-secondary' : 'btn-primary' }}" data-bs-toggle="modal" data-bs-target="#issueReplacementModal">
                <i class="bi bi-battery-charging me-1" aria-hidden="true"></i>Issue Replacement
            </button>
        @endif
        @if ($canSettle)
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#settleModal">
                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Process Company Decision
            </button>
        @endif
        @if ($canEdit)
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Cancel Claim
            </button>
        @endif
    </x-slot:actions>
</x-record-header>

<div class="card-clean p-3 mb-4">
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3"><div class="small text-secondary">Original sale</div>
            @if ($claim->saleItem)
                @if ($user->hasPermission('sales.view'))
                    <a href="{{ route('sales.show', $claim->saleItem->sale) }}">{{ $claim->saleItem->sale->invoice_number }}</a>
                @else {{ $claim->saleItem->sale->invoice_number }} @endif
            @else Invoice unavailable @endif
            @if ($claim->identification_note)<div class="small text-secondary">{{ $claim->identification_note }}</div>@endif
        </div>
        <div class="col-sm-6 col-xl-3"><div class="small text-secondary">Customer handover</div>
            <strong>{{ $claim->status === 'cancelled' ? 'Cancelled' : ($claim->replacement_issued ? 'Replacement handed over' : 'No replacement issued') }}</strong>
            @if ($claim->replacement_serial)<div class="small">Serial {{ $claim->replacement_serial }}</div>@endif
        </div>
        <div class="col-sm-6 col-xl-3"><div class="small text-secondary">Defective battery</div><strong>{{ $claim->location_label }}</strong>
            @if ($claim->defective_return_date)<div class="small">Received {{ $claim->defective_return_date }}</div>@endif
            @if ($claim->dispatch && $user->hasPermission('claims.dispatch'))<div><a href="{{ route('claim-dispatches.show', $claim->dispatch) }}">{{ $claim->dispatch->dispatch_number }}</a></div>@endif
        </div>
        <div class="col-sm-6 col-xl-3"><div class="small text-secondary">Company recovery</div><strong>{{ $claim->recovery_label }}</strong>
            @if ($claim->company_credit_reference)<div class="small">Credit note {{ $claim->company_credit_reference }}</div>@endif
            @if ($claim->fresh_serial)<div class="small">Received serial {{ $claim->fresh_serial }}</div>@endif
        </div>
    </div>
</div>
@if ($claim->rejected_disposition === 'awaiting_return' && $user->hasPermission('claims.settle'))
    <form method="POST" action="{{ route('claims.defective-return', $claim) }}" class="card-clean p-3 mb-4">
        @csrf @include('components.financial-operation-key')
        <h2 class="h6 fw-bold">Receive rejected battery from company</h2>
        <div class="row g-2 align-items-end">
            <label class="col-md-3 form-label">Received on<input name="return_date" class="form-control" type="date" min="{{ $claim->settlement_date->toDateString() }}" value="{{ now()->toDateString() }}" required></label>
            <label class="col-md-3 form-label">Disposition<select name="disposition" class="form-select" required>
                <option value="">Select disposition</option><option value="scrap">Move to scrap</option>
                <option value="returned_to_customer">Returned to customer</option><option value="disposed">Disposed</option>
            </select></label>
            <label class="col-md-3 form-label">Weight if scrapped (kg)<input type="number" min="0.001" step="0.001" name="scrap_weight_kg" class="form-control"></label>
            <div class="col-auto mb-2"><button class="btn btn-primary">Record physical return</button></div>
        </div>
    </form>
@endif

<div class="row g-4 mb-4">
    {{-- Defective Battery & Replacement Battery --}}
    <div class="col-lg-8">
        {{-- Defective Battery Card --}}
        <div class="card-clean mb-4 shadow-sm">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <div class="fw-bold text-dark"><i class="bi bi-battery me-2 text-danger"></i>Defective Battery (Received from Customer)</div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Defective / Claim Stock</span>
            </div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-secondary small">Battery Model</div>
                        <div class="h5 fw-bold text-dark mb-0">{{ $claim->product->model }}</div>
                        <div class="small text-muted">{{ $claim->product->capacity_display }} · {{ $claim->product->voltage_display }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary small">Battery Company</div>
                        <div class="h5 fw-bold text-dark mb-0">{{ $claim->company->name }}</div>
                        <div class="small text-muted">Claim belongs to {{ $claim->company->name }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary small">Serial Number</div>
                        <div class="fw-semibold font-monospace text-dark">{{ $claim->serial_number ?: 'Not provided' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary small">Warranty Card #</div>
                        <div class="fw-semibold font-monospace text-dark">{{ $claim->warranty_card_no ?: 'Not provided' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary small">Original Purchase Date</div>
                        <div class="fw-semibold">{{ $claim->battery_purchase_date?->format('d M Y') ?? 'Unknown' }}</div>
                    </div>
                    <div class="col-12">
                        <div class="text-secondary small">Defect Description / Fault Reported</div>
                        <div class="p-2 bg-light rounded text-dark mt-1">
                            {{ $claim->defect_description ?: 'No specific defect description entered.' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Replacement Battery Card --}}
        <div class="card-clean mb-4 shadow-sm border-start border-4 {{ $claim->replacement_issued ? 'border-success' : 'border-secondary' }}">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <div class="fw-bold text-dark"><i class="bi bi-battery-charging me-2 text-success"></i>Replacement Battery Issued to Customer</div>
                @if($claim->replacement_issued)
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Stock Deducted & Issued</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Not Issued Yet</span>
                @endif
            </div>
            <div class="p-3">
                @if($claim->replacement_issued && $claim->replacementProduct)
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="text-secondary small">Replacement Model</div>
                            <div class="h5 fw-bold text-success mb-0">{{ $claim->replacementProduct->model }}</div>
                            <div class="small text-muted">{{ $claim->replacementProduct->company?->name }} · {{ $claim->replacementProduct->capacity_display }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-secondary small">Issuance Timestamp</div>
                            <div class="fw-semibold text-dark">{{ $claim->replacement_issued_at?->format('d M Y, h:i A') }}</div>
                            <div class="small text-muted">Stock reduced from sellable inventory</div>
                        </div>
                    </div>
                @else
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="text-muted">
                            <i class="bi bi-hourglass-split me-1 text-secondary"></i> No replacement has been handed over yet. Customer battery is in Claim Stock for testing or company approval.
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Settlement / Decision Details Card (if settled or rejected) --}}
        @if(in_array($claim->status, ['settled', 'rejected']))
            <div class="card-clean mb-4 shadow-sm border-start border-4 {{ $claim->status === 'settled' ? 'border-success' : 'border-danger' }}">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="fw-bold text-dark">
                        <i class="bi {{ $claim->status === 'settled' ? 'bi-patch-check text-success' : 'bi-x-circle text-danger' }} me-2"></i>
                        Company Decision & Settlement Details
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge {{ $claim->status_badge_class }}">{{ $claim->status_label }}</span>
                    </div>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="text-secondary small">Settlement Decision</div>
                            <div class="fw-bold text-dark">{{ ucfirst(str_replace('_', ' ', $claim->settlement_type)) }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-secondary small">Decision Date</div>
                            <div class="fw-semibold text-dark">{{ $claim->settlement_date?->format('d M Y') }}</div>
                        </div>
                        @if($claim->settlement_type === 'company_credit')
                            <div class="col-sm-4">
                                <div class="text-secondary small">Accepted Credit Amount</div>
                                <div class="h5 fw-bold text-success mb-0">Rs. {{ number_format((float) $claim->company_accepted_amount, 0) }}</div>
                                <div class="small text-muted">Debited to {{ $claim->company->name }} account</div>
                            </div>
                        @elseif($claim->settlement_type === 'fresh_battery')
                            <div class="col-sm-4">
                                <div class="text-secondary small">Fresh Unit Received</div>
                                <div class="h5 fw-bold text-success mb-0">{{ $claim->settlementFreshProduct?->model }}</div>
                                <div class="small text-muted">+1 unit added back to sellable stock</div>
                            </div>
                        @elseif($claim->settlement_type === 'rejected')
                            <div class="col-sm-4">
                                <div class="text-secondary small">Battery Disposition</div>
                                <div class="fw-bold text-danger">{{ ucfirst(str_replace('_', ' ', $claim->rejected_disposition ?? '')) }}</div>
                                @if($claim->scrap_weight_kg)
                                    <div class="small text-muted">{{ $claim->scrap_weight_kg }} kg scrap added</div>
                                @endif
                            </div>
                            <div class="col-12">
                                <div class="text-secondary small">Company Rejection Reason</div>
                                <div class="p-2 bg-danger-subtle text-danger rounded mt-1">
                                    {{ $claim->rejection_reason }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Customer & Financial Summary --}}
    <div class="col-lg-4">
        {{-- Customer Info Card --}}
        <div class="card-clean mb-4 shadow-sm">
            <div class="p-3 border-bottom">
                <div class="fw-bold text-dark"><i class="bi bi-person me-2 text-primary"></i>Customer Information</div>
            </div>
            <div class="p-3">
                @if($claim->customer)
                    <div class="h5 fw-bold text-dark mb-1">
                        @if ($user->hasPermission('customers.view'))
                            <a href="{{ route('customers.show', $claim->customer) }}" class="text-decoration-none">
                                {{ $claim->customer->business_name ?: $claim->customer->name }}
                            </a>
                        @else
                            {{ $claim->customer->business_name ?: $claim->customer->name }}
                        @endif
                    </div>
                    @if($claim->customer->business_name && $claim->customer->name)
                        <div class="small text-secondary">{{ $claim->customer->name }}</div>
                    @endif
                    @if($claim->customer->mobile)
                        <div class="small text-secondary mt-1"><i class="bi bi-telephone me-1"></i>{{ $claim->customer->mobile }}</div>
                    @endif
                    @if($claim->customer->address)
                        <div class="small text-muted mt-1"><i class="bi bi-geo-alt me-1"></i>{{ $claim->customer->address }}</div>
                    @endif
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-secondary">Account Balance:</span>
                        <span class="fw-bold {{ $claim->customer->current_balance > 0 ? 'text-danger' : ($claim->customer->current_balance < 0 ? 'text-success' : 'text-dark') }}">
                            Rs. {{ number_format(abs($claim->customer->current_balance), 0) }} {{ $claim->customer->balance_label }}
                        </span>
                    </div>
                @else
                    <div class="h5 fw-bold text-dark mb-1">{{ $claim->customer_name ?: 'Walk-in / Cash Guest' }}</div>
                    <span class="badge bg-secondary-subtle text-secondary border">Walk-in / Cash Guest</span>
                    @if($claim->customer_phone)
                        <div class="small text-secondary mt-2"><i class="bi bi-telephone me-1"></i>{{ $claim->customer_phone }}</div>
                    @endif
                @endif
            </div>
        </div>

        {{-- Financials / Charges Card --}}
        <div class="card-clean mb-4 shadow-sm">
            <div class="p-3 border-bottom">
                <div class="fw-bold text-dark"><i class="bi bi-cash-coin me-2 text-success"></i>Claim Invoice & Charges</div>
            </div>
            <div class="p-3">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Charge Type:</span>
                    <span class="fw-semibold text-dark">{{ ucfirst(str_replace('_', ' ', $claim->charges_type)) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Amount:</span>
                    <span class="fw-bold h5 mb-0 {{ $claim->charges_type === 'charge_customer' ? 'text-primary' : ($claim->charges_type === 'refund_customer' ? 'text-danger' : 'text-dark') }}">
                        Rs. {{ number_format((float) $claim->charges_amount, 0) }}
                    </span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Payment Method:</span>
                    <span class="fw-medium text-dark">{{ $claim->payment_method ? ucfirst(str_replace('_', ' ', $claim->payment_method)) : '—' }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Payment Status:</span>
                    <span class="badge {{ $claim->payment_status === 'paid' ? 'bg-success-subtle text-success' : ($claim->payment_status === 'ledger_posted' ? 'bg-primary-subtle text-primary' : 'bg-light text-dark') }}">
                        {{ ucfirst(str_replace('_', ' ', $claim->payment_status)) }}
                    </span>
                </div>

                @if($claim->notes)
                    <hr class="my-2">
                    <div class="text-secondary small">Notes:</div>
                    <div class="small text-dark mt-1">{{ $claim->notes }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Modal 1: Issue Replacement Battery --}}
@if ($canReplace)
<div class="modal fade" id="issueReplacementModal" tabindex="-1" aria-labelledby="issueReplacementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('claims.issue-replacement', $claim) }}" class="modal-content">
            @csrf @include('components.financial-operation-key')
            <div class="modal-header">
                <h5 class="modal-title" id="issueReplacementModalLabel"><i class="bi bi-battery-charging me-2 text-success"></i>Issue Replacement Battery</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary small">Select a fresh battery from sellable stock to hand over to the customer. This will deduct 1 unit from your sellable battery inventory.</p>

                <div class="mb-3">
                    <label for="field-replacement-product-id" class="form-label small text-secondary mb-1">Select Replacement Model <span class="text-danger">*</span></label>
                    <select id="field-replacement-product-id" class="form-select" name="replacement_product_id" required>
                        <option value="">Select Battery...</option>
                        @foreach($replacementProducts as $prod)
                            <option value="{{ $prod->id }}" @selected($prod->id == $claim->product_id)>
                                {{ $prod->company?->name }} · {{ $prod->model }} (Stock: {{ $prod->current_stock }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="issuedSerial" class="form-label">Replacement serial, if available</label>
                    <input id="issuedSerial" class="form-control mb-3" name="replacement_serial" maxlength="100">
                    <label for="field-movement-date" class="form-label small text-secondary mb-1">Movement Date <span class="text-danger">*</span></label>
                    <input id="field-movement-date" type="date" class="form-control" name="movement_date" value="{{ now()->toDateString() }}" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Go back</button>
                <button type="submit" class="btn btn-success fw-semibold">Issue Replacement</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal 2: Process Company Decision / Settle --}}
@if ($canSettle)
<div class="modal fade" id="settleModal" tabindex="-1" aria-labelledby="settleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" action="{{ route('claims.settle', $claim) }}" class="modal-content">
            @csrf @include('components.financial-operation-key')
            <div class="modal-header">
                <h5 class="modal-title" id="settleModalLabel"><i class="bi bi-check2-circle me-2 text-primary"></i>Process Company Decision ({{ $claim->company->name }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="field-settlement-date" class="form-label small text-secondary mb-1">Settlement Date <span class="text-danger">*</span></label>
                        <input id="field-settlement-date" type="date" class="form-control" name="settlement_date" value="{{ now()->toDateString() }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="modalSettlementType" class="form-label small text-secondary mb-1">Company Decision <span class="text-danger">*</span></label>
                        <select class="form-select fw-semibold" name="settlement_type" id="modalSettlementType" required>
                            <option value="company_credit">Accepted: Company Account Credit Note</option>
                            <option value="fresh_battery">Accepted: Fresh Replacement Battery Returned</option>
                            <option value="rejected">Rejected by Company</option>
                        </select>
                    </div>
                </div>

                {{-- Option 1: Company Credit --}}
                <div id="sectionCredit" class="p-3 bg-light rounded border mb-3">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-credit-card me-1 text-success"></i>Company Account Credit</div>
                    <div class="text-muted small mb-3">Entering an accepted amount directly debits the {{ $claim->company->name }} ledger, reducing your payable balance.</div>

                    <label for="creditRef" class="form-label">Company credit-note reference</label>
                    <input id="creditRef" name="company_credit_reference" maxlength="100" class="form-control mb-2">
                    <label for="field-company-accepted-amount" class="form-label small text-secondary mb-1">Accepted Credit Amount (Rs.) <span class="text-danger">*</span></label>
                    <input id="field-company-accepted-amount" type="number" step="1" min="1" class="form-control form-control-lg fw-bold" name="company_accepted_amount" placeholder="e.g. 14500" value="{{ old('company_accepted_amount') }}">
                </div>

                {{-- Option 2: Fresh Battery --}}
                <div id="sectionFreshBattery" class="p-3 bg-light rounded border mb-3" style="display: none;">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-box-arrow-in-down me-1 text-primary"></i>Fresh Battery Returned by Company</div>
                    <div class="text-muted small mb-3">Receiving a fresh replacement battery increments sellable stock for that model by 1.</div>

                    <label for="freshSerial" class="form-label">Received battery serial</label>
                    <input id="freshSerial" name="fresh_serial" maxlength="100" class="form-control mb-2">
                    <label for="freshBatterySelect" class="form-label small text-secondary mb-1">Fresh Battery Model Received <span class="text-danger">*</span></label>
                    <select class="form-select" name="settlement_fresh_product_id" id="freshBatterySelect">
                        @foreach($availableProducts as $prod)
                            <option value="{{ $prod->id }}" @selected($prod->id == $claim->product_id)>
                                {{ $prod->model }} ({{ $prod->capacity_display }} {{ $prod->voltage_display }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Option 3: Rejection --}}
                <div id="sectionRejected" class="p-3 bg-danger-subtle rounded border border-danger-subtle mb-3" style="display: none;">
                    <div class="fw-semibold text-danger mb-1"><i class="bi bi-x-octagon me-1"></i>Company Rejection Handling</div>
                    <div class="text-secondary small mb-3">Specify why the battery company rejected warranty coverage and what was done with the defective battery.</div>

                    <div class="mb-3">
                        <label for="field-rejection-reason" class="form-label small text-secondary mb-1">Company Rejection Reason <span class="text-danger">*</span></label>
                        <input id="field-rejection-reason" type="text" class="form-control" name="rejection_reason" placeholder="e.g. Physical terminal damage, warranty card expired, acid contaminated">
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label for="dispositionSelect" class="form-label small text-secondary mb-1">Defective Battery Disposition <span class="text-danger">*</span></label>
                            <select class="form-select" name="rejected_disposition" id="dispositionSelect">
                                <option value="awaiting_return">With company - awaiting physical return</option>
                                <option value="company_retained">Company retained battery</option>
                                <option value="scrap">Move to Scrap Stock</option>
                                <option value="returned_to_customer">Returned to Customer</option>
                                <option value="disposed">Discarded / Disposed</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="scrapWeightDiv">
                            <label for="field-scrap-weight-kg" class="form-label small text-secondary mb-1">Battery Scrap Weight (kg)</label>
                            <input id="field-scrap-weight-kg" type="number" step="0.1" min="0" class="form-control" name="scrap_weight_kg" placeholder="e.g. 12.5">
                            <div class="form-text">Will increase your Scrap Stock weight at Rs. 0 cost.</div>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <label for="field-notes" class="form-label small text-secondary mb-1">Settlement Remarks</label>
                    <textarea id="field-notes" class="form-control" name="notes" rows="2" placeholder="Any additional notes from the company or inspector..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Go back</button>
                <button type="submit" class="btn btn-primary fw-semibold">Save Company Decision</button>
            </div>
        </form>
    </div>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function() {
    const modalSettlementType = document.getElementById('modalSettlementType');
    const sectionCredit = document.getElementById('sectionCredit');
    const sectionFreshBattery = document.getElementById('sectionFreshBattery');
    const sectionRejected = document.getElementById('sectionRejected');
    const dispositionSelect = document.getElementById('dispositionSelect');
    const scrapWeightDiv = document.getElementById('scrapWeightDiv');

    function syncDecisionUI() {
        const type = modalSettlementType.value;
        sectionCredit.style.display = type === 'company_credit' ? 'block' : 'none';
        sectionFreshBattery.style.display = type === 'fresh_battery' ? 'block' : 'none';
        sectionRejected.style.display = type === 'rejected' ? 'block' : 'none';
        for (const section of [sectionCredit, sectionFreshBattery, sectionRejected]) {
            section.querySelectorAll('input, select').forEach(input => input.disabled = section.style.display === 'none');
        }
    }

    function syncDisposition() {
        if (dispositionSelect) {
            scrapWeightDiv.style.display = dispositionSelect.value === 'scrap' ? 'block' : 'none';
        }
    }

    modalSettlementType.addEventListener('change', syncDecisionUI);
    if (dispositionSelect) {
        dispositionSelect.addEventListener('change', syncDisposition);
    }

    syncDecisionUI();
    syncDisposition();
});
</script>
@endif

@if ($canEdit)
    <x-reason-dialog id="cancelModal" title="Cancel Claim" :reference="$claim->claim_number"
        :action="route('claims.cancel', $claim)" confirm-label="Cancel Claim" reason-name="cancel_reason">
        @if ($claim->replacement_issued)
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="handover_reversed" value="1" required> I received the replacement back in sellable condition and reversed any counter payment.</label>
        @endif
        Cancellation reverses the linked stock, payments and ledger postings.
        The claim stays in the audit history.
    </x-reason-dialog>
@endif
@endsection
