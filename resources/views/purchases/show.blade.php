@extends('layouts.app')
@section('title', 'Purchase ' . $purchase->purchase_number)
@section('page_heading', 'Purchase Details')
@section('content')
    @php
        $user = auth()->user();
        $active = $purchase->status === 'active';
        $canEdit = $active && !$purchase->postedInvoice && $user->hasPermission('purchases.update');
        $canCancel = $active && !$purchase->postedInvoice && $user->hasPermission('purchases.cancel');
        $canBill = $active && !$purchase->postedInvoice && $purchase->isCompanyReceipt()
            && $purchase->items->sum('returnable_quantity') > 0 && $user->hasPermission('purchases.create');
        $canPay = $active && $purchase->supplier && !$purchase->supplier->trashed() && $purchase->balance_due > 0
            && $user->hasPermission('payments.make') && $user->hasPermission('suppliers.view');
        $canReturn = $active && $purchase->stocked_returnable_items_exists && $user->hasPermission('purchases.return');
        $voidableReturns = $purchase->allReturns->filter(fn ($return) => $return->status === 'posted'
            && $return->items->isNotEmpty()
            && (!$purchase->isCompanyReceipt() || $return->credit_date || !$purchase->postedInvoice
                || (int) $return->company_invoice_id === (int) $purchase->postedInvoice->id));
        $canVoidReturns = $active && $user->hasPermission('purchases.return.void') && $voidableReturns->isNotEmpty();
        $purchaseStatus = match (true) {
            !$active => $purchase->status,
            $purchase->isCompanyReceipt() => $purchase->postedInvoice ? 'invoiced' : 'unbilled',
            default => $purchase->payment_status,
        };
    @endphp
    <x-record-header :title="$purchase->purchase_number" :back-url="route('purchases.index', ['source' => $purchase->source === 'supplier' ? 'supplier' : 'company'])" back-label="Back to Battery Purchases">
        <x-slot:status><x-status-badge :status="$purchaseStatus" /></x-slot:status>
        <x-slot:subtitle>{{ $purchase->counterparty?->name }} &middot; {{ $purchase->purchase_date?->format('d F Y') }}</x-slot:subtitle>
        <x-slot:actions>
            @if ($canEdit)
                <a href="{{ route('purchases.edit', $purchase) }}" class="btn {{ $canBill || $canPay ? 'btn-outline-secondary' : 'btn-primary' }}">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit Purchase
                </a>
            @endif
            <a href="{{ route('purchases.print', $purchase) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>Print
            </a>
            @if ($purchase->postedInvoice)
                <a href="{{ route('company-invoices.show', $purchase->postedInvoice) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-receipt me-1" aria-hidden="true"></i>View Company Invoice
                </a>
            @elseif ($canBill)
                <a href="{{ route('company-invoices.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create Company Invoice
                </a>
            @endif
            @if ($canPay)
                <a href="{{ route('supplier-payments.create', ['supplier_id' => $purchase->supplier_id, 'purchase_id' => $purchase->id]) }}" class="btn btn-primary">
                    <i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Record Payment
                </a>
            @endif
            @if ($canReturn)
                <a href="{{ route('purchases.returns.create', $purchase) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-return-left me-1" aria-hidden="true"></i>Record Purchase Return
                </a>
            @endif
            @if ($canCancel)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelPurchaseModal">
                    <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>Cancel Purchase
                </button>
            @endif
        </x-slot:actions>
    </x-record-header>
    @if($purchase->status === 'cancelled')
        <div class="alert alert-danger border-danger-subtle mb-4">
            <div class="fw-bold"><i class="bi bi-x-octagon me-1"></i>This purchase is cancelled.</div>
            <div class="small mt-1">Cancelled {{ $purchase->cancelled_at?->format('d M Y, h:i A') }} by
                {{ $purchase->canceller?->name ?? 'System' }}.</div>
            <div class="small mt-1"><strong>Reason:</strong> {{ $purchase->cancel_reason ?: '—' }}</div>
            <div class="small mt-1">Stock movements and any posted returns, payments, and ledger entries were reversed
                through compensating entries. The original purchase remains for audit history.</div>
        </div>
    @endif
    @if ($purchase->isCompanyReceipt())
        <div class="card-clean p-3 mb-4 d-flex flex-wrap gap-3 justify-content-between">
            <div><strong>Stock Receipt</strong> · {{ $purchase->items->sum('quantity') }} units received</div>
            <x-status-badge :status="$purchase->status === 'cancelled' ? 'cancelled' : ($purchase->postedInvoice ? 'invoiced' : 'unbilled')" />
        </div>
    @else
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Purchase Total</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $purchase->total_amount, 0) }}</div>
                <div class="small text-secondary">{{ ucfirst($purchase->initial_payment_method) }} at purchase</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Returns</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $purchase->returned_amount, 0) }}</div>
                <div class="small text-secondary">Net: Rs. {{ number_format((float) $purchase->net_amount, 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Paid</div>
                <div class="fs-4 fw-bold text-success">Rs. {{ number_format((float) $purchase->paid_amount, 0) }}</div>
                <div class="small text-secondary">{{ $purchase->payments->count() }} payment(s)</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary fw-semibold">Balance Due</div>
                <div class="fs-4 fw-bold {{ (float) $purchase->balance_due > 0 ? 'text-danger' : 'text-success' }}">Rs.
                    {{ number_format((float) $purchase->balance_due, 0) }}</div>
                <div class="small text-secondary">
                    {{ $purchase->status === 'cancelled' ? 'Cancelled' : ucfirst($purchase->payment_status) }}
                    @if($purchase->status === 'active' && $purchase->overpaid_amount > 0)
                        · Rs. {{ number_format($purchase->overpaid_amount, 0) }} account credit
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-clean mb-4">
                <div class="p-3 border-bottom d-flex justify-content-between">
                    <div>
                        <div class="fw-bold">Purchased Batteries</div>
                        @unless ($purchase->isCompanyReceipt())
                            <div class="small text-secondary">Invoice reference {{ $purchase->supplier_invoice_number ?: '—' }}</div>
                        @endunless
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Battery</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Returned</th>
                                @unless ($purchase->isCompanyReceipt())
                                    <th class="text-end">Rate</th>
                                    <th class="text-end">Amount</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody>@foreach($purchase->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->company_name_snapshot }}</div>
                                    <div class="small text-secondary">{{ $item->product_model_snapshot }}</div>
                                </td>
                                <td class="text-end">{{ $item->quantity }}</td>
                                <td class="text-end">{{ $item->returned_quantity ?: '—' }}</td>
                                @unless ($purchase->isCompanyReceipt())
                                    <td class="text-end">Rs. {{ number_format((float) $item->unit_price, 0) }}</td>
                                    <td class="text-end fw-semibold">Rs. {{ number_format((float) $item->line_total, 0) }}</td>
                                @endunless
                        </tr>@endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @unless ($purchase->isCompanyReceipt())
            <div class="card-clean mb-4">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Payments Applied to This Purchase</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Payment #</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>User</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchase->allPayments as $payment)
                                <tr>
                                    <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td>{{ $payment->payment_number }}@if($payment->reference_no)
                                    <div class="small text-secondary">{{ $payment->reference_no }}</div>@endif
                                    </td>
                                    <td>{{ ucfirst($payment->method) }}</td>
                                    <td>@if($payment->status === 'voided')<span class="badge badge-soft-neutral">Voided</span>
                                    <div class="small text-secondary mt-1">{{ $payment->void_reason }}</div>@else<span
                                        class="badge badge-soft-success">Posted</span>@endif
                                    </td>
                                    <td>{{ $payment->creator?->name ?? 'System' }}@if($payment->status === 'voided')
                                        <div class="small text-secondary">Voided by {{ $payment->voider?->name ?? 'System' }}
                                    </div>@endif
                                    </td>
                                    <td
                                        class="text-end fw-semibold {{ $payment->status === 'voided' ? 'text-decoration-line-through text-secondary' : '' }}">
                                        Rs. {{ number_format((float) $payment->amount, 0) }}</td>
                                </tr>
                            @empty<tr>
                                <td colspan="6"><x-empty-state title="No payments applied to this purchase." /></td>
                            </tr>@endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endunless
            <div class="card-clean">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Purchase Returns</div>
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
                                @unless ($purchase->isCompanyReceipt()) <th class="text-end">Amount</th> @endunless
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchase->allReturns as $return)
                                <tr class="{{ $return->status === 'voided' ? 'opacity-75' : '' }}">
                                    <td class="fw-semibold">{{ $return->return_number }}</td>
                                    <td>{{ $return->return_date?->format('d M Y') }}</td>
                                    <td>{{ $return->items->sum('quantity') }} unit(s)</td>
                                    <td>@if($return->status === 'voided')<span class="badge badge-soft-neutral">Voided</span>
                                    <div class="small text-secondary mt-1">{{ $return->void_reason }}</div>@else<span
                                        class="badge badge-soft-success">Posted</span>@endif
                                    </td>
                                    <td>{{ $return->creator?->name ?? 'System' }}@if($return->status === 'voided')
                                        <div class="small text-secondary">Voided by {{ $return->voider?->name ?? 'System' }}
                                    </div>@endif
                                    </td>
                                    @unless ($purchase->isCompanyReceipt())
                                    <td
                                        class="text-end {{ $return->status === 'voided' ? 'text-decoration-line-through text-secondary' : '' }}">
                                        Rs. {{ number_format((float) $return->total_amount, 0) }}</td>
                                    @endunless
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('purchases.returns.print', [$purchase, $return]) }}" target="_blank" rel="noopener"
                                            class="btn btn-sm btn-outline-secondary me-1"
                                            aria-label="Print purchase return {{ $return->return_number }}"><i class="bi bi-printer" aria-hidden="true"></i></a>
                                        @if ($canVoidReturns && $voidableReturns->contains($return))
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                aria-label="Void purchase return {{ $return->return_number }}"
                                                data-bs-toggle="modal" data-bs-target="#voidPurchaseReturnModal"
                                                data-action="{{ route('purchases.returns.void', [$purchase, $return]) }}"
                                                data-number="{{ $return->return_number }}">Void</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty<tr>
                                <td colspan="{{ $purchase->isCompanyReceipt() ? 6 : 7 }}"><x-empty-state title="No purchase returns." /></td>
                            </tr>@endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            @if($purchase->company && !$purchase->isCompanyReceipt())
                <div class="card-clean p-3 mb-4">
                    <div class="fw-bold mb-3">Company Account</div>
                    <div class="mb-2">
                        <span class="text-secondary">Battery Company</span>
                        <div class="fw-semibold">{{ $purchase->counterparty?->name }}</div>
                    </div>
                    <div class="mb-2">
                        <span class="text-secondary">Current Company Balance</span>
                        <div
                            class="fs-5 fw-bold {{ $purchase->company->current_balance > 0 ? 'text-danger' : 'text-success' }}">
                            Rs. {{ number_format(abs($purchase->company->current_balance), 0) }}
                        </div>
                        <div class="small text-secondary">{{ $purchase->company->balance_label }}</div>
                    </div>
                    @if ($user->hasPermission('companies.view'))
                        <a href="{{ route('companies.show', $purchase->company) }}" class="btn btn-outline-secondary w-100 mt-2">Open Company Ledger</a>
                    @endif
                </div>
            @endif
            <div class="card-clean p-3">
                <div class="fw-bold mb-3">Purchase Information</div>
                <div class="small text-secondary">Created by</div>
                <div class="fw-semibold mb-2">{{ $purchase->creator?->name ?? 'System' }}</div>
                <div class="small text-secondary">Last updated by</div>
                <div class="fw-semibold mb-2">{{ $purchase->updater?->name ?? 'System' }}</div>
                @unless ($purchase->isCompanyReceipt())
                    <div class="small text-secondary">Payment type at purchase</div>
                    <div class="fw-semibold mb-2">{{ ucfirst($purchase->initial_payment_method) }}</div>
                @endunless
                <div class="small text-secondary">Notes</div>
                <div class="mb-2">{{ $purchase->notes ?: '—' }}</div>
                @if($purchase->status === 'cancelled')
                    <div class="small text-secondary">Cancelled by</div>
                    <div class="fw-semibold mb-2">{{ $purchase->canceller?->name ?? 'System' }} ·
                        {{ $purchase->cancelled_at?->format('d M Y, h:i A') }}</div>
                    <div class="small text-secondary">Cancellation reason</div>
                    <div>{{ $purchase->cancel_reason }}</div>
                @endif
            </div>
        </div>
    </div>
    @if ($canVoidReturns)
        <x-reason-dialog id="voidPurchaseReturnModal" title="Void Purchase Return" confirm-label="Void Purchase Return"
            reason-name="void_reason" :minlength="3">
            This restores the returned batteries to stock and reverses any linked ledger credit.
            Resolve any blocking company invoice or posted incentive before voiding the return.
        </x-reason-dialog>
    @endif

    @if ($canCancel)
        <x-reason-dialog id="cancelPurchaseModal" title="Cancel Purchase" :reference="$purchase->purchase_number"
            :action="route('purchases.cancel', $purchase)" confirm-label="Cancel Purchase" reason-name="cancel_reason" :minlength="3">
            This removes purchased batteries from stock, reverses any purchase ledger entry, and voids linked posted payments and returns.
            Insufficient stock or a linked posted incentive can block the cancellation.
        </x-reason-dialog>
    @endif

@endsection
