<div class="row g-3">
    <div class="col-md-4">
        <label for="field-name" class="form-label">Company / Brand Name <span class="text-danger">*</span></label>
        <input id="field-name" type="text" name="name" class="form-control" value="{{ old('name', $company->name ?? '') }}" maxlength="150" required autofocus>
    </div>
    <div class="col-md-4">
        <label for="field-contact-person" class="form-label">Contact Person</label>
        <input id="field-contact-person" type="text" name="contact_person" class="form-control" value="{{ old('contact_person', $company->contact_person ?? '') }}" maxlength="150">
    </div>
    <div class="col-md-4">
        <label for="field-phone" class="form-label">Phone</label>
        <input id="field-phone" type="text" name="phone" class="form-control" value="{{ old('phone', $company->phone ?? '') }}" maxlength="30">
    </div>
    <div class="col-12">
        <label for="field-address" class="form-label">Address</label>
        <textarea id="field-address" name="address" class="form-control" rows="3" maxlength="1000">{{ old('address', $company->address ?? '') }}</textarea>
    </div>
    <div class="col-12">
        <hr class="my-1">
        <div class="fw-semibold">Opening Account Balance</div>
        <div class="small text-secondary">Use this only for the balance already outstanding when Hayat Traders starts using this system.</div>
    </div>
    <div class="col-md-6">
        <label for="field-opening-balance" class="form-label">Opening Balance</label>
        <div class="input-group">
            <span class="input-group-text">Rs.</span>
            <input id="field-opening-balance" type="number" step="1" min="0" name="opening_balance" class="form-control" value="{{ old('opening_balance', isset($company) ? number_format((float) $company->opening_balance, 0, '.', '') : 0) }}" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="field-opening-balance-type" class="form-label">Balance Type</label>
        <select id="field-opening-balance-type" name="opening_balance_type" class="form-select" required>
            <option value="payable" @selected(old('opening_balance_type', $company->opening_balance_type ?? 'payable') === 'payable')>Payable — Hayat Traders owes company</option>
            <option value="receivable" @selected(old('opening_balance_type', $company->opening_balance_type ?? '') === 'receivable')>Receivable — Company owes Hayat Traders</option>
        </select>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $company->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active company</label>
        </div>
    </div>
</div>
