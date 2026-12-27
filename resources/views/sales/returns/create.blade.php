@extends('layouts.app')
@section('title', 'Sales Return')
@section('page_heading', 'Sales Return')
@section('content')
    <x-record-header title="Record Sales Return"
        :back-url="auth()->user()->hasPermission('sales.view') ? route('sales.show', $sale) : null"
        :back-label="'Back to '.$sale->invoice_number" />
    <form method="POST" action="{{ route('sales.returns.store', $sale) }}"
        data-confirm="{{ ($sale->customer_id || $sale->supplier_id) ? 'Returned batteries will be added to stock and the buyer account will be credited.' : 'Returned batteries will be added to stock, and the walk-in refund will be recorded.' }}"
        data-confirm-title="Confirm Sales Return" data-confirm-action="Record Sales Return" data-confirm-danger="false">
        @csrf @include('components.financial-operation-key')
        <div class="row g-4">
            <div class="col-lg-9">
                <div class="card-clean transaction-items-card">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">
                            {{ $sale->customer_display_name }}
                        </div>
                        <div class="small text-secondary">Invoice {{ $sale->invoice_number }} ·
                            {{ $sale->invoice_date?->format('d M Y') }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean align-middle transaction-items-table mb-0" role="table">
                            <thead>
                                <tr>
                                    <th>Battery</th>
                                    <th>Sold</th>
                                    <th>Already Returned</th>
                                    <th>Effective Net Value</th>
                                    <th style="width:160px">Return Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->items as $index => $item)
                                    <tr>
                                        <td data-label="Battery">
                                            <div class="fw-semibold">{{ $item->company_name_snapshot }}</div>
                                            <div class="small text-secondary">{{ $item->product_model_snapshot }}</div>
                                            <input type="hidden" name="items[{{ $index }}][sale_item_id]"
                                                value="{{ $item->id }}">
                                        </td>
                                        <td data-label="Sold">{{ $item->quantity }}</td>
                                        <td data-label="Already Returned">{{ $item->returned_quantity }}</td>
                                        <td data-label="Effective Net Value">Rs. {{ number_format((float) $item->net_line_total, 0) }}</td>
                                        <td data-label="Return Quantity">
                                            <div>
                                                <input type="number" class="form-control return-qty"
                                                    name="items[{{ $index }}][quantity]" min="0"
                                                    aria-label="Return quantity for {{ $item->company_name_snapshot }} {{ $item->product_model_snapshot }}, line {{ $loop->iteration }}"
                                                    aria-describedby="returnQuantityLimit{{ $index }}"
                                                    max="{{ $item->available_claim_quantity }}"
                                                    value="{{ old('items.' . $index . '.quantity', 0) }}"
                                                    data-net="{{ (float) $item->net_line_total }}"
                                                    data-qty="{{ (int) $item->quantity }}" @disabled($item->available_claim_quantity <= 0)>
                                                <div id="returnQuantityLimit{{ $index }}" class="small text-secondary mt-1">Max {{ $item->available_claim_quantity }}</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="card-clean p-3 sticky-lg-top" style="top:90px">
                    <label for="saleReturnDate" class="form-label">Return Date</label><input id="saleReturnDate" type="date" class="form-control"
                        name="return_date" value="{{ old('return_date', now()->format('Y-m-d')) }}" required>
                    <label for="saleReturnNotes" class="form-label mt-3">Notes</label>
                    <textarea id="saleReturnNotes" class="form-control" rows="3" name="notes">{{ old('notes') }}</textarea>
                    <div class="d-flex justify-content-between mt-3 py-2 border-top"><span>Estimated Return
                            Value</span><strong id="returnTotal">Rs. 0</strong></div>
                    <div class="small text-secondary mb-3">Final value uses the invoice's net price after discount and is
                        calculated exactly by the system.</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary">Record Sales Return</button>
                        @if (auth()->user()->hasPermission('sales.view'))
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-light border">Cancel</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const calculate = () => {
                    let total = 0;
                    document.querySelectorAll('.return-qty').forEach(input => {
                        const qty = Number(input.value || 0);
                        const soldQty = Number(input.dataset.qty || 1);
                        const net = Number(input.dataset.net || 0);
                        total += (net / soldQty) * qty;
                    });
                    document.getElementById('returnTotal').textContent = 'Rs. ' + total.toLocaleString('en-PK', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    });
                };
                document.querySelectorAll('.return-qty').forEach(input => input.addEventListener('input', calculate));
                calculate();
            })();
        </script>
    @endpush
@endsection
