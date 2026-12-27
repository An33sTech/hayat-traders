@extends('layouts.app')
@section('title', 'Settle Supplier Receivable')
@section('page_heading', 'Settle Supplier Receivable')
@section('content')
    <div class="mb-4"><a href="{{ route('supplier-payments.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Supplier Payments</a>
        <h1 class="page-title mt-2">Settle Supplier Receivable</h1>
        <div class="page-subtitle">Only suppliers who currently owe Hayat Traders appear in search.</div>
    </div>
    <form method="POST" action="{{ route('supplier-receivable-settlements.store') }}">@csrf @include('components.financial-operation-key')
        <div class="card-clean p-3 p-md-4">
            <div class="row g-3">
                <div class="col-md-6"><label for="field-supplier-id_search" class="form-label">Supplier <span
                            class="text-danger">*</span></label><x-remote-select id="field-supplier-id" name="supplier_id"
                        :url="route('lookups.supplier-receivables')" placeholder="Search supplier who owes us..."
                        :value="old('supplier_id', $selectedSupplier?->id)" :text="$selectedSupplier ? (($selectedSupplier->business_name ?: $selectedSupplier->name) . ($selectedSupplier->mobile ? ' · ' . $selectedSupplier->mobile : '')) : ''" :subtitle="$selectedSupplier ? 'Supplier receivable: Rs. ' . number_format(abs($selectedSupplier->current_balance), 0) : ''" :required="true" /></div>
                <div class="col-sm-6 col-md-3"><label for="amount" class="form-label">Amount Received <span
                            class="text-danger">*</span></label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" step="1" min="1"
                            class="form-control" name="amount" id="amount" value="{{ old('amount') }}" required></div>
                    <div id="settlementPreview" class="form-text"></div>
                </div>
                <div class="col-sm-6 col-md-3"><label for="field-method" class="form-label">Method <span
                            class="text-danger">*</span></label><select id="field-method" class="form-select" name="method" required>
                        <option value="cash">Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                    </select></div>
                <div class="col-sm-6 col-md-4"><label for="field-payment-date" class="form-label">Settlement Date</label><input id="field-payment-date" type="date"
                        class="form-control" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                        max="{{ today()->toDateString() }}" required></div>
                <div class="col-sm-6 col-md-8"><label for="field-reference-no" class="form-label">Bank / Reference #</label><input id="field-reference-no" type="text"
                        class="form-control" name="reference_no" value="{{ old('reference_no') }}"></div>
                <div class="col-12"><label for="field-notes" class="form-label">Notes</label><textarea id="field-notes" class="form-control" rows="2"
                        name="notes">{{ old('notes') }}</textarea></div>
            </div>
            <div class="small text-secondary mt-3">Money received reduces the supplier receivable toward zero.</div>
            <div class="d-flex flex-wrap gap-2 mt-3"><button type="submit" class="btn btn-primary">Save Receivable
                    Settlement</button><a href="{{ route('supplier-payments.index') }}"
                    class="btn btn-light border">Cancel</a></div>
        </div>
    </form>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(() => { const root = document.querySelector('[data-name="supplier_id"]'), amount = document.getElementById('amount'), preview = document.getElementById('settlementPreview'); function setBalance(b) { const receivable = Math.max(0, -Number(b || 0)); amount.max = receivable ? receivable.toFixed(0) : ''; preview.textContent = receivable ? 'Maximum current settlement: Rs. ' + receivable.toLocaleString('en-PK', { minimumFractionDigits: 0, maximumFractionDigits: 0 }) : 'Search and select a supplier receivable.'; } root?.addEventListener('remote-select:selected', e => setBalance(e.detail.meta?.balance)); root?.addEventListener('remote-select:cleared', () => setBalance(0)); setBalance({{ (float) ($selectedSupplier?->current_balance ?? 0) }}); })();</script>
    @endpush
@endsection