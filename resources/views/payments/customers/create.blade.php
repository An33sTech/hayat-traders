@extends('layouts.app')
@section('title', 'Customer Payment')
@section('page_heading', 'Customer Payment')
@section('content')
    @php
        $customer = $selectedCustomer;
    @endphp
    <div class="mb-4">
        <a href="{{ route('customer-receipts.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Customer Payments</a>
        <h1 class="page-title mt-2">Receive Customer Payment</h1>
    </div>
    <form method="POST" action="{{ route('customer-receipts.store') }}">@csrf @include('components.financial-operation-key')
        <div class="card-clean p-3 p-md-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="field-customer-id_search" class="form-label">Customer <span class="text-danger">*</span></label>
                    <x-remote-select id="field-customer-id" name="customer_id" :url="route('lookups.customers')"
                        placeholder="Type customer name or mobile..." :value="old('customer_id', $customer?->id)"
                        :text="$customer ? ($customer->business_name ?: $customer->name) . ($customer->mobile ? ' · ' . $customer->mobile : '') : ''" :subtitle="$customer ? ($customer->current_balance > 0 ? 'Outstanding: Rs. ' . number_format($customer->current_balance, 0) : ($customer->current_balance < 0 ? 'Customer credit: Rs. ' . number_format(abs($customer->current_balance), 0) : 'Account settled')) : ''"
                        :required="true" :quick-create="auth()->user()->hasPermission('customers.manage') ? route('lookups.customers.quick-create') : null" quick-label="Add Customer" />
                    <div class="form-text" id="customerBalance"></div>
                </div>
                <div class="col-md-6">
                    <label for="saleId" class="form-label">Apply to Invoice <span
                            class="text-secondary fw-normal">(optional)</span></label>
                    <select class="form-select" name="sale_id" id="saleId">
                        <option value="">General customer account payment</option>
                        @if ($selectedSale)
                            <option value="{{ $selectedSale->id }}" data-due="{{ $selectedSale->balance_due }}" selected>
                                {{ $selectedSale->invoice_number }} · {{ $selectedSale->invoice_date?->format('d M Y') }} · Due
                                Rs.
                                {{ number_format((float) $selectedSale->balance_due, 0) }}
                            </option>
                        @endif
                    </select>
                    <div class="form-text" id="invoiceHelp">Select a customer to load unpaid invoices.</div>
                    <div id="invoiceDue" class="small text-secondary mt-1"></div>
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
            <div class="small text-secondary mt-3">This payment reduces the amount the customer owes. Battery stock is not
                affected.</div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Save Customer Payment</button>
                <a href="{{ route('customer-receipts.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </form>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const party = document.querySelector('[data-name="customer_id"]'),
                    sale = document.getElementById('saleId'),
                    help = document.getElementById('invoiceHelp'),
                    due = document.getElementById('invoiceDue');
                let lookupVersion = 0;
                async function loadSales(customerId, keep = '') {
                    const version = ++lookupVersion;
                    sale.innerHTML = '<option value="">General customer account payment</option>';
                    due.textContent = '';
                    if (!customerId) {
                        help.textContent = 'Select a customer to load unpaid invoices.';
                        return;
                    }
                    help.textContent = 'Loading unpaid invoices…';
                    const response = await fetch(`{{ url('/lookups/customers') }}/${customerId}/open-sales`, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (version !== lookupVersion) return;
                    (data.results || []).forEach(item => {
                        const option = document.createElement('option');
                        option.value = item.id;
                        option.textContent = item.text + ' · ' + item.subtitle;
                        option.dataset.due = item.meta?.due || 0;
                        if (String(item.id) === String(keep)) option.selected = true;
                        sale.appendChild(option);
                    });
                    help.textContent = (data.results || []).length ?
                        'Choose a bill or leave General Account Payment selected.' :
                        'No unpaid invoices; you can still record a general account payment.';
                    syncDue();
                }

                function syncDue() {
                    const o = sale.selectedOptions[0];
                    due.textContent = o?.value ? 'Selected invoice due: Rs. ' + Number(o.dataset.due || 0).toLocaleString(
                        'en-PK', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    }) : 'General payment will reduce the overall customer balance.';
                }
                party?.addEventListener('remote-select:selected', e => loadSales(e.detail.id));
                party?.addEventListener('remote-select:cleared', () => loadSales(''));
                sale.addEventListener('change', syncDue);
                const initial = {{ (int) ($customer?->id ?? 0) }};
                if (initial) loadSales(initial, {{ (int) ($selectedSale?->id ?? 0) }});
            })();
        </script>
    @endpush
@endsection