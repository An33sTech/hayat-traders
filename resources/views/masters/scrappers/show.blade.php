@extends('layouts.app')
@section('title', 'Scrapper Account')
@section('page_heading', 'Scrapper Account')
@section('content')
    @php $balance = $scrapper->current_balance; @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><a href="{{ route('scrappers.index') }}" class="small text-secondary"><i
                    class="bi bi-arrow-left me-1"></i>Scrappers</a>
            <h1 class="page-title mt-2">{{ $scrapper->name }}</h1>
            <div class="page-subtitle">{{ $scrapper->business_name ?: 'Individual scrapper' }} · {{ $scrapper->mobile }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2"><a href="{{ route('scrappers.statement', $scrapper) }}" target="_blank"
                class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Statement</a>
            @if(auth()->user()->hasPermission('payments.view'))
                <a href="{{ route('scrapper-payments.index', ['scrapper_id' => $scrapper->id]) }}" class="btn btn-outline-primary">Payments</a>
            @endif
            @if(auth()->user()->hasPermission('scrap.purchase'))<a
                href="{{ route('scrap.create', ['type' => 'purchase', 'scrapper_id' => $scrapper->id]) }}"
            class="btn btn-primary"><i class="bi bi-recycle me-1"></i>Purchase Scrap</a>@endif
            @if(auth()->user()->hasPermission('scrappers.manage'))<a href="{{ route('scrappers.edit', $scrapper) }}"
            class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit Scrapper</a>@endif</div>
    </div>
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Current Balance</div>
                <div class="fs-4 fw-bold {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-dark') }}">
                    Rs. {{ number_format(abs($balance), 0) }}</div>
                <div class="small text-secondary">{{ $scrapper->balance_label }}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="small text-secondary fw-semibold">Opening Balance</div>
                <div class="fs-4 fw-bold text-dark">Rs. {{ number_format((float) $scrapper->opening_balance, 0) }}</div>
                <div class="small text-secondary">{{ ucfirst($scrapper->opening_balance_type) }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="small text-secondary fw-semibold">Status</div>
                <div class="fs-5 fw-bold text-dark">{{ $scrapper->is_active ? 'Active' : 'Inactive' }}</div>
                <div class="small text-secondary">{{ $scrapper->address ?: 'No address added' }}</div>
            </div>
        </div>
    </div>
    @if($canViewScrap)
        <div class="card-clean mb-4">
            <div class="p-3 border-bottom fw-bold">Recent Scrap Transactions</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Type</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">KG</th>
                        </tr>
                    </thead>
                    <tbody>@forelse($recentScrap as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date?->format('d M Y') }}</td>
                            <td>{{ $transaction->transaction_number }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $transaction->transaction_type)) }}</td>
                            <td class="text-end">Rs. {{ number_format((float) $transaction->total_amount, 0) }}</td>
                            <td class="text-end">{{ number_format((float) $transaction->weight_kg, 3) }}</td>
                    </tr>@empty<tr>
                            <td colspan="5"><x-empty-state title="No scrap transactions yet." /></td>
                        </tr>@endforelse
                    </tbody>
                </table>
            </div>
    </div>@endif
    <div class="card-clean">
        <div class="p-3 border-bottom">
            <div class="fw-bold">Scrapper Account History</div>
            <div class="small text-secondary">Debits reduce what we owe. Credits reduce what the scrapper owes us.</div>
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
                            <div class="small text-secondary">{{ $entry->note }}</div>
                        </td>
                        <td class="text-end">
                            {{ (float) $entry->debit > 0 ? 'Rs. ' . number_format((float) $entry->debit, 0) : '—' }}</td>
                        <td class="text-end">
                            {{ (float) $entry->credit > 0 ? 'Rs. ' . number_format((float) $entry->credit, 0) : '—' }}</td>
                        <td class="text-end fw-semibold">@if((float) $entry->balance_after > 0) Rs.
                            {{ number_format((float) $entry->balance_after, 0) }} <small class="text-danger">To Pay</small>
                        @elseif((float) $entry->balance_after < 0) Rs.
                                {{ number_format(abs((float) $entry->balance_after), 0) }} <small class="text-success">Scrapper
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