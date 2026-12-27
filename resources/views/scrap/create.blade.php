@extends('layouts.app')
@section('title', 'New Scrap Transaction')
@section('page_heading', 'New Scrap Transaction')
@section('content')
    <div class="mb-4">
        <a href="{{ route('scrap.index') }}" class="small text-secondary"><i class="bi bi-arrow-left me-1"></i>Scrap
            Management</a>
        <h1 class="page-title mt-2">New Scrap Transaction</h1>
    </div>
    <form method="POST" action="{{ route('scrap.store') }}">@csrf @include('components.financial-operation-key')
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card-clean p-4">
                    <div class="row g-3">
                        <div class="col-md-6"><label for="type" class="form-label">Transaction Type</label><select
                                name="transaction_type" id="type" class="form-select" required>
                                @if (auth()->user()->hasPermission('scrap.purchase'))
                                    <option value="purchase" @selected(old('transaction_type', $type) === 'purchase')>Scrap Purchase / Receive</option>
                                @endif
                                @if (auth()->user()->hasPermission('scrap.sell'))
                                    <option value="sale" @selected(old('transaction_type', $type) === 'sale')>Scrap Sale</option>
                                @endif
                                @if (auth()->user()->hasPermission('scrap.adjust'))
                                    <option value="adjustment_in" @selected(old('transaction_type', $type) === 'adjustment_in')>Stock Adjustment In</option>
                                    <option value="adjustment_out" @selected(old('transaction_type', $type) === 'adjustment_out')>Stock Adjustment Out
                                    </option>
                                @endif
                            </select></div>
                        <div class="col-md-6"><label for="field-transaction-date" class="form-label">Date</label><input id="field-transaction-date" type="date"
                                name="transaction_date" class="form-control"
                                value="{{ old('transaction_date', now()->format('Y-m-d')) }}" required></div>

                        <div class="col-md-4 party-field"><label for="partyType" class="form-label">Party Type</label><select
                                name="party_type" id="partyType" class="form-select">
                                <option value="customer" @selected(old('party_type', 'customer') === 'customer')>Customer</option>
                                <option value="supplier" @selected(old('party_type') === 'supplier')>Supplier</option>
                                <option value="scrapper" @selected(old('party_type') === 'scrapper')>Scrapper</option>
                            </select></div>
                        <div class="col-md-8 party-field customer-party"><label for="field-customer-id_search"
                                class="form-label">Customer</label><x-remote-select id="field-customer-id" name="customer_id" :url="route('lookups.customers')"
                                placeholder="Search customer name or mobile..." :value="old('customer_id', $selectedCustomer?->id)" :text="$selectedCustomer
                                    ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                        ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                                    : ''"
                                :subtitle="$selectedCustomer
                                    ? ($selectedCustomer->current_balance > 0
                                        ? 'Outstanding: Rs. ' . number_format($selectedCustomer->current_balance, 0)
                                        : ($selectedCustomer->current_balance < 0
                                            ? 'Customer credit: Rs. ' .
                                                number_format(abs($selectedCustomer->current_balance), 0)
                                            : 'Account settled'))
                                    : ''"
                                :quick-create="auth()->user()->hasPermission('customers.manage') ? route('lookups.customers.quick-create') : null"
                                quick-label="Add Customer" /></div>
                        <div class="col-md-8 party-field supplier-party"><label for="field-supplier-id_search"
                                class="form-label">Supplier</label><x-remote-select id="field-supplier-id" name="supplier_id" :url="route('lookups.suppliers')"
                                placeholder="Search supplier name or mobile..." :value="old('supplier_id', $selectedSupplier?->id)" :text="$selectedSupplier
                                    ? ($selectedSupplier->business_name ?: $selectedSupplier->name) .
                                        ($selectedSupplier->mobile ? ' · ' . $selectedSupplier->mobile : '')
                                    : ''"
                                :subtitle="$selectedSupplier
                                    ? ($selectedSupplier->current_balance > 0
                                        ? 'Payable: Rs. ' . number_format($selectedSupplier->current_balance, 0)
                                        : ($selectedSupplier->current_balance < 0
                                            ? 'Supplier owes: Rs. ' .
                                                number_format(abs($selectedSupplier->current_balance), 0)
                                            : 'Account settled'))
                                    : ''"
                                :quick-create="auth()->user()->hasPermission('suppliers.manage') ? route('lookups.suppliers.quick-create') : null"
                                quick-label="Add Supplier" /></div>
                        <div class="col-md-8 party-field scrapper-party"><label for="field-scrapper-id_search"
                                class="form-label">Scrapper</label><x-remote-select id="field-scrapper-id" name="scrapper_id" :url="route('lookups.scrappers')"
                                placeholder="Search scrapper name or mobile..." :value="old('scrapper_id', $selectedScrapper?->id)" :text="$selectedScrapper
                                    ? ($selectedScrapper->business_name ?: $selectedScrapper->name) .
                                        ($selectedScrapper->mobile ? ' · ' . $selectedScrapper->mobile : '')
                                    : ''"
                                :subtitle="$selectedScrapper
                                    ? ($selectedScrapper->current_balance > 0
                                        ? 'Payable: Rs. ' . number_format($selectedScrapper->current_balance, 0)
                                        : ($selectedScrapper->current_balance < 0
                                            ? 'Receivable: Rs. ' .
                                                number_format(abs($selectedScrapper->current_balance), 0)
                                            : 'Account settled'))
                                    : ''"
                                :quick-create="auth()->user()->hasPermission('scrappers.manage') ? route('lookups.scrappers.quick-create') : null"
                                quick-label="Add Scrapper" /></div>

                        <div class="col-md-6"><label for="weight" class="form-label">Weight (KG)</label><input type="number"
                                name="weight_kg" id="weight" class="form-control" min="0.001" step="0.001"
                                value="{{ old('weight_kg') }}" required></div>
                        <div class="col-md-6 money-field"><label for="rate" class="form-label">Rate per KG</label><input type="number"
                                name="rate_per_kg" id="rate" class="form-control" min="0" step="1"
                                value="{{ old('rate_per_kg') }}"></div>
                        <div class="col-md-6 money-field"><label for="method" class="form-label">Payment Type</label><select
                                name="payment_method" id="method" class="form-select">
                                <option value="credit" @selected(old('payment_method', 'credit') === 'credit')>Credit</option>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                                <option value="bank" @selected(old('payment_method') === 'bank')>Bank</option>
                            </select></div>
                        <div class="col-md-6 money-field"><label for="paid" class="form-label">Amount Paid / Received</label><input
                                type="number" name="paid_amount" id="paid" class="form-control" min="0"
                                step="1" value="{{ old('paid_amount', 0) }}"></div>
                        <div class="col-md-6 money-field"><label for="field-reference-no" class="form-label">Bank / Reference No.</label><input id="field-reference-no"
                                type="text" name="reference_no" class="form-control" value="{{ old('reference_no') }}">
                        </div>
                        <div class="col-12"><label for="field-notes" class="form-label">Notes</label>
                            <textarea id="field-notes" name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card-clean p-4 sticky-lg-top" style="top:90px">
                    <div class="fw-bold mb-3">Calculation</div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span>Weight</span><strong
                            id="weightText">0.000 KG</strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom money-field"><span>Rate</span><strong
                            id="rateText">Rs. 0</strong></div>
                    <div class="d-flex justify-content-between py-3 money-field"><span>Total</span><strong class="fs-5"
                            id="totalText">Rs. 0</strong></div>
                    <button class="btn btn-primary w-100 mt-3">Save Scrap Transaction</button>
                </div>
            </div>
        </div>
    </form>
@endsection
@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const type = document.getElementById('type'),
                partyType = document.getElementById('partyType'),
                weight = document.getElementById('weight'),
                rate = document.getElementById('rate'),
                method = document.getElementById('method'),
                paid = document.getElementById('paid');

            function sync() {
                const adjustment = type.value.startsWith('adjustment');
                document.querySelectorAll('.money-field').forEach(x => x.style.display = adjustment ? 'none' : '');
                document.querySelectorAll('.party-field').forEach(x => x.style.display = adjustment ? 'none' : '');
                const customerValue = document.querySelector('[data-name="customer_id"] .remote-select-value');
                const supplierValue = document.querySelector('[data-name="supplier_id"] .remote-select-value');
                const scrapperValue = document.querySelector('[data-name="scrapper_id"] .remote-select-value');
                if (!adjustment) {
                    document.querySelectorAll('.customer-party').forEach(x => x.style.display = partyType.value ===
                        'customer' ? '' : 'none');
                    document.querySelectorAll('.supplier-party').forEach(x => x.style.display = partyType.value ===
                        'supplier' ? '' : 'none');
                    if (customerValue) {
                        customerValue.disabled = partyType.value !== 'customer';
                        customerValue.required = partyType.value === 'customer';
                    }
                    if (supplierValue) {
                        supplierValue.disabled = partyType.value !== 'supplier';
                        supplierValue.required = partyType.value === 'supplier';
                    }
                    if (scrapperValue) {
                        scrapperValue.disabled = partyType.value !== 'scrapper';
                        scrapperValue.required = partyType.value === 'scrapper';
                    }
                } else {
                    if (customerValue) {
                        customerValue.disabled = true;
                        customerValue.required = false;
                    }
                    if (supplierValue) {
                        supplierValue.disabled = true;
                        supplierValue.required = false;
                    }
                    if (scrapperValue) {
                        scrapperValue.disabled = true;
                        scrapperValue.required = false;
                    }
                }
                if (method) {
                    const credit = method.value === 'credit';
                    paid.disabled = credit;
                    if (credit) paid.value = 0;
                }
                const w = Number(weight.value || 0),
                    r = Number(rate.value || 0);
                document.getElementById('weightText').textContent = w.toFixed(3) + ' KG';
                document.getElementById('rateText').textContent = 'Rs. ' + r.toLocaleString('en-PK', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
                document.getElementById('totalText').textContent = 'Rs. ' + (w * r).toLocaleString('en-PK', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }
            type.addEventListener('change', sync);
            partyType.addEventListener('change', sync);
            weight.addEventListener('input', sync);
            rate.addEventListener('input', sync);
            method.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
