@extends('layouts.app')
@section('title','New Account Adjustment')
@section('page_heading','Account Adjustment')
@section('content')
@php
    $oldPartyType = old('party_type', $selectedPartyType);
    $oldPartyId = old('party_id', $selectedPartyId);
@endphp
<div class="mb-4">
    <a href="{{ route('account-adjustments.index') }}" class="small text-secondary"><i class="bi bi-arrow-left me-1"></i>Account Adjustments</a>
    <h1 class="page-title mt-2">Post Account Adjustment</h1>
    <div class="page-subtitle">Use this only for approved corrections that are not a sale, purchase, return, payment, settlement, scrap transaction, or incentive.</div>
</div>

<form method="POST" action="{{ route('account-adjustments.store') }}">@csrf @include('components.financial-operation-key')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-clean p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="partyType" class="form-label">Account Type <span class="text-danger">*</span></label>
                    <select name="party_type" id="partyType" class="form-select" required>
                        <option value="customer" @selected($oldPartyType === 'customer')>Customer</option>
                        <option value="supplier" @selected($oldPartyType === 'supplier')>Supplier</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="field-party-id_search" class="form-label">Account <span class="text-danger">*</span></label>
                    <div id="customerPartyWrap">
                        <x-remote-select id="field-party-id" name="party_id" :url="route('lookups.customers')" placeholder="Search customer name or mobile..." :value="$oldPartyType === 'customer' ? $oldPartyId : ''" :text="$oldPartyType === 'customer' && $selectedParty ? (($selectedParty->business_name ?: $selectedParty->name).($selectedParty->mobile ? ' · '.$selectedParty->mobile : '')) : ''" :subtitle="$oldPartyType === 'customer' && $selectedParty ? ($selectedParty->current_balance > 0 ? 'Outstanding: Rs. '.number_format($selectedParty->current_balance,0) : ($selectedParty->current_balance < 0 ? 'Customer credit: Rs. '.number_format(abs($selectedParty->current_balance),0) : 'Account settled')) : ''" :required="true" />
                    </div>
                    <div id="supplierPartyWrap">
                        <x-remote-select name="party_id" :url="route('lookups.suppliers')" placeholder="Search supplier name or mobile..." :value="$oldPartyType === 'supplier' ? $oldPartyId : ''" :text="$oldPartyType === 'supplier' && $selectedParty ? (($selectedParty->business_name ?: $selectedParty->name).($selectedParty->mobile ? ' · '.$selectedParty->mobile : '')) : ''" :subtitle="$oldPartyType === 'supplier' && $selectedParty ? ($selectedParty->current_balance > 0 ? 'Payable: Rs. '.number_format($selectedParty->current_balance,0) : ($selectedParty->current_balance < 0 ? 'Supplier owes: Rs. '.number_format(abs($selectedParty->current_balance),0) : 'Account settled')) : ''" :required="true" />
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="direction" class="form-label">Adjustment Effect <span class="text-danger">*</span></label>
                    <select name="direction" id="direction" class="form-select" required>
                        <option value="increase" @selected(old('direction') === 'increase')>Increase account balance</option>
                        <option value="decrease" @selected(old('direction') === 'decrease')>Decrease account balance</option>
                    </select>
                    <div class="form-text" id="directionHelp"></div>
                </div>
                <div class="col-md-6">
                    <label for="field-amount" class="form-label">Amount <span class="text-danger">*</span></label>
                    <input id="field-amount" type="number" name="amount" class="form-control" min="1" step="1" value="{{ old('amount') }}" required>
                </div>
                <div class="col-md-6">
                    <label for="field-adjustment-date" class="form-label">Adjustment Date <span class="text-danger">*</span></label>
                    <input id="field-adjustment-date" type="date" name="adjustment_date" class="form-control" value="{{ old('adjustment_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                </div>
                <div class="col-12">
                    <label for="field-reason" class="form-label">Reason / Approval Basis <span class="text-danger">*</span></label>
                    <textarea id="field-reason" name="reason" class="form-control" rows="3" maxlength="1000" required placeholder="Explain why this adjustment is required. This becomes part of the permanent audit trail.">{{ old('reason') }}</textarea>
                    <div class="form-text">Do not use vague reasons such as “correction”. State what was wrong and why the adjustment is approved.</div>
                </div>
                <div class="col-12">
                    <label for="field-notes" class="form-label">Additional Notes</label>
                    <textarea id="field-notes" name="notes" class="form-control" rows="3" maxlength="2000" placeholder="Optional supporting details">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-clean p-3">
            <div class="alert alert-warning small mb-3">
                <strong>Controlled accounting action:</strong> an account adjustment changes the customer or supplier ledger directly. Use the normal transaction modules whenever a sale, purchase, payment, return, scrap transaction, settlement, or incentive actually occurred.
            </div>
            <div class="small text-secondary mb-3" id="effectPreview"></div>
            <button class="btn btn-primary w-100"><i class="bi bi-journal-plus me-1"></i>Post Adjustment</button>
        </div>
    </div>
</div>
</form>

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(() => {
    const type=document.getElementById('partyType'), direction=document.getElementById('direction'), help=document.getElementById('directionHelp'), preview=document.getElementById('effectPreview');
    const customerWrap=document.getElementById('customerPartyWrap'), supplierWrap=document.getElementById('supplierPartyWrap');
    function sync(){
        const isCustomer=type.value==='customer';
        customerWrap.style.display=isCustomer?'':'none'; supplierWrap.style.display=isCustomer?'none':'';
        const customerInput=customerWrap.querySelector('.remote-select-value'), supplierInput=supplierWrap.querySelector('.remote-select-value');
        customerInput.disabled=!isCustomer; customerInput.required=isCustomer; supplierInput.disabled=isCustomer; supplierInput.required=!isCustomer;
        const increasing=direction.value==='increase';
        if(isCustomer){help.textContent=increasing?'Increase: customer owes more / customer credit is reduced.':'Decrease: customer owes less / customer credit increases.';preview.innerHTML=increasing?'<strong>Ledger effect:</strong> debit the customer account.':'<strong>Ledger effect:</strong> credit the customer account.';}
        else{help.textContent=increasing?'Increase: Hayat Traders owes supplier more / supplier receivable is reduced.':'Decrease: Hayat Traders owes less / supplier receivable increases.';preview.innerHTML=increasing?'<strong>Ledger effect:</strong> credit the supplier account.':'<strong>Ledger effect:</strong> debit the supplier account.';}
    }
    type.addEventListener('change',sync);direction.addEventListener('change',sync);sync();
})();
</script>
@endpush
@endsection
