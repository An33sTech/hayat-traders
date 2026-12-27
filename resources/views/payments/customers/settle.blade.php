@extends('layouts.app')
@section('title', 'Settle Customer Credit')
@section('page_heading', 'Settle Customer Credit')
@section('content')
    <div class="mb-4"><a href="{{ route('customer-receipts.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Customer Payments</a>
        <h1 class="page-title mt-2">Settle Customer Credit</h1>
    </div>
    <form method="POST" action="{{ route('customer-credit-settlements.store') }}">@csrf @include('components.financial-operation-key')
        <div class="card-clean p-3 p-md-4">
            <div class="row g-3">
                <div class="col-md-6"><label for="field-customer-id_search" class="form-label">Customer <span
                            class="text-danger">*</span></label><x-remote-select id="field-customer-id" name="customer_id"
                        :url="route('lookups.customer-credits')" placeholder="Search customer with credit..."
                        :value="old('customer_id', $selectedCustomer?->id)" :text="$selectedCustomer
            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
            ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
            : ''" :subtitle="$selectedCustomer
            ? 'Customer credit: Rs. ' . number_format(abs($selectedCustomer->current_balance), 0)
            : ''" :required="true" /></div>
                <div class="col-sm-6 col-md-3"><label for="amount" class="form-label">Settlement Amount <span
                            class="text-danger">*</span></label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" step="1" min="1"
                            class="form-control" name="amount" id="amount" value="{{ old('amount') }}" required></div>
                    <div id="settlementPreview" class="form-text"></div>
                </div>
                <div class="col-sm-6 col-md-3"><label for="field-method" class="form-label">Paid Through <span
                            class="text-danger">*</span></label><select id="field-method" class="form-select" name="method" required>
                        <option value="cash">Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                    </select></div>
                <div class="col-sm-6 col-md-4"><label for="field-payment-date" class="form-label">Settlement Date</label><input id="field-payment-date" type="date"
                        class="form-control" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                        max="{{ today()->toDateString() }}" required></div>
                <div class="col-sm-6 col-md-8"><label for="field-reference-no" class="form-label">Bank / Reference #</label><input id="field-reference-no" type="text"
                        class="form-control" name="reference_no" value="{{ old('reference_no') }}"></div>
                <div class="col-12"><label for="field-notes" class="form-label">Notes</label>
                    <textarea id="field-notes" class="form-control" rows="2" name="notes">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="small text-secondary mt-3">This payout reduces the customer's credit balance toward zero.</div>
            <div class="d-flex flex-wrap gap-2 mt-3"><button type="submit" class="btn btn-primary">Save Credit
                    Settlement</button><a href="{{ route('customer-receipts.index') }}"
                    class="btn btn-light border">Cancel</a></div>
        </div>
    </form>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const root = document.querySelector('[data-name="customer_id"]'),
                    amount = document.getElementById('amount'),
                    preview = document.getElementById('settlementPreview');

                function setBalance(b) {
                    const credit = Math.max(0, -Number(b || 0));
                    amount.max = credit ? credit.toFixed(0) : '';
                    preview.textContent = credit ? 'Maximum current settlement: Rs. ' + credit.toLocaleString('en-PK', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    }) : 'Search and select a customer with credit.';
                }
                root?.addEventListener('remote-select:selected', e => setBalance(e.detail.meta?.balance));
                root?.addEventListener('remote-select:cleared', () => setBalance(0));
                setBalance({{ (float) ($selectedCustomer?->current_balance ?? 0) }});
            })();
        </script>
    @endpush
@endsection