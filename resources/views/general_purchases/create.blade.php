@extends('layouts.app')
@section('title', 'General Supplier Purchase')
@section('page_heading', 'General Supplier Purchase')
@section('content')
    <div class="mb-4"><a href="{{ route('general-purchases.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>General Supplier Purchases</a>
        <h1 class="page-title mt-2">General Supplier Purchase</h1>
    </div>
    <div class="card-clean p-3 p-md-4">
        <form method="POST" action="{{ route('general-purchases.store') }}">@csrf @include('components.financial-operation-key')<div class="row g-3">
                <div class="col-md-7"><label for="field-supplier-id_search" class="form-label">Supplier <span
                            class="text-danger">*</span></label><x-remote-select id="field-supplier-id" name="supplier_id" :url="route('lookups.suppliers')"
                        placeholder="Search supplier name or mobile..." :value="old('supplier_id', $selectedSupplier?->id)" :text="$selectedSupplier
                            ? ($selectedSupplier->business_name ?: $selectedSupplier->name) .
                                ($selectedSupplier->mobile ? ' · ' . $selectedSupplier->mobile : '')
                            : ''"
                        :subtitle="$selectedSupplier
                            ? $selectedSupplier->balance_label .
                                ' · Rs. ' .
                                number_format(abs($selectedSupplier->current_balance), 0)
                            : ''" :required="true" :quick-create="auth()->user()->hasPermission('suppliers.manage')
                            ? route('lookups.suppliers.quick-create')
                            : null" quick-label="Add Supplier" /></div>
                <div class="col-md-5"><label for="field-purchase-date" class="form-label">Purchase Date <span
                            class="text-danger">*</span></label><input id="field-purchase-date" type="date" name="purchase_date"
                        class="form-control" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required></div>
                <div class="col-12"><label for="field-description" class="form-label">Description <span class="text-danger">*</span></label><input id="field-description"
                        type="text" name="description" class="form-control" maxlength="500"
                        value="{{ old('description') }}" placeholder="e.g. Battery acid, transport, packaging material"
                        required></div>
                <div class="col-md-6"><label for="field-amount" class="form-label">Amount <span class="text-danger">*</span></label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input id="field-amount" type="number" name="amount"
                            class="form-control" min="1" step="1" value="{{ old('amount') }}" required></div>
                </div>
                <div class="col-md-6"><label for="field-reference-no" class="form-label">Reference No.</label><input id="field-reference-no" type="text"
                        name="reference_no" class="form-control" maxlength="100" value="{{ old('reference_no') }}"></div>
                <div class="col-md-4"><label for="paymentMethod" class="form-label">Payment Type <span
                            class="text-danger">*</span></label><select name="initial_payment_method" id="paymentMethod"
                        class="form-select">
                        <option value="credit" @selected(old('initial_payment_method', 'credit') === 'credit')>Credit</option>
                        <option value="cash" @selected(old('initial_payment_method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('initial_payment_method') === 'bank')>Bank</option>
                    </select></div>
                <div class="col-md-4"><label for="paidAmount" class="form-label">Amount Paid</label><input type="number" name="paid_amount"
                        id="paidAmount" class="form-control" min="0" step="1"
                        value="{{ old('paid_amount', 0) }}"></div>
                <div class="col-md-4"><label for="field-payment-reference-no" class="form-label">Payment Reference</label><input id="field-payment-reference-no" type="text"
                        name="payment_reference_no" class="form-control" maxlength="100"
                        value="{{ old('payment_reference_no') }}"></div>
                <div class="col-12"><label for="field-notes" class="form-label">Notes</label>
                    <textarea id="field-notes" name="notes" class="form-control" rows="3" maxlength="2000">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4"><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save
                    General Purchase</button><a href="{{ route('general-purchases.index') }}"
                    class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const method = document.getElementById('paymentMethod'),
                paid = document.getElementById('paidAmount');

            function sync() {
                const credit = method.value === 'credit';
                paid.disabled = credit;
                if (credit) paid.value = 0;
            }
            method.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
