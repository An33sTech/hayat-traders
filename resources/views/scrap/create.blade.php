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
                                <option value="guest" @selected(old('party_type') === 'guest')>Walk-in Customer</option>
                                <option value="supplier" @selected(old('party_type') === 'supplier')>Supplier</option>
                                <option value="scrapper" @selected(old('party_type') === 'scrapper')>Scrapper</option>
                            </select></div>
                        <div class="col-md-8" id="guestParty" hidden>
                            <label for="guestName" class="form-label">Walk-in customer name (optional)</label>
                            <input id="guestName" name="guest_name" class="form-control" maxlength="255" value="{{ old('guest_name') }}" disabled>
                        </div>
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
                        <div class="col-md-6"><label for="rate" class="form-label">Rate per KG (Rs.)</label><input type="number"
                                name="rate_per_kg" id="rate" class="form-control" min="0" step="1"
                                value="{{ old('rate_per_kg') }}" required>
                            <div class="form-check mt-2" id="averageOption" hidden>
                                <input type="checkbox" class="form-check-input" id="useAverage"
                                    @checked(old('transaction_type') !== 'adjustment_out' || !filled(old('rate_per_kg')))>
                                <label for="useAverage" class="form-check-label small">Use weighted-average cost</label>
                            </div>
                            <div id="rateHint" class="form-text" aria-live="polite"></div>
                            @error('rate_per_kg')<div class="small text-danger">{{ $message }}</div>@enderror
                        </div>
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
                    <div class="d-flex justify-content-between py-2 border-bottom"><span>Rate</span><strong
                            id="rateText">Rs. 0</strong></div>
                    <div class="d-flex justify-content-between py-3"><span>Total</span><strong class="fs-5"
                            id="totalText">Rs. 0</strong></div>
                    <button type="submit" id="saveScrap" class="btn btn-primary w-100 mt-3">Save Scrap Transaction</button>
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

            const date = document.getElementById('field-transaction-date');
            const useAverage = document.getElementById('useAverage');
            const hint = document.getElementById('rateHint');
            const save = document.getElementById('saveScrap');
            let average = null;
            let requestId = 0;

            async function updateRate() {
                const id = ++requestId;
                const outgoing = type.value === 'adjustment_out';
                document.getElementById('averageOption').hidden = !outgoing;
                rate.disabled = outgoing && useAverage.checked;
                save.disabled = rate.disabled;
                average = null;
                hint.textContent = type.value.startsWith('adjustment') ? 'Enter 0 for scrap with no cost.' : '';
                if (!rate.disabled) {
                    sync();
                    return;
                }

                rate.value = '';
                hint.textContent = 'Loading average cost…';
                sync();
                try {
                    const url = new URL(@json(route('scrap.adjustment-cost')));
                    url.searchParams.set('date', date.value);
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (!response.ok) throw new Error();
                    const result = await response.json();
                    if (id !== requestId) return;
                    average = result.average;
                    rate.value = Number(average.toFixed(2));
                    hint.textContent = 'Calculated for the selected date. Clear the checkbox to enter a rate.';
                    save.disabled = false;
                    sync();
                } catch {
                    if (id === requestId) hint.textContent = 'Check the date or clear the checkbox to enter a rate.';
                }
            }

            function sync() {
                const adjustment = type.value.startsWith('adjustment');
                method.disabled = partyType.disabled = adjustment;
                document.getElementById('field-reference-no').disabled = adjustment;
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
                    document.querySelectorAll('.scrapper-party').forEach(x => x.style.display = partyType.value ===
                        'scrapper' ? '' : 'none');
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
                const guest = !adjustment && partyType.value === 'guest';
                document.getElementById('guestParty').hidden = !guest;
                document.getElementById('guestName').disabled = !guest;
                method.querySelector('[value="credit"]').disabled = guest;
                if (guest && method.value === 'credit') method.value = 'cash';
                paid.readOnly = guest;
                if (guest) paid.value = Math.round(Number(weight.value) * Number(rate.value));
                if (method) {
                    const credit = method.value === 'credit';
                    paid.disabled = adjustment || credit;
                    if (credit) paid.value = 0;
                }
                const w = Number(weight.value || 0),
                    r = average ?? Number(rate.value || 0);
                document.getElementById('weightText').textContent = w.toFixed(3) + ' KG';
                document.getElementById('rateText').textContent = 'Rs. ' + r.toLocaleString('en-PK', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                });
                document.getElementById('totalText').textContent = 'Rs. ' + (w * r).toLocaleString('en-PK', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }
            type.addEventListener('change', () => {
                rate.value = '';
                useAverage.checked = true;
                updateRate();
            });
            useAverage.addEventListener('change', () => {
                if (!useAverage.checked) rate.value = Math.round(average ?? 0);
                updateRate();
            });
            date.addEventListener('change', updateRate);
            partyType.addEventListener('change', sync);
            weight.addEventListener('input', sync);
            rate.addEventListener('input', sync);
            method.addEventListener('change', sync);
            updateRate();
        })();
    </script>
@endpush
