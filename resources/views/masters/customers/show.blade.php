@extends('layouts.app')
@section('title', 'Customer Account')
@section('page_heading', 'Customer Account')
@section('content')
    @php
        $balance = $customer->current_balance;
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><a href="{{ route('customers.index') }}" class="small text-secondary"><i
                    class="bi bi-arrow-left me-1"></i>Customers</a>
            <h1 class="page-title mt-2">{{ $customer->name }}</h1>
            <div class="page-subtitle">{{ $customer->business_name ?: 'Individual customer' }} · {{ $customer->mobile }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('customers.statement', $customer) }}" target="_blank" class="btn btn-outline-secondary"><i
                    class="bi bi-printer me-1"></i>Statement</a>
            @if(auth()->user()->hasPermission('sales.create'))<a
                href="{{ route('sales.create', ['customer_id' => $customer->id]) }}" class="btn btn-primary"><i
            class="bi bi-receipt me-1"></i>New Invoice</a>@endif
            @if(auth()->user()->hasPermission('payments.receive') && auth()->user()->hasPermission('customers.view') && $balance > 0)<a
                href="{{ route('customer-receipts.create', ['customer_id' => $customer->id]) }}" class="btn btn-success"><i
            class="bi bi-cash-stack me-1"></i>Receive Payment</a>@endif
            @if(auth()->user()->hasPermission('payments.settle') && auth()->user()->hasPermission('customers.view') && $balance < 0)<a
                href="{{ route('customer-credit-settlements.create', ['customer_id' => $customer->id]) }}"
            class="btn btn-outline-primary"><i class="bi bi-arrow-up-right-circle me-1"></i>Settle Credit</a>@endif
            @if(auth()->user()->hasPermission('account_adjustments.create'))<a
                href="{{ route('account-adjustments.create', ['party_type' => 'customer', 'party_id' => $customer->id]) }}"
            class="btn btn-outline-warning"><i class="bi bi-journal-plus me-1"></i>Adjust Account</a>@endif
            @if(auth()->user()->hasPermission('customers.manage'))<a href="{{ route('customers.edit', $customer) }}"
            class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit Customer</a>@endif
        </div>
    </div>
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Current Balance</div>
                <div class="fs-4 fw-bold {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-dark') }}">
                    Rs. {{ number_format(abs($balance), 0) }}</div>
                <div class="small text-secondary">{{ $customer->balance_label }}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Opening Balance</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $customer->opening_balance, 0) }}</div>
                <div class="small text-secondary">{{ ucfirst($customer->opening_balance_type) }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-secondary fw-semibold">Status</div>
                <div class="fs-5 fw-bold text-dark">{{ $customer->is_active ? 'Active' : 'Inactive' }}</div>
                <div class="small text-secondary">{{ $customer->address ?: 'No address added' }}</div>
            </div>
        </div>
    </div>
    @if($canViewSales || $canViewPayments)
        <div class="row g-4 mb-4">
            @if($canViewSales)
                <div class="{{ $canViewPayments ? 'col-xl-7' : 'col-12' }}">
                    <div class="card-clean">
                        <div class="p-3 border-bottom d-flex justify-content-between">
                            <div>
                                <div class="fw-bold">Recent Sales Invoices</div>
                                <div class="small text-secondary">Latest invoices for this customer</div>
                            </div><a href="{{ route('sales.index', ['customer_id' => $customer->id]) }}"
                                class="btn btn-sm btn-outline-secondary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th class="text-end">Net</th>
                                        <th class="text-end">Due</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentSales as $sale)
                                        <tr>
                                            <td><a class="fw-semibold"
                                                    href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                                            <td>{{ $sale->invoice_date?->format('d M Y') }}</td>
                                            <td>@if($sale->status === 'cancelled')<span
                                            class="badge badge-soft-neutral">Cancelled</span>@else<x-status-badge
                                                    :status="$sale->payment_status" />@endif</td>
                                            <td
                                                class="text-end {{ $sale->status === 'cancelled' ? 'text-decoration-line-through text-secondary' : '' }}">
                                                Rs. {{ number_format((float) $sale->net_amount, 0) }}</td>
                                            <td class="text-end {{ (float) $sale->collectible_balance > 0 ? 'text-danger' : '' }}">Rs.
                                                {{ number_format((float) $sale->collectible_balance, 0) }}</td>
                                    </tr>@empty<tr>
                                        <td colspan="5"><x-empty-state title="No sales invoices yet." /></td>
                                    </tr>@endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
            @if($canViewPayments)
                <div class="{{ $canViewSales ? 'col-xl-5' : 'col-12' }}">
                    <div class="card-clean">
                        <div class="p-3 border-bottom d-flex justify-content-between">
                            <div>
                                <div class="fw-bold">Recent Cash / Bank Activity</div>
                                <div class="small text-secondary">Money received and customer credit paid back</div>
                            </div><a href="{{ route('customer-receipts.index', ['customer_id' => $customer->id]) }}"
                                class="btn btn-sm btn-outline-secondary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Reference</th>
                                        <th>Type</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPayments as $payment)@php
                                                                    $isSettlement = $payment->payment_type === 'customer_credit_settlement';
                                                                @endphp@php
                                            $isVoided = $payment->status === 'voided';
                                        @endphp
                                                                <tr class="{{ $isVoided ? 'opacity-75' : '' }}">
                                                                    <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                                                                    <td>{{ $payment->payment_number }}</td>
                                                                    <td>{{ $isSettlement ? 'Credit Paid' : 'Received' }} @if($isVoided)<span
                                                                    class="badge ms-1 badge-soft-neutral">Voided</span>@endif</td>
                                                                    <td
                                                                        class="text-end {{ $isVoided ? 'text-secondary text-decoration-line-through' : ($isSettlement ? 'text-danger' : 'text-success') }}">
                                                                        {{ $isSettlement ? '- ' : '+ ' }}Rs. {{ number_format((float) $payment->amount, 0) }}</td>
                                    </tr>@empty<tr>
                                        <td colspan="4"><x-empty-state title="No cash or bank activity yet." /></td>
                                    </tr>@endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
    <div class="card-clean">
        <div class="p-3 border-bottom">
            <div class="fw-bold">Customer Account History</div>
            <div class="small text-secondary">This history shows how the customer balance increased or decreased after each
                transaction.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Details</th>
                        <th class="text-end">Balance Added</th>
                        <th class="text-end">Balance Reduced</th>
                        <th class="text-end">Running Balance</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerEntries as $entry)
                        <tr>
                            <td class="text-nowrap">{{ $entry->entry_date?->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="fw-semibold">{{ ucwords(str_replace('_', ' ', $entry->entry_type)) }}</div>
                                <div class="small text-secondary">{{ $entry->note }}@if(!empty($entry->vehicle_number)) <span
                                class="text-dark fw-medium">(Veh: {{ $entry->vehicle_number }})</span>@endif</div>
                            </td>
                            <td class="text-end">
                                {{ (float) $entry->debit > 0 ? 'Rs. ' . number_format((float) $entry->debit, 0) : '—' }}</td>
                            <td class="text-end">
                                {{ (float) $entry->credit > 0 ? 'Rs. ' . number_format((float) $entry->credit, 0) : '—' }}</td>
                            <td class="text-end fw-semibold">@if((float) $entry->balance_after > 0) Rs.
                                {{ number_format((float) $entry->balance_after, 0) }} <small
                            class="text-danger">Outstanding</small> @elseif((float) $entry->balance_after < 0) Rs.
                                        {{ number_format(abs((float) $entry->balance_after), 0) }} <small class="text-success">Customer
                                    Credit</small> @else <span class="text-success">Settled</span> @endif</td>
                            <td>{{ $entry->user?->name ?? 'System' }}</td>
                    </tr>@empty<tr>
                        <td colspan="6"><x-empty-state title="No ledger entries yet." icon="bi-journal-text" /></td>
                    </tr>@endforelse
                </tbody>
            </table>
        </div>@if($ledgerEntries->hasPages())
        <div class="p-3 border-top">{{ $ledgerEntries->links() }}</div>@endif
    </div>
@endsection