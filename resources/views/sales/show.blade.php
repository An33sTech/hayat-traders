@extends('layouts.app')
@section('title', 'Invoice ' . $sale->invoice_number)
@section('page_heading', 'Sales Invoice Details')
@section('content')
    @php
        $user = auth()->user();
        $active = $sale->status === 'active';
        $canEdit = $active && $user->hasPermission('sales.update');
        $canReceive = $active && $sale->customer && $sale->collectible_balance > 0
            && $user->hasPermission('payments.receive') && $user->hasPermission('customers.view');
        $canReturn = $active && $sale->items->contains(fn ($item) => $item->available_claim_quantity > 0) && $user->hasPermission('sales.return');
        $canCancel = $active && $user->hasPermission('sales.cancel')
            && ! $sale->items->contains(fn ($item) => $item->claims->contains(fn ($claim) => $claim->status !== 'cancelled'));
        $voidableReturns = $sale->allReturns->filter(fn ($return) => $return->status === 'posted'
            && $return->items->isNotEmpty()
            && $return->items->groupBy('product_id')->every(
                fn ($items) => (int) $items->first()->product?->current_stock >= $items->sum('quantity')
            ));
        $canVoidReturns = $active && $user->hasPermission('sales.return.void') && $voidableReturns->isNotEmpty();
    @endphp
    <x-record-header :title="$sale->invoice_number" :back-url="route('sales.index')" back-label="Back to Sales Invoices">
        <x-slot:status><x-status-badge :status="$sale->payment_display_status" /></x-slot:status>
        <x-slot:subtitle>
            {{ $sale->customer_display_name }}
            @if ($mobile = $sale->supplier?->mobile ?? $sale->customer?->mobile ?? $sale->guest_mobile)
                &middot; {{ $mobile }}
            @endif
            &middot; {{ $sale->invoice_date?->format('d F Y') }}
        </x-slot:subtitle>
        <x-slot:actions>
            @if ($canEdit)
                <a href="{{ route('sales.edit', $sale) }}" class="btn {{ $canReceive ? 'btn-outline-secondary' : 'btn-primary' }}">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit Invoice
                </a>
            @endif
            @if ($user->hasPermission('sales.print'))
                <a href="{{ route('sales.print', $sale) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Print
                </a>
            @endif
            @if ($canReceive)
                <a href="{{ route('customer-receipts.create', ['customer_id' => $sale->customer_id, 'sale_id' => $sale->id]) }}" class="btn btn-primary">
                    <i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Receive Payment
                </a>
            @endif
            @if ($canReturn)
                <a href="{{ route('sales.returns.create', $sale) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-return-left me-1" aria-hidden="true"></i>Record Sales Return
                </a>
            @endif
            @if ($canCancel)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelSaleModal">
                    <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>Cancel Invoice
                </button>
            @endif
        </x-slot:actions>
    </x-record-header>

    @if ($sale->status === 'cancelled')
        <div class="alert alert-danger border-danger-subtle mb-4">
            <div class="fw-bold"><i class="bi bi-x-octagon me-1"></i>This invoice is cancelled.</div>
            <div class="small mt-1">Cancelled {{ $sale->cancelled_at?->format('d M Y, h:i A') }} by
                {{ $sale->canceller?->name ?? 'System' }}.</div>
            <div class="small mt-1"><strong>Reason:</strong> {{ $sale->cancel_reason ?: '—' }}</div>
            <div class="small mt-1">Its buyer ledger, linked posted returns and receipts, battery stock and linked
                old-battery scrap were reversed through compensating entries. The original invoice remains for audit
                history.</div>
        </div>
    @endif

    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Invoice Total</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $sale->total_amount, 0) }}</div>
                <div class="small text-secondary">Subtotal Rs. {{ number_format((float) $sale->subtotal, 0) }} · Discount
                    Rs.
                    {{ number_format((float) $sale->discount_amount, 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Returns</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $sale->returned_amount, 0) }}</div>
                <div class="small text-secondary">Net invoice: Rs. {{ number_format((float) $sale->net_amount, 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Received</div>
                <div class="fs-4 fw-bold text-success">Rs. {{ number_format((float) $sale->paid_amount, 0) }}</div>
                <div class="small text-secondary">{{ $sale->payments->count() }} receipt(s)</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">{{ $sale->supplier_id ? 'Posted to Supplier Account' : 'Still Due on Invoice' }}</div>
                <div class="fs-4 fw-bold {{ (float) $sale->collectible_balance > 0 ? 'text-danger' : 'text-success' }}">Rs.
                    {{ number_format((float) $sale->collectible_balance, 0) }}</div>
                <div class="small text-secondary">
                    {{ ucfirst(str_replace('_', ' ', $sale->payment_display_status)) }}
                    @if ($sale->status === 'active' && $sale->overpaid_amount > 0)
                        · Rs. {{ number_format($sale->overpaid_amount, 0) }} customer credit
                    @endif
                </div>
            </div>
        </div>
    </div>


    @if ((float) $sale->scrap_amount > 0)
        <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <strong><i class="bi bi-recycle me-1"></i>Old Battery / Scrap Received</strong>
                <div class="small text-secondary">
                    @if ((float) $sale->scrap_weight_kg > 0)
                        {{ number_format((float) $sale->scrap_weight_kg, 3) }} KG × Rs.
                        {{ number_format((float) $sale->scrap_rate_per_kg, 0) }} per KG (approx.)
                    @else
                        Fixed scrap adjustment: Rs. {{ number_format((float) $sale->scrap_amount, 0) }}
                    @endif
                </div>
            </div>
            <div class="text-end">
                <div class="small text-secondary">Customer Credit</div><strong class="fs-5">Rs.
                    {{ number_format((float) $sale->scrap_amount, 0) }}</strong>
            </div>
        </div>
    @endif
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-clean mb-4">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Sold Batteries</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Battery</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Returned</th>
                                <th class="text-end">Rate</th>
                                <th class="text-end">Gross</th>
                                <th class="text-end">Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->company_name_snapshot }}</div>
                                        <div class="small text-secondary">{{ $item->product_model_snapshot }}</div>
                                        @if ($user->hasPermission('claims.create') || $user->hasPermission('claims.view'))
                                            @include('claims._sold-units')
                                        @endif
                                        @if (!empty($item->formatted_battery_details))
                                            <div class="mt-1 small">
                                                <span class="text-secondary">Battery Units:</span>
                                                @foreach ($item->formatted_battery_details as $detail)
                                                    <span class="badge bg-light text-dark border me-1 font-monospace">
                                                        {{ $detail['code'] ?: 'Unit' }}
                                                        @if (!empty($detail['vehicle']))
                                                            <span class="text-primary fw-normal ms-1"><i
                                                                    class="bi bi-truck me-1"></i>{{ $detail['vehicle'] }}</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $item->quantity }}</td>
                                    <td class="text-end">{{ $item->returned_quantity ?: '—' }}</td>
                                    <td class="text-end">Rs. {{ number_format((float) $item->unit_price, 0) }}</td>
                                    <td class="text-end">Rs. {{ number_format((float) $item->line_total, 0) }}</td>
                                    <td class="text-end fw-semibold">Rs.
                                        {{ number_format((float) $item->net_line_total, 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-clean mb-4">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Payments Received for This Invoice</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Receipt #</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>User</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sale->allPayments as $payment)
                                <tr>
                                    <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td>{{ $payment->payment_number }}@if ($payment->reference_no)
                                            <div class="small text-secondary">{{ $payment->reference_no }}</div>
                                        @endif
                                    </td>
                                    <td>{{ ucfirst($payment->method) }}</td>
                                    <td>
                                        @if ($payment->status === 'voided')
                                            <span class="badge badge-soft-neutral">Voided</span>
                                            <div class="small text-secondary mt-1">{{ $payment->void_reason }}</div>
                                        @else<span class="badge badge-soft-success">Posted</span>
                                        @endif
                                    </td>
                                    <td>{{ $payment->creator?->name ?? 'System' }}@if ($payment->status === 'voided')
                                            <div class="small text-secondary">Voided by
                                                {{ $payment->voider?->name ?? 'System' }}</div>
                                        @endif
                                    </td>
                                    <td
                                        class="text-end fw-semibold {{ $payment->status === 'voided' ? 'text-decoration-line-through text-secondary' : '' }}">
                                        Rs. {{ number_format((float) $payment->amount, 0) }}</td>
                                </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <x-empty-state title="No payments received for this invoice yet." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-clean">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">Sales Returns</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean">
                            <thead>
                                <tr>
                                    <th>Return #</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Status</th>
                                    <th>User</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sale->allReturns as $return)
                                    <tr class="{{ $return->status === 'voided' ? 'opacity-75' : '' }}">
                                        <td class="fw-semibold">{{ $return->return_number }}</td>
                                        <td>{{ $return->return_date?->format('d M Y') }}</td>
                                        <td>{{ $return->items->sum('quantity') }} unit(s)</td>
                                        <td>
                                            @if ($return->status === 'voided')
                                                <span class="badge badge-soft-neutral">Voided</span>
                                                <div class="small text-secondary mt-1">{{ $return->void_reason }}</div>
                                            @else<span class="badge badge-soft-success">Posted</span>
                                            @endif
                                        </td>
                                        <td>{{ $return->creator?->name ?? 'System' }}@if ($return->status === 'voided')
                                                <div class="small text-secondary">Voided by
                                                    {{ $return->voider?->name ?? 'System' }}</div>
                                            @endif
                                        </td>
                                        <td
                                            class="text-end {{ $return->status === 'voided' ? 'text-decoration-line-through text-secondary' : '' }}">
                                            Rs. {{ number_format((float) $return->total_amount, 0) }}</td>
                                        <td class="text-end text-nowrap">
                                            @if (auth()->user()->hasPermission('sales.print'))
                                                <a href="{{ route('sales.returns.print', [$sale, $return]) }}"
                                                    target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary me-1"
                                                    aria-label="Print sales return {{ $return->return_number }}"><i class="bi bi-printer" aria-hidden="true"></i></a>
                                            @endif
                                            @if ($canVoidReturns && $voidableReturns->contains($return))
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    aria-label="Void sales return {{ $return->return_number }}"
                                                    data-bs-toggle="modal" data-bs-target="#voidSaleReturnModal"
                                                    data-action="{{ route('sales.returns.void', [$sale, $return]) }}"
                                                    data-number="{{ $return->return_number }}">Void</button>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7">
                                                <x-empty-state title="No sales returns." />
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    @if ($sale->supplier_id)
                        <div class="card-clean p-3 mb-4">
                            <div class="fw-bold mb-1">Supplier Account</div>
                            {{ $sale->customer_display_name }}
                            @if($user->hasPermission('suppliers.view'))
                                @php($balance = $sale->supplier->current_balance)
                                <div>Current balance: Rs. {{ number_format(abs($balance)) }} {{ $balance > 0 ? 'Payable' : ($balance < 0 ? 'Receivable' : 'Settled') }}</div>
                                <a class="btn btn-sm btn-outline-secondary mt-2" href="{{ route('suppliers.show', $sale->supplier) }}">View Supplier Account</a>
                                @if($balance < 0 && $user->hasPermission('payments.settle'))
                                    <a class="btn btn-sm btn-primary mt-2" href="{{ route('supplier-receivable-settlements.create', ['supplier_id' => $sale->supplier_id]) }}">Receive Payment</a>
                                @endif
                            @endif
                        </div>
                    @elseif ($sale->customer)
                        <div class="card-clean p-3 mb-4">
                            <div class="fw-bold mb-1">Customer Balance</div>
                            <div class="small text-secondary mb-3">Simple account position after all recorded transactions.</div>
                            <div class="d-flex justify-content-between py-2 border-bottom gap-3"><span
                                    class="text-secondary">Before this invoice</span><strong class="text-end">
                                    @if ((float) $sale->previous_balance_snapshot > 0)
                                        Rs. {{ number_format((float) $sale->previous_balance_snapshot, 0) }} Outstanding
                                    @elseif((float) $sale->previous_balance_snapshot < 0)
                                        Rs. {{ number_format(abs((float) $sale->previous_balance_snapshot), 0) }} Customer Credit
                                    @else
                                        Settled
                                    @endif
                                </strong></div>
                            <div class="d-flex justify-content-between py-2 border-bottom gap-3"><span
                                    class="text-secondary">Current balance</span><strong
                                    class="text-end {{ $sale->customer->current_balance > 0 ? 'text-danger' : ($sale->customer->current_balance < 0 ? 'text-success' : '') }}">
                                    @if ($sale->customer->current_balance > 0)
                                        Rs. {{ number_format((float) $sale->customer->current_balance, 0) }} Outstanding
                                    @elseif($sale->customer->current_balance < 0)
                                        Rs. {{ number_format(abs((float) $sale->customer->current_balance), 0) }} Customer Credit
                                    @else
                                        Settled
                                    @endif
                                </strong></div>
                            <div class="small text-secondary mt-2">Outstanding means the customer has to pay Hayat Traders.
                                Customer Credit means an amount is available in the customer's favor.</div>
                            @if (auth()->user()->hasPermission('customers.view'))
                                <a href="{{ route('customers.show', $sale->customer) }}"
                                    class="btn btn-sm btn-outline-secondary w-100 mt-3">View Full Customer Account</a>
                            @endif
                        </div>
                    @else
                        <div class="card-clean p-3 mb-4">
                            <div class="fw-bold mb-1">Guest Customer</div>
                            <div class="small text-secondary mb-3">Counter sale / walk-in retail customer. No buyer ledger
                                maintained.</div>
                            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Guest
                                    Name</span><strong>{{ $sale->guest_name }}</strong></div>
                            @if ($sale->guest_mobile)
                                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Guest
                                        Mobile</span><strong>{{ $sale->guest_mobile }}</strong></div>
                            @endif
                            <div class="d-flex justify-content-between py-2"><span class="text-secondary">Payment</span><strong
                                    class="text-success"><i class="bi bi-check-circle me-1"></i>Settled via
                                    {{ ucfirst($sale->initial_payment_method) }}</strong></div>
                        </div>
                    @endif
                    <div class="card-clean p-3">
                        <div class="fw-bold mb-3">Invoice Information</div>
                        <div class="small text-secondary">Created by</div>
                        <div class="fw-semibold mb-2">{{ $sale->creator?->name ?? 'System' }}</div>
                        <div class="small text-secondary">Last updated by</div>
                        <div class="fw-semibold mb-2">{{ $sale->updater?->name ?? 'System' }}</div>
                        <div class="small text-secondary">Payment type at invoice</div>
                        <div class="fw-semibold mb-2">{{ ucfirst($sale->initial_payment_method) }}</div>
                        @if ($sale->vehicle_number)
                            <div class="small text-secondary">Vehicle Number</div>
                            <div class="fw-semibold mb-2"><i class="bi bi-truck me-1"></i>{{ $sale->vehicle_number }}</div>
                        @endif
                        <div class="small text-secondary">Notes</div>
                        <div class="mb-2">{{ $sale->notes ?: '—' }}</div>
                        @if ($sale->status === 'cancelled')
                            <div class="small text-secondary">Cancelled by</div>
                            <div class="fw-semibold mb-2">{{ $sale->canceller?->name ?? 'System' }} ·
                                {{ $sale->cancelled_at?->format('d M Y, h:i A') }}</div>
                            <div class="small text-secondary">Cancellation reason</div>
                            <div>{{ $sale->cancel_reason }}</div>
                        @endif
                    </div>
                </div>
            </div>
    @if ($canVoidReturns)
        <x-reason-dialog id="voidSaleReturnModal" title="Void Sales Return" confirm-label="Void Sales Return"
            reason-name="void_reason" :minlength="3">
            This removes the returned batteries from sellable stock and reverses any buyer ledger credit for this return.
            For a walk-in sale, it records the refund reversal.
            The return stays in the audit history.
        </x-reason-dialog>
    @endif

    @if ($canCancel)
        <x-reason-dialog id="cancelSaleModal" title="Cancel Sales Invoice" :reference="$sale->invoice_number"
            :action="route('sales.cancel', $sale)" confirm-label="Cancel Invoice" reason-name="cancel_reason" :minlength="3">
            This restores sold batteries to stock, reverses the buyer ledger entry, and voids linked posted receipts and returns.
            Any linked old-battery scrap is reversed if stock is available. An unsafe reversal blocks the cancellation.
        </x-reason-dialog>
    @endif

@endsection
