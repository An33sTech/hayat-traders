@php
    $openingLocked = isset($customer) && $customer->ledgerEntries()->where('entry_type', '!=', 'opening')->exists();
    $openingBalanceValue = old('opening_balance', isset($customer) ? number_format((float) $customer->opening_balance, 0, '.', '') : 0);
    $openingTypeValue = old('opening_balance_type', $customer->opening_balance_type ?? 'receivable');
@endphp
<div class="row g-3">
    <div class="col-md-4">
        <label for="field-name" class="form-label">Customer Name <span class="text-danger">*</span></label>
        <input id="field-name" type="text" name="name" class="form-control" value="{{ old('name', $customer->name ?? '') }}" maxlength="150" required autofocus>
    </div>
    <div class="col-md-4">
        <label for="field-business-name" class="form-label">Business / Shop Name</label>
        <input id="field-business-name" type="text" name="business_name" class="form-control" value="{{ old('business_name', $customer->business_name ?? '') }}" maxlength="180">
    </div>
    <div class="col-md-4">
        <label for="field-mobile" class="form-label">Mobile Number <span class="text-danger">*</span></label>
        <input id="field-mobile" type="text" name="mobile" class="form-control" value="{{ old('mobile', $customer->mobile ?? '') }}" maxlength="30" required>
    </div>
    <div class="col-12">
        <label for="field-address" class="form-label">Address</label>
        <textarea id="field-address" name="address" class="form-control" rows="3" maxlength="1000">{{ old('address', $customer->address ?? '') }}</textarea>
    </div>

    <div class="col-12">
        <hr class="my-1">
        <div class="fw-semibold">Opening Account Balance</div>
        <div class="small text-secondary">
            @if($openingLocked)
                Locked because account transactions already exist. Use an Account Adjustment to change the balance.
            @else
                Use this only for the balance already outstanding when Hayat Traders starts using this system.
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <label for="field-opening-balance" class="form-label">Opening Balance</label>
        <div class="input-group">
            <span class="input-group-text">Rs.</span>
            <input id="field-opening-balance" type="number" step="1" min="0" name="opening_balance" class="form-control" value="{{ $openingBalanceValue }}" @disabled($openingLocked) required>
        </div>
        @if($openingLocked)
            <input type="hidden" name="opening_balance" value="{{ $openingBalanceValue }}">
        @endif
    </div>
    <div class="col-md-6">
        <label for="field-opening-balance-type" class="form-label">Balance Type</label>
        <select id="field-opening-balance-type" name="opening_balance_type" class="form-select" @disabled($openingLocked) required>
            <option value="receivable" @selected($openingTypeValue === 'receivable')>Receivable — Customer owes Hayat Traders</option>
            <option value="payable" @selected($openingTypeValue === 'payable')>Payable — Hayat Traders owes customer</option>
        </select>
        @if($openingLocked)
            <input type="hidden" name="opening_balance_type" value="{{ $openingTypeValue }}">
        @endif
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $customer->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active customer</label>
        </div>
    </div>
</div>
