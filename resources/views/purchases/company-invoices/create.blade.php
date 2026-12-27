@extends('layouts.app')
@section('title', 'New Company Invoice')
@section('page_heading', 'New Company Invoice')
@section('content')
    @php
        $backUrl = auth()->user()->hasPermission('purchases.view')
            ? ($receipt ? route('purchases.show', $receipt) : route('company-invoices.index', ['company_id' => $company?->id]))
            : null;
    @endphp
    <x-record-header title="New Company Invoice" :back-url="$backUrl"
        :back-label="$receipt ? 'Back to ' . $receipt->purchase_number : 'Back to Company Invoices'" />

    <form method="POST" action="{{ route('company-invoices.store') }}">
        @csrf
        @include('components.financial-operation-key')
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-clean mb-4">
                    <div class="p-3 border-bottom fw-bold">Invoice Details</div>
                    <div class="p-3 p-md-4 row g-3">
                        <div class="col-md-6">
                            <label for="invoice_company_search" class="form-label">Battery Company <span class="text-danger">*</span></label>
                            <x-remote-select id="invoice_company" name="company_id" :url="route('lookups.companies')"
                                :value="$company?->id" :text="$company?->name ?? ''" placeholder="Search companies..." :required="true" />
                        </div>
                        <div class="col-md-6">
                            <label for="invoice_receipt_search" class="form-label">Unbilled Stock Receipt <span class="text-danger">*</span></label>
                            <x-remote-select id="invoice_receipt" name="purchase_id"
                                :url="$company ? route('lookups.companies.unbilled-receipts', $company) : ''"
                                :value="$receipt?->id" :text="$receipt?->purchase_number ?? ''"
                                :subtitle="$receipt ? $receipt->purchase_date->format('d M Y').' · '.($receipt->received_units - $receipt->returned_units).' units to invoice' : ''"
                                placeholder="Search receipt number..." :required="true" />
                            <div id="invoiceReceiptHelp" @class(['form-text', 'd-none' => $company])>Select a company to find its unbilled receipts.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="companyReference" class="form-label">Company Invoice Reference <span class="text-danger">*</span></label>
                            <input id="companyReference" name="company_reference" class="form-control" maxlength="100" value="{{ old('company_reference') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="invoiceDate" class="form-label">Invoice Date <span class="text-danger">*</span></label>
                            <input id="invoiceDate" name="invoice_date" type="date" class="form-control" max="{{ today()->toDateString() }}"
                                value="{{ old('invoice_date', today()->toDateString()) }}" required>
                        </div>
                    </div>
                </div>

                <div class="card-clean p-3 p-md-4">
                    <details @if(old('gross_amount') !== null || old('adjustment_percent') !== null || old('amount_breakdown')) open @endif>
                        <summary class="fw-bold">Rate and Adjustment <span class="text-secondary fw-normal">(Optional)</span></summary>
                        <div class="row g-3 mt-1">
                            <div class="col-sm-6">
                                <label for="invoiceGross" class="form-label">Gross Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rs.</span>
                                    <input id="invoiceGross" name="gross_amount" type="number" min="1" max="9999999999999"
                                        step="1" class="form-control" value="{{ old('gross_amount') }}">
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="invoiceAdjustment" class="form-label">Adjustment</label>
                                <div class="input-group">
                                    <input id="invoiceAdjustment" name="adjustment_percent" type="number" min="-100" max="100"
                                        step="0.0001" class="form-control" value="{{ old('adjustment_percent') }}" aria-describedby="invoiceAdjustmentHelp">
                                    <span class="input-group-text">%</span>
                                </div>
                                <div id="invoiceAdjustmentHelp" class="form-text">Enter −5 for a 5% discount.</div>
                            </div>
                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div><span class="text-secondary me-2">Calculated Total</span>
                                    <output id="invoiceCalculated" for="invoiceGross invoiceAdjustment" class="fw-semibold">—</output>
                                </div>
                                <button type="button" id="useCalculatedTotal" class="btn btn-sm btn-outline-primary" disabled>Use Calculated Total</button>
                            </div>
                            <div class="col-12">
                                <label for="amountBreakdown" class="form-label">Notes</label>
                                <textarea id="amountBreakdown" name="amount_breakdown" maxlength="2000" rows="2" class="form-control"
                                    placeholder="10 × Rs. 10,000, less 5% discount">{{ old('amount_breakdown') }}</textarea>
                            </div>
                        </div>
                    </details>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-clean p-3 mb-4 sticky-lg-top" style="top:90px">
                    <div class="fw-bold mb-3">Summary</div>
                    <label for="invoiceTotal" class="form-label">Final Invoice Total <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input id="invoiceTotal" name="total_amount" type="number" min="1" max="9999999999999" step="1" class="form-control"
                            value="{{ old('total_amount') }}" required>
                    </div>
                    <div class="form-text">Use the final amount shown on the company’s bill.</div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Post Invoice</button>
                        @if ($backUrl)
                            <a href="{{ $backUrl }}" class="btn btn-light border">Cancel</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const party = document.querySelector('[data-name="company_id"]');
                const receipt = document.querySelector('[data-name="purchase_id"]');
                const receiptSearch = document.getElementById('invoice_receipt_search');
                const receiptValue = document.getElementById('invoice_receipt');
                const receiptHelp = document.getElementById('invoiceReceiptHelp');
                const lookupTemplate = @json(route('lookups.companies.unbilled-receipts', ['company' => '__company__']));

                function setReceiptCompany(companyId, clear = false) {
                    if (clear) receipt._remoteSelect?.clear();
                    receipt.dataset.url = companyId ? lookupTemplate.replace('__company__', encodeURIComponent(companyId)) : '';
                    receiptSearch.disabled = !companyId;
                    receiptValue.disabled = !companyId;
                    receiptHelp.classList.toggle('d-none', Boolean(companyId));
                }

                party.addEventListener('remote-select:selected', event => setReceiptCompany(event.detail.id, true));
                party.addEventListener('remote-select:cleared', () => setReceiptCompany('', true));
                setReceiptCompany(@json($company?->id));

                const gross = document.getElementById('invoiceGross');
                const adjustment = document.getElementById('invoiceAdjustment');
                const calculated = document.getElementById('invoiceCalculated');
                const useTotal = document.getElementById('useCalculatedTotal');
                const invoiceTotal = document.getElementById('invoiceTotal');

                function adjustedTotal() {
                    if (!gross.value || !adjustment.value || !gross.validity.valid || !adjustment.validity.valid) return null;
                    return Math.round(Number(gross.value) * (1 + Number(adjustment.value) / 100));
                }

                function updateTotal() {
                    const amount = adjustedTotal();
                    calculated.textContent = amount === null ? '—' : 'Rs. ' + amount.toLocaleString('en-PK');
                    useTotal.disabled = amount === null || amount < Number(invoiceTotal.min) || amount > Number(invoiceTotal.max);
                }

                gross.addEventListener('input', updateTotal);
                adjustment.addEventListener('input', updateTotal);
                useTotal.addEventListener('click', () => {
                    invoiceTotal.value = adjustedTotal();
                    invoiceTotal.focus();
                });
                updateTotal();
            })();
        </script>
    @endpush
@endsection
