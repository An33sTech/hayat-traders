@extends('layouts.app')
@section('title', 'Supplier Account')
@section('page_heading', 'Supplier Account')
@section('content')
    @php
        $balance = $supplier->current_balance;
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><a href="{{ route('suppliers.index') }}" class="small text-secondary"><i
                    class="bi bi-arrow-left me-1"></i>Suppliers</a>
            <h1 class="page-title mt-2">{{ $supplier->name }}</h1>
            <div class="page-subtitle">{{ $supplier->business_name ?: 'Supplier' }} · {{ $supplier->mobile }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('suppliers.statement', $supplier) }}" target="_blank" class="btn btn-outline-secondary"><i
                    class="bi bi-printer me-1"></i>Statement</a>
            @if(auth()->user()->hasPermission('purchases.create'))<a
                href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-primary"><i
            class="bi bi-bag-plus me-1"></i>New Purchase</a>@endif
            @if(auth()->user()->hasPermission('payments.make') && auth()->user()->hasPermission('suppliers.view') && $balance > 0)<a
                href="{{ route('supplier-payments.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-success"><i
            class="bi bi-cash-stack me-1"></i>Make Payment</a>@endif
            @if(auth()->user()->hasPermission('payments.settle') && auth()->user()->hasPermission('suppliers.view') && $balance < 0)<a
                href="{{ route('supplier-receivable-settlements.create', ['supplier_id' => $supplier->id]) }}"
                class="btn btn-outline-primary"><i class="bi bi-arrow-down-left-circle me-1"></i>Receive Amount
            Owed</a>@endif
            @if(auth()->user()->hasPermission('incentives.view'))<a
                href="{{ route('incentives.index', ['supplier_id' => $supplier->id]) }}" class="btn btn-outline-secondary"><i
            class="bi bi-percent me-1"></i>Company Incentives</a>@endif
            @if(auth()->user()->hasPermission('account_adjustments.create'))<a
                href="{{ route('account-adjustments.create', ['party_type' => 'supplier', 'party_id' => $supplier->id]) }}"
            class="btn btn-outline-warning"><i class="bi bi-journal-plus me-1"></i>Adjust Account</a>@endif
            @if(auth()->user()->hasPermission('suppliers.manage'))<a href="{{ route('suppliers.edit', $supplier) }}"
            class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit Supplier</a>@endif
        </div>
    </div>
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Current Balance</div>
                <div class="fs-4 fw-bold {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-dark') }}">
                    Rs. {{ number_format(abs($balance), 0) }}</div>
                <div class="small text-secondary">{{ $supplier->balance_label }}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Opening Balance</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $supplier->opening_balance, 0) }}</div>
                <div class="small text-secondary">{{ ucfirst($supplier->opening_balance_type) }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-secondary fw-semibold">Status</div>
                <div class="fs-5 fw-bold text-dark">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</div>
                <div class="small text-secondary">{{ $supplier->address ?: 'No address added' }}</div>
            </div>
        </div>
    </div>
    @if($canViewSales)
        <div class="mb-3">
            @include('masters.statements.recent-sales', ['partyType' => 'supplier'])
        </div>
    @endif
    @if($canViewPurchases || $canViewPayments)
        <div class="row g-4 mb-4">
            @if($canViewPurchases)
                <div class="{{ $canViewPayments ? 'col-lg-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between">
                            <div class="fw-bold">Recent Purchases</div><a
                                href="{{ route('purchases.index', ['supplier_id' => $supplier->id]) }}" class="small">View all</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Purchase</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th class="text-end">Net</th>
                                        <th class="text-end">Due</th>
                                    </tr>
                                </thead>
                                <tbody>@forelse($recentPurchases as $purchase)
                                    <tr>
                                        <td>
                                            @if ($purchase instanceof \App\Models\Purchase)
                                                <a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold">{{ $purchase->purchase_number }}</a>
                                            @else
                                                {{ $purchase->purchase_number }}
                                            @endif
                                        </td>
                                        <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                                        <td>@if($purchase->status === 'cancelled')<span
                                        class="badge badge-soft-neutral">Cancelled</span>@else<x-status-badge
                                                :status="$purchase->payment_status" />@endif</td>
                                        <td
                                            class="text-end {{ $purchase->status === 'cancelled' ? 'text-decoration-line-through text-secondary' : '' }}">
                                            Rs. {{ number_format((float) ($purchase->net_amount ?? $purchase->amount), 0) }}</td>
                                        <td class="text-end {{ (float) $purchase->balance_due > 0 ? 'text-danger' : '' }}">Rs.
                                            {{ number_format((float) $purchase->balance_due, 0) }}</td>
                                </tr>@empty<tr>
                                        <td colspan="5"><x-empty-state title="No purchases yet." /></td>
                                    </tr>@endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
            @if($canViewPayments)
                <div class="{{ $canViewPurchases ? 'col-lg-6' : 'col-12' }}">
                    <div class="card-clean h-100">
                        <div class="p-3 border-bottom d-flex justify-content-between">
                            <div class="fw-bold">Recent Cash / Bank Activity</div><a
                                href="{{ route('supplier-payments.index', ['supplier_id' => $supplier->id]) }}" class="small">View
                                all</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-clean">
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>@forelse($recentPayments as $payment)@php
                                                            $isSettlement = $payment->payment_type === 'supplier_receivable_settlement';
                                                        @endphp@php
                                        $isVoided = $payment->status === 'voided';
                                    @endphp
                                                            <tr class="{{ $isVoided ? 'opacity-75' : '' }}">
                                                                <td class="fw-semibold">{{ $payment->payment_number }}</td>
                                                                <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                                                                <td>{{ $isSettlement ? 'Received' : 'Paid' }} @if($isVoided)<span
                                                                class="badge ms-1 badge-soft-neutral">Voided</span>@endif</td>
                                                                <td
                                                                    class="text-end {{ $isVoided ? 'text-secondary text-decoration-line-through' : ($isSettlement ? 'text-success' : 'text-danger') }}">
                                                                    {{ $isSettlement ? '+ ' : '- ' }}Rs. {{ number_format((float) $payment->amount, 0) }}</td>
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
            <div class="fw-bold">Supplier Account History</div>
            <div class="small text-secondary">This history shows how the amount payable to the supplier increased or
                decreased after each transaction.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Details</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                        <th class="text-end">Running Balance</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>@forelse($ledgerEntries as $entry)
                    <tr>
                        <td class="text-nowrap">{{ $entry->entry_date?->format('d M Y, h:i A') }}</td>
                        <td>
                            <div class="fw-semibold">{{ ucwords(str_replace('_', ' ', $entry->entry_type)) }}</div>
                            <div class="small text-secondary">{{ $entry->note }}
                                @include('masters.statements.document')
                                @if($entry->payment_method && $entry->payment_method !== 'none')
                                    <div>{{ ucfirst($entry->payment_method) }} {{ $entry->payment_reference }}</div>
                                @endif
                            </div>
                        </td>
                        <td class="text-end">
                            {{ (float) $entry->debit > 0 ? 'Rs. ' . number_format((float) $entry->debit, 0) : '—' }}</td>
                        <td class="text-end">
                            {{ (float) $entry->credit > 0 ? 'Rs. ' . number_format((float) $entry->credit, 0) : '—' }}</td>
                        <td class="text-end fw-semibold">@if((float) $entry->balance_after > 0) Rs.
                            {{ number_format((float) $entry->balance_after, 0) }} <small class="text-danger">To Pay</small>
                        @elseif((float) $entry->balance_after < 0) Rs.
                                {{ number_format(abs((float) $entry->balance_after), 0) }} <small class="text-success">Supplier
                            Owes Us</small> @else <span class="text-success">Settled</span> @endif</td>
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