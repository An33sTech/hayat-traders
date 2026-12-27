@extends('layouts.app')
@section('title', 'New Battery Claim')
@section('page_heading', 'New Battery Claim')
@section('content')
    @php
        $oldProduct = old('product_id') ? $products->firstWhere('id', (int) old('product_id')) : null;
        $oldProductText = $oldProduct
            ? implode(
                ' · ',
                array_filter([
                    $oldProduct->company?->name,
                    $oldProduct->model,
                    $oldProduct->capacity_display,
                    $oldProduct->voltage_display,
                ]),
            )
            : '';

        $oldReplacement = old('replacement_product_id')
            ? $products->firstWhere('id', (int) old('replacement_product_id'))
            : null;
        $oldReplacementText = $oldReplacement
            ? implode(
                ' · ',
                array_filter([
                    $oldReplacement->company?->name,
                    $oldReplacement->model,
                    $oldReplacement->capacity_display,
                    $oldReplacement->voltage_display,
                ]),
            )
            : '';
        $oldReplacementStock = $oldReplacement ? (int) $oldReplacement->current_stock : null;
        $baseProductLookupUrl = route('lookups.products');
        $initialDefectiveLookupUrl = old('company_id', $selectedCompanyId)
            ? $baseProductLookupUrl . '?company_id=' . old('company_id', $selectedCompanyId)
            : $baseProductLookupUrl;
    @endphp

    <x-record-header title="Claim without original invoice" :back-url="auth()->user()->hasPermission('claims.view') ? route('claims.index') : null"
        back-label="Back to Claims Register" />

    <form method="POST" action="{{ route('claims.store') }}" id="claimForm">
        @csrf @include('components.financial-operation-key')

        <div class="card-clean p-3 mb-4">
            <label for="manualReason" class="form-label">Why is the original sale unavailable?</label>
            <input id="manualReason" name="identification_note" class="form-control" value="{{ old('identification_note') }}" maxlength="500" required>
        </div>
        <div class="row g-4">
            {{-- Left Column: Customer, Faulty Battery, Replacement Battery --}}
            <div class="col-xl-8 col-lg-7">
                {{-- 1. CUSTOMER & DATE --}}
                <div class="card-clean mb-4">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="fw-bold">
                            <span class="text-dark">Customer & Date</span>
                        </div>
                        <div class="btn-group btn-group-sm p-1 rounded-pill bg-light border" role="group"
                            aria-label="Customer Type">
                            <input type="radio" class="btn-check" name="customer_type_toggle" id="typeCustomer"
                                autocomplete="off" @checked(!old('guest_mode'))>
                            <label
                                class="btn btn-sm rounded-pill px-3 py-1 fw-semibold {{ !old('guest_mode') ? 'btn-primary text-white shadow-sm' : 'text-secondary' }}"
                                for="typeCustomer">
                                <i class="bi bi-person me-1"></i>Account Customer
                            </label>

                            <input type="radio" class="btn-check" name="customer_type_toggle" id="typeGuest"
                                autocomplete="off" @checked(old('guest_mode'))>
                            <label
                                class="btn btn-sm rounded-pill px-3 py-1 fw-semibold {{ old('guest_mode') ? 'btn-primary text-white shadow-sm' : 'text-secondary' }}"
                                for="typeGuest">
                                <i class="bi bi-lightning-charge me-1"></i>Walk-in Customer
                            </label>
                        </div>
                        <input class="d-none" type="checkbox" id="guestMode" name="guest_mode" value="1"
                            @checked(old('guest_mode'))>
                    </div>

                    <div class="p-3">
                        <div class="row g-3">
                            <div class="col-md-8">
                                {{-- Registered Customer Mode --}}
                                <div id="customerFields" style="{{ old('guest_mode') ? 'display:none;' : '' }}">
                                    <label for="customerSelect_search" class="form-label small text-secondary mb-1">Search Account Customer <span
                                            class="text-danger">*</span></label>
                                    <x-remote-select id="customerSelect" name="customer_id" :url="route('lookups.customers')"
                                        placeholder="Search customer by name or phone..." :value="old('customer_id', $selectedCustomer?->id)"
                                        :text="$selectedCustomer
                                            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                                ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                                            : ''" />
                                    <div class="form-text">Any extra charges or refunds will be added to this customer's
                                        account.</div>
                                </div>

                                {{-- Guest Customer Mode --}}
                                <div id="guestFields" style="{{ !old('guest_mode') ? 'display:none;' : '' }}">
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <label for="guestName" class="form-label small text-secondary mb-1">Customer Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="customer_name" id="guestName"
                                                value="{{ old('customer_name') }}" placeholder="Full Name">
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="guestPhone" class="form-label small text-secondary mb-1">Mobile Number</label>
                                            <input type="tel" class="form-control" name="customer_phone" id="guestPhone"
                                                value="{{ old('customer_phone') }}" placeholder="0300-1234567">
                                        </div>
                                    </div>
                                    <div class="form-text text-muted">Walk-in customers pay any difference charges in Cash
                                        or Bank right away.</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="field-claim-date" class="form-label small text-secondary mb-1">Claim Date <span
                                        class="text-danger">*</span></label>
                                <input id="field-claim-date" type="date" class="form-control" name="claim_date"
                                    value="{{ old('claim_date', now()->toDateString()) }}" required>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. FAULTY BATTERY DETAILS --}}
                <div class="card-clean mb-4">
                    <div class="p-3 border-bottom d-flex align-items-center gap-2">
                        <span class="fw-bold text-dark">Faulty Battery Details</span>
                    </div>

                    <div class="p-3">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="companySelect" class="form-label small text-secondary mb-1">Battery Company <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" name="company_id" id="companySelect" required>
                                    <option value="">Select Company...</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected(old('company_id', $selectedCompanyId) == $company->id)>
                                            {{ $company->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-7">
                                <label for="defectiveProductSelect_search" class="form-label small text-secondary mb-1">Defective Battery Model <span
                                        class="text-danger">*</span></label>
                                <x-remote-select id="defectiveProductSelect" name="product_id" :url="$initialDefectiveLookupUrl"
                                    placeholder="Search battery model (e.g. GL-65)..." :value="old('product_id')" :text="$oldProductText"
                                    :required="true" />
                            </div>

                            <div class="col-md-5">
                                <label for="field-serial-number" class="form-label small text-secondary mb-1">Serial Number (Optional)</label>
                                <input id="field-serial-number" type="text" class="form-control font-monospace" name="serial_number"
                                    value="{{ old('serial_number') }}" placeholder="e.g. AGS-2025-99214">
                            </div>

                            <div class="col-md-7">
                                <label for="originalPurchaseDate" class="form-label small text-secondary mb-1">Original Purchase Date (Optional)</label>
                                <input id="originalPurchaseDate" type="date" class="form-control" name="original_purchase_date"
                                    max="{{ today()->toDateString() }}" value="{{ old('original_purchase_date') }}">
                                @error('original_purchase_date')<div class="small text-danger">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="field-defect-description" class="form-label small text-secondary mb-1">Fault / Problem (Optional)</label>
                                <input id="field-defect-description" type="text" class="form-control" name="defect_description"
                                    value="{{ old('defect_description') }}"
                                    placeholder="e.g. Dead cell, not holding charge, acid leak...">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. REPLACEMENT BATTERY --}}
                <div class="card-clean mb-4">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="fw-bold">
                            <span class="text-dark">Replacement Battery</span>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="issueReplacementToggle"
                                name="issue_replacement_now" value="1" @checked(old('issue_replacement_now', true))>
                            <label class="form-check-label fw-semibold text-dark" for="issueReplacementToggle">Give
                                Replacement Now</label>
                        </div>
                    </div>

                    <div class="p-3" id="replacementSection">
                        <label for="replacementSerial" class="form-label">Replacement serial, if available</label>
                        <input id="replacementSerial" class="form-control mb-3" name="replacement_serial" value="{{ old('replacement_serial') }}" maxlength="100">
                        <div class="row g-3 align-items-start">
                            <div class="col-md-8">
                                <label for="replacementProductSelect_search" class="form-label small text-secondary mb-1">Select Replacement Battery <span
                                        class="text-danger">*</span></label>
                                <x-remote-select id="replacementProductSelect" name="replacement_product_id"
                                    :url="route('lookups.products', ['context' => 'sale'])" placeholder="Search replacement battery model..." :value="old('replacement_product_id')"
                                    :text="$oldReplacementText" />
                                <div class="form-text">Deducts 1 battery from your shop stock. You can select the same or
                                    any other model.</div>
                            </div>

                            <div class="col-md-4">
                                <div id="replacementStockBadge"
                                    class="p-2 px-3 bg-light rounded border w-100 text-center">
                                    <div class="small text-muted">In Stock</div>
                                    <div class="h5 mb-0 fw-bold {{ $oldReplacementStock !== null ? ($oldReplacementStock <= 0 ? 'text-danger' : 'text-success') : 'text-dark' }}"
                                        id="stockNumber">
                                        {{ $oldReplacementStock !== null ? $oldReplacementStock . ' units' : '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-light border-top text-muted small" id="noReplacementNotice"
                        style="display: none;">
                        <i class="bi bi-info-circle me-1 text-primary"></i> No replacement battery will be given right now.
                        You can issue one later from the claim page.
                    </div>
                </div>
            </div>

            {{-- Right Column: Charges & Save --}}
            <div class="col-xl-4 col-lg-5">
                {{-- 4. CHARGES & SAVE --}}
                <div class="card-clean mb-4">
                    <div class="p-3 border-bottom d-flex align-items-center gap-2">
                        <span class="fw-bold text-dark">Charges & Save</span>
                    </div>

                    <div class="p-3">
                        <fieldset class="mb-3">
                            <legend class="form-label small text-secondary mb-2">Any Extra Charges?</legend>
                            <div class="d-flex flex-column gap-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="charges_type" id="chargeNone"
                                        value="none" @checked(old('charges_type', 'none') === 'none')>
                                    <label class="form-check-label fw-medium text-dark" for="chargeNone">
                                        Free Warranty Replacement (Rs. 0)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="charges_type"
                                        id="chargeCustomer" value="charge_customer" @checked(old('charges_type') === 'charge_customer')>
                                    <label class="form-check-label fw-medium text-dark" for="chargeCustomer">
                                        Customer Pays Difference
                                        <div class="small text-muted fw-normal">e.g. Battery upgrade or deduction</div>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="charges_type" id="chargeRefund"
                                        value="refund_customer" @checked(old('charges_type') === 'refund_customer')>
                                    <label class="form-check-label fw-medium text-dark" for="chargeRefund">
                                        Refund to Customer
                                        <div class="small text-muted fw-normal">Shop returns money or credit to customer
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </fieldset>

                        <div id="chargesFields"
                            style="{{ old('charges_type', 'none') === 'none' ? 'display:none;' : '' }}">
                            <div class="mb-3">
                                <label for="chargesAmount" class="form-label small text-secondary mb-1">Amount (Rs.) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="1" min="0"
                                    class="form-control form-control-lg fw-bold" name="charges_amount" id="chargesAmount"
                                    value="{{ old('charges_amount', '0') }}">
                            </div>

                            <div class="mb-3">
                                <label for="paymentMethodSelect" class="form-label small text-secondary mb-1">Payment Method <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" name="payment_method" id="paymentMethodSelect">
                                    <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                                    <option value="bank" @selected(old('payment_method') === 'bank')>Bank</option>
                                    <option value="customer_ledger" id="optCustomerLedger" @selected(old('payment_method') === 'customer_ledger')>
                                        Add to Customer Account (Udhaar)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="field-notes" class="form-label small text-secondary mb-1">Notes (Optional)</label>
                            <textarea id="field-notes" class="form-control" name="notes" rows="2" placeholder="Any remarks or notes...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm">
                                <i class="bi bi-check2-circle me-2"></i>Save Warranty Claim
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function() {
            const claimForm = document.getElementById('claimForm');
            const typeCustomer = document.getElementById('typeCustomer');
            const typeGuest = document.getElementById('typeGuest');
            const typeCustomerLabel = document.querySelector('label[for="typeCustomer"]');
            const typeGuestLabel = document.querySelector('label[for="typeGuest"]');
            const guestMode = document.getElementById('guestMode');
            const customerFields = document.getElementById('customerFields');
            const guestFields = document.getElementById('guestFields');
            const guestName = document.getElementById('guestName');
            const optCustomerLedger = document.getElementById('optCustomerLedger');
            const paymentMethodSelect = document.getElementById('paymentMethodSelect');

            function syncCustomerMode() {
                const isGuest = typeGuest.checked;
                guestMode.checked = isGuest;
                customerFields.style.display = isGuest ? 'none' : 'block';
                guestFields.style.display = isGuest ? 'block' : 'none';

                if (typeCustomerLabel && typeGuestLabel) {
                    typeCustomerLabel.classList.toggle('btn-primary', !isGuest);
                    typeCustomerLabel.classList.toggle('text-white', !isGuest);
                    typeCustomerLabel.classList.toggle('shadow-sm', !isGuest);
                    typeCustomerLabel.classList.toggle('text-secondary', isGuest);

                    typeGuestLabel.classList.toggle('btn-primary', isGuest);
                    typeGuestLabel.classList.toggle('text-white', isGuest);
                    typeGuestLabel.classList.toggle('shadow-sm', isGuest);
                    typeGuestLabel.classList.toggle('text-secondary', !isGuest);
                }

                if (guestName) {
                    guestName.required = isGuest;
                }

                if (isGuest) {
                    const accountField = document.getElementById('customerSelect');
                    accountField.closest('[data-remote-select]')?._remoteSelect?.clear();
                    accountField.value = '';
                    optCustomerLedger.disabled = true;
                    if (paymentMethodSelect.value === 'customer_ledger') {
                        paymentMethodSelect.value = 'cash';
                    }
                } else {
                    optCustomerLedger.disabled = false;
                }
            }

            typeCustomer.addEventListener('change', syncCustomerMode);
            typeGuest.addEventListener('change', syncCustomerMode);
            syncCustomerMode();

            // Defective Battery Searchable Select + Company Filtering
            const baseProductLookupUrl = @json($baseProductLookupUrl);
            const companySelect = document.getElementById('companySelect');
            const defectiveHidden = document.getElementById('defectiveProductSelect');
            const defectiveRoot = defectiveHidden ? defectiveHidden.closest('[data-remote-select]') : null;
            const defectiveSearch = defectiveRoot ? defectiveRoot.querySelector('.remote-select-search') : null;

            function updateDefectiveLookupUrl(clearCurrent) {
                if (!defectiveRoot) return;
                const companyId = companySelect.value;
                const nextUrl = companyId ?
                    `${baseProductLookupUrl}?company_id=${encodeURIComponent(companyId)}` :
                    baseProductLookupUrl;

                defectiveRoot.dataset.url = nextUrl;
                if (defectiveRoot._remoteSelect) {
                    defectiveRoot._remoteSelect.url = nextUrl;
                    if (clearCurrent) {
                        defectiveRoot._remoteSelect.clear();
                    }
                }
            }

            companySelect.addEventListener('change', function() {
                updateDefectiveLookupUrl(true);
            });

            if (defectiveRoot) {
                defectiveRoot.addEventListener('remote-select:selected', function(event) {
                    const meta = event.detail?.meta;
                    if (meta && meta.company_id && String(companySelect.value) !== String(meta
                            .company_id)) {
                        companySelect.value = String(meta.company_id);
                        updateDefectiveLookupUrl(false);
                    }
                });
            }

            // Replacement Battery Searchable Select + Toggle
            const issueReplacementToggle = document.getElementById('issueReplacementToggle');
            const replacementSection = document.getElementById('replacementSection');
            const noReplacementNotice = document.getElementById('noReplacementNotice');
            const replacementHidden = document.getElementById('replacementProductSelect');
            const replacementRoot = replacementHidden ? replacementHidden.closest('[data-remote-select]') : null;
            const replacementSearch = replacementRoot ? replacementRoot.querySelector('.remote-select-search') :
                null;
            const stockNumber = document.getElementById('stockNumber');

            function syncReplacement() {
                const isIssued = issueReplacementToggle.checked;
                replacementSection.style.display = isIssued ? 'block' : 'none';
                noReplacementNotice.style.display = isIssued ? 'none' : 'block';
                if (replacementHidden) {
                    replacementHidden.required = isIssued;
                }
            }

            function setStockBadge(stock) {
                if (stock === null || stock === undefined || Number.isNaN(Number(stock))) {
                    stockNumber.textContent = '—';
                    stockNumber.className = 'h5 mb-0 fw-bold text-dark';
                    return;
                }
                const qty = parseInt(stock, 10);
                stockNumber.textContent = qty + ' units';
                stockNumber.className = qty <= 0 ?
                    'h5 mb-0 fw-bold text-danger' :
                    'h5 mb-0 fw-bold text-success';
            }

            if (replacementRoot) {
                replacementRoot.addEventListener('remote-select:selected', function(event) {
                    setStockBadge(event.detail?.meta?.stock);
                });
                replacementRoot.addEventListener('remote-select:cleared', function() {
                    setStockBadge(null);
                });
            }

            issueReplacementToggle.addEventListener('change', syncReplacement);
            syncReplacement();

            // Validate searchable remote-select fields on submit
            const customerHidden = document.getElementById('customerSelect');
            const customerSearch = customerHidden?.closest('[data-remote-select]')?.querySelector(
                '.remote-select-search');

            [customerSearch, defectiveSearch, replacementSearch].forEach((input) => {
                if (!input) return;
                input.addEventListener('input', () => input.setCustomValidity(''));
                input.closest('[data-remote-select]')?.addEventListener('remote-select:selected', () => {
                    input.setCustomValidity('');
                });
            });

            claimForm.addEventListener('submit', function(event) {
                if (!typeGuest.checked) {
                    if (customerHidden && !customerHidden.value && customerSearch) {
                        event.preventDefault();
                        customerSearch.setCustomValidity(
                            'Please select an account customer from the list.');
                        customerSearch.reportValidity();
                        return;
                    }
                }

                if (defectiveHidden && !defectiveHidden.value && defectiveSearch) {
                    event.preventDefault();
                    defectiveSearch.setCustomValidity('Please search and select the faulty battery model.');
                    defectiveSearch.reportValidity();
                    return;
                }

                if (issueReplacementToggle.checked && replacementHidden && !replacementHidden.value &&
                    replacementSearch) {
                    event.preventDefault();
                    replacementSearch.setCustomValidity(
                        'Please search and select a replacement battery, or turn off "Give Replacement Now".'
                    );
                    replacementSearch.reportValidity();
                    return;
                }
            });

            // Charges toggle
            const chargeNone = document.getElementById('chargeNone');
            const chargeCustomer = document.getElementById('chargeCustomer');
            const chargeRefund = document.getElementById('chargeRefund');
            const chargesFields = document.getElementById('chargesFields');
            const chargesAmount = document.getElementById('chargesAmount');

            function syncCharges() {
                if (chargeNone.checked) {
                    chargesFields.style.display = 'none';
                    chargesAmount.required = false;
                    chargesAmount.min = '0';
                    chargesAmount.value = '0';
                } else {
                    chargesFields.style.display = 'block';
                    chargesAmount.required = true;
                    chargesAmount.min = '1';
                    if (parseFloat(chargesAmount.value) === 0) {
                        chargesAmount.value = '';
                    }
                }
            }

            chargeNone.addEventListener('change', syncCharges);
            chargeCustomer.addEventListener('change', syncCharges);
            chargeRefund.addEventListener('change', syncCharges);
            syncCharges();
        });
    </script>
@endsection
