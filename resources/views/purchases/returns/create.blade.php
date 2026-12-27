@extends('layouts.app')
@section('title', 'Purchase Return')
@section('page_heading', 'Purchase Return')
@section('content')
    <x-record-header title="Record Purchase Return"
        :back-url="auth()->user()->hasPermission('purchases.view') ? route('purchases.show', $purchase) : null"
        :back-label="'Back to '.$purchase->purchase_number" />
    <form method="POST" action="{{ route('purchases.returns.store', $purchase) }}"
        data-confirm="{{ $purchase->isCompanyReceipt() ? 'Returned batteries will be removed from stock. Any company credit is handled separately.' : 'Returned batteries will be removed from stock and the amount owed on the counterparty account will be reduced.' }}"
        data-confirm-title="Confirm Purchase Return" data-confirm-action="Record Purchase Return" data-confirm-danger="false">
        @csrf
        @include('components.financial-operation-key')
        <div class="row g-4">
        <div class="col-lg-8">
        <div class="card-clean transaction-items-card">
            <div class="p-3 border-bottom">
                <div class="fw-bold">Batteries to Return</div>
                <div class="small text-secondary">{{ $purchase->counterparty?->name }} · {{ $purchase->purchase_date->format('d M Y') }}</div>
            </div>
            <div class="table-responsive">
                <table class="table table-clean align-middle transaction-items-table mb-0">
                    <thead><tr>
                        <th>Battery</th><th>Received</th><th>Already Returned</th><th>Current Stock</th>
                        @unless ($purchase->isCompanyReceipt()) <th>Unit Rate</th> @endunless
                        <th>Return Quantity</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($purchase->items as $index => $item)
                            @php
                                $availableQuantity = min($item->returnable_quantity, (int) ($item->product?->current_stock ?? 0));
                            @endphp
                            <tr>
                                <td data-label="Battery">
                                    <strong>{{ $item->product_model_snapshot }}</strong>
                                    <div class="small text-secondary">{{ $item->company_name_snapshot }}</div>
                                    <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item->id }}">
                                </td>
                                <td data-label="Received">{{ $item->quantity }}</td>
                                <td data-label="Already Returned">{{ $item->returned_quantity }}</td>
                                <td data-label="Current Stock">{{ $item->product?->current_stock ?? 0 }}</td>
                                @unless ($purchase->isCompanyReceipt()) <td data-label="Unit Rate">Rs. {{ number_format((float) $item->unit_price) }}</td> @endunless
                                <td data-label="Return Quantity">
                                    <input type="number" class="form-control return-qty qty-input" name="items[{{ $index }}][quantity]"
                                        aria-label="Return quantity for {{ $item->product_model_snapshot }}, line {{ $loop->iteration }}"
                                        aria-describedby="returnQuantityLimit{{ $index }}" min="0" max="{{ $availableQuantity }}"
                                        value="{{ old('items.'.$index.'.quantity', 0) }}" data-rate="{{ $item->unit_price }}" @disabled($availableQuantity <= 0)>
                                    <div id="returnQuantityLimit{{ $index }}" class="small text-secondary mt-1">Max {{ $availableQuantity }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        </div>
        <div class="col-lg-4">
        <div class="card-clean p-3 mb-4 sticky-lg-top" style="top:90px">
            <div class="fw-bold mb-3">Return Details</div>
            @if ($purchase->isCompanyReceipt() && $purchase->postedInvoice)
                <div class="alert alert-light border small mb-3">
                    <div>After saving this return, record the credit on
                        @if (auth()->user()->hasPermission('purchases.view'))
                            <a href="{{ route('company-invoices.show', $purchase->postedInvoice) }}">{{ $purchase->postedInvoice->invoice_number }}</a>.
                        @else
                            {{ $purchase->postedInvoice->invoice_number }}.
                        @endif
                    </div>
                </div>
            @endif
            <div class="row g-3">
                <div class="col-12"><label for="returnDate" class="form-label">Return Date <span class="text-danger">*</span></label>
                    <input id="returnDate" type="date" class="form-control" name="return_date" value="{{ old('return_date', today()->toDateString()) }}" required>
                </div>
                <div class="col-12"><label for="returnNotes" class="form-label">Notes</label>
                    <textarea id="returnNotes" class="form-control" name="notes" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
            @unless ($purchase->isCompanyReceipt())
                <div class="d-flex justify-content-between gap-2 pt-3 mt-3 border-top"><span class="text-secondary">Return Total</span><strong id="returnTotal">Rs. 0</strong></div>
            @endunless
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn btn-primary">Record Purchase Return</button>
                @if (auth()->user()->hasPermission('purchases.view'))
                    <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light border">Cancel</a>
                @endif
            </div>
        </div>
        </div>
        </div>
    </form>
    @unless ($purchase->isCompanyReceipt())
        @push('scripts')
            <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                (() => {
                    const inputs = [...document.querySelectorAll('.return-qty')];
                    const total = document.getElementById('returnTotal');
                    function updateTotal() {
                        const amount = inputs.reduce((sum, input) => sum + Number(input.value) * Number(input.dataset.rate), 0);
                        total.textContent = 'Rs. ' + amount.toLocaleString('en-PK', {maximumFractionDigits: 0});
                    }
                    inputs.forEach(input => input.addEventListener('input', updateTotal));
                    updateTotal();
                })();
            </script>
        @endpush
    @endunless
@endsection
