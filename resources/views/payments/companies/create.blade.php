@extends('layouts.app')
@section('title', 'Company Payment')
@section('page_heading', 'Company Payment')
@section('content')
    @php
        $company = $selectedCompany;
    @endphp
    <div class="mb-4">
        <a href="{{ route('company-payments.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Company Payments</a>
        <h1 class="page-title mt-2">Make Company Payment</h1>
    </div>

    <form method="POST" action="{{ route('company-payments.store') }}">
        @csrf @include('components.financial-operation-key')
        <div class="card-clean p-3 p-md-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="field-company-id_search" class="form-label">Battery Company <span class="text-danger">*</span></label>
                    <x-remote-select id="field-company-id" name="company_id" :url="route('lookups.companies')"
                        placeholder="Type company name or phone..." :value="old('company_id', $company?->id)"
                        :text="$company ? $company->name . ($company->phone ? ' · ' . $company->phone : '') : ''"
                        :subtitle="$company ? ($company->current_balance > 0 ? 'Payable: Rs. ' . number_format($company->current_balance, 0) : ($company->current_balance < 0 ? 'Company owes: Rs. ' . number_format(abs($company->current_balance), 0) : 'Account settled')) : ''" :required="true" />
                </div>
                <div class="col-md-6">
                    <label for="purchaseId" class="form-label">Apply to Invoice or Purchase <span
                            class="text-secondary fw-normal">(optional)</span></label>
                    <select class="form-select" name="allocation" id="purchaseId">
                        <option value="">General company account payment</option>
                        @if ($selectedInvoice)
                            <option value="company_invoice_id:{{ $selectedInvoice->id }}" data-due="{{ $selectedInvoice->balance_due }}" selected>
                                {{ $selectedInvoice->invoice_number }} · {{ $selectedInvoice->invoice_date?->format('d M Y') }} · Due Rs. {{ number_format($selectedInvoice->balance_due, 0) }}
                            </option>
                        @elseif ($selectedPurchase)
                            <option value="purchase_id:{{ $selectedPurchase->id }}" data-due="{{ $selectedPurchase->balance_due }}"
                                selected>
                                {{ $selectedPurchase->purchase_number }} ·
                                {{ $selectedPurchase->purchase_date?->format('d M Y') }} · Due Rs.
                                {{ number_format((float) $selectedPurchase->balance_due, 0) }}
                            </option>
                        @endif
                    </select>
                    <div class="form-text" id="purchaseHelp">Select a company to load unpaid invoices and purchases.</div>
                    <div id="purchaseDue" class="small text-secondary mt-1"></div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="field-amount" class="form-label">Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input id="field-amount" type="number" step="1" min="1" class="form-control" name="amount" value="{{ old('amount') }}"
                            required>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="field-method" class="form-label">Method <span class="text-danger">*</span></label>
                    <select id="field-method" class="form-select" name="method" required>
                        <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="field-payment-date" class="form-label">Payment Date</label>
                    <input id="field-payment-date" type="date" class="form-control" name="payment_date"
                        value="{{ old('payment_date', now()->format('Y-m-d')) }}" required>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="field-reference-no" class="form-label">Bank / Reference #</label>
                    <input id="field-reference-no" type="text" class="form-control" name="reference_no" value="{{ old('reference_no') }}">
                </div>
                <div class="col-12">
                    <label for="field-notes" class="form-label">Notes</label>
                    <textarea id="field-notes" class="form-control" rows="2" name="notes">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="small text-secondary mt-3">This payment reduces the amount Hayat Traders owes the battery company.
                Battery stock is not affected.</div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Save Company Payment</button>
                <a href="{{ route('company-payments.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </form>

    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const party = document.querySelector('[data-name="company_id"]');
                const purchase = document.getElementById('purchaseId');
                const help = document.getElementById('purchaseHelp');
                const due = document.getElementById('purchaseDue');

                let lookupVersion = 0;
                async function loadPurchases(companyId, keep = '') {
                    const version = ++lookupVersion;
                    const selectedOption = purchase.selectedOptions[0]?.value === String(keep) ? purchase.selectedOptions[0].cloneNode(true) : null;
                    purchase.innerHTML = '<option value="">General company account payment</option>';
                    due.textContent = '';
                    if (!companyId) {
                        help.textContent = 'Select a company to load unpaid invoices and purchases.';
                        return;
                    }
                    help.textContent = 'Loading unpaid purchases…';
                    if (selectedOption) purchase.appendChild(selectedOption);
                    const response = await fetch(`{{ url('/lookups/companies') }}/${companyId}/open-purchases`, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (version !== lookupVersion) return;
                    (data.results || []).forEach(item => {
                        const option = document.createElement('option');
                        option.value = (item.meta?.field || 'purchase_id') + ':' + item.id;
                        if (purchase.options.namedItem(option.value)) return;
                        option.textContent = item.text + ' · ' + item.subtitle;
                        option.dataset.due = item.meta?.due || 0;
                        option.id = option.value;
                        if (option.value === String(keep)) {
                            selectedOption?.remove();
                            option.selected = true;
                        }
                        purchase.appendChild(option);
                    });
                    help.textContent = (data.results || []).length ?
                        'Choose a bill or leave General Company Account Payment selected.' :
                        'No unpaid purchases; you can still record a general account payment.';
                    syncDue();
                }

                function syncDue() {
                    const o = purchase.selectedOptions[0];
                    due.textContent = o?.value ?
                        'Selected purchase due: Rs. ' + Number(o.dataset.due || 0).toLocaleString('en-PK', {
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        }) :
                        'General payment will reduce the overall company balance.';
                }

                party?.addEventListener('remote-select:selected', e => loadPurchases(e.detail.id));
                party?.addEventListener('remote-select:cleared', () => loadPurchases(''));
                purchase.addEventListener('change', syncDue);
                const initial = {{ (int) ($company?->id ?? 0) }};
                if (initial) loadPurchases(initial, purchase.value);
            })();
        </script>
    @endpush
@endsection