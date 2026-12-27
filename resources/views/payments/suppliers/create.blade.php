@extends('layouts.app')
@section('title', 'Supplier Payment')
@section('page_heading', 'Supplier Payment')
@section('content')
    @php
        $supplier = $selectedSupplier;
    @endphp
    <div class="mb-4">
        <a href="{{ route('supplier-payments.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Supplier Payments</a>
        <h1 class="page-title mt-2">Make Supplier Payment</h1>
    </div>
    <form method="POST" action="{{ route('supplier-payments.store') }}">@csrf @include('components.financial-operation-key')
        <div class="card-clean p-3 p-md-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="field-supplier-id_search" class="form-label">Supplier <span class="text-danger">*</span></label>
                    <x-remote-select id="field-supplier-id" name="supplier_id" :url="route('lookups.suppliers')"
                        placeholder="Type supplier name or mobile..." :value="old('supplier_id', $supplier?->id)"
                        :text="$supplier ? ($supplier->business_name ?: $supplier->name) . ($supplier->mobile ? ' · ' . $supplier->mobile : '') : ''" :subtitle="$supplier ? ($supplier->current_balance > 0 ? 'Payable: Rs. ' . number_format($supplier->current_balance, 0) : ($supplier->current_balance < 0 ? 'Supplier owes: Rs. ' . number_format(abs($supplier->current_balance), 0) : 'Account settled')) : ''"
                        :required="true" :quick-create="auth()->user()->hasPermission('suppliers.manage') ? route('lookups.suppliers.quick-create') : null" quick-label="Add Supplier" />
                </div>
                <div class="col-md-6">
                    <label for="purchaseId" class="form-label">Apply to Purchase <span
                            class="text-secondary fw-normal">(optional)</span></label>
                    <select class="form-select" name="allocation" id="purchaseId">
                        <option value="">General supplier account payment</option>
                        @if ($selectedPurchase)
                            <option value="purchase_id:{{ $selectedPurchase->id }}" data-due="{{ $selectedPurchase->balance_due }}" selected>
                                {{ $selectedPurchase->purchase_number }} · {{ $selectedPurchase->purchase_date?->format('d M Y') }} · Due Rs. {{ number_format($selectedPurchase->balance_due, 0) }}
                            </option>
                        @elseif ($selectedGeneralPurchase)
                            <option value="general_purchase_id:{{ $selectedGeneralPurchase->id }}"
                                data-due="{{ $selectedGeneralPurchase->balance_due }}" selected>
                                {{ $selectedGeneralPurchase->purchase_number }} ·
                                {{ $selectedGeneralPurchase->purchase_date?->format('d M Y') }} · Due Rs.
                                {{ number_format((float) $selectedGeneralPurchase->balance_due, 0) }}
                            </option>
                        @endif
                    </select>
                    <div class="form-text" id="purchaseHelp">Select a supplier to load unpaid purchases.</div>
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
            <div class="small text-secondary mt-3">This payment reduces the amount Hayat Traders owes the supplier. Battery
                stock is not affected.</div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Save Supplier Payment</button>
                <a href="{{ route('supplier-payments.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </form>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const party = document.querySelector('[data-name="supplier_id"]'),
                    purchase = document.getElementById('purchaseId'),
                    help = document.getElementById('purchaseHelp'),
                    due = document.getElementById('purchaseDue');
                let lookupVersion = 0;
                async function loadPurchases(supplierId, keep = '') {
                    const version = ++lookupVersion;
                    const selectedOption = purchase.selectedOptions[0]?.value === String(keep) ? purchase.selectedOptions[0].cloneNode(true) : null;
                    purchase.innerHTML = '<option value="">General supplier account payment</option>';
                    due.textContent = '';
                    if (!supplierId) {
                        help.textContent = 'Select a supplier to load unpaid purchases.';
                        return;
                    }
                    help.textContent = 'Loading unpaid purchases…';
                    if (selectedOption) purchase.appendChild(selectedOption);
                    const response = await fetch(`{{ url('/lookups/suppliers') }}/${supplierId}/open-purchases`, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (version !== lookupVersion) return;
                    (data.results || []).forEach(item => {
                        const option = document.createElement('option');
                        option.value = (item.meta?.field || 'general_purchase_id') + ':' + item.id;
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
                        'Choose a bill or leave General Supplier Account Payment selected.' :
                        'No unpaid purchases; you can still record a general account payment.';
                    syncDue();
                }

                function syncDue() {
                    const o = purchase.selectedOptions[0];
                    due.textContent = o?.value ? 'Selected purchase due: Rs. ' + Number(o.dataset.due || 0).toLocaleString(
                        'en-PK', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    }) : 'General payment will reduce the overall supplier balance.';
                }
                party?.addEventListener('remote-select:selected', e => loadPurchases(e.detail.id));
                party?.addEventListener('remote-select:cleared', () => loadPurchases(''));
                purchase.addEventListener('change', syncDue);
                const initial = {{ (int) ($supplier?->id ?? 0) }};
                if (initial) loadPurchases(initial, purchase.value);
            })();
        </script>
    @endpush
@endsection