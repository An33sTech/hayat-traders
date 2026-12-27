@extends('layouts.app')
@section('title', 'Account Adjustments')
@section('page_heading', 'Account Adjustments')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'party_type' => ['Account type', ['customer' => 'Customer', 'supplier' => 'Supplier']],
            'status' => ['Status', ['posted' => 'Posted', 'voided' => 'Voided']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title">Account Adjustments</h1>
        </div>
        @if (auth()->user()->hasPermission('account_adjustments.create'))
            <a href="{{ route('account-adjustments.create') }}" class="btn btn-primary"><i
                    class="bi bi-journal-plus me-1"></i>New Adjustment</a>
        @endif
    </div>

    <div class="card-clean p-3 mb-4">
        <form method="GET" class="filter-toolbar">
            <div class="filter-search">
                <label for="filter-search" class="form-label filter-label">Search</label>
                <input id="filter-search" type="text" name="search" class="form-control" value="{{ request('search') }}"
                    placeholder="Reference, party, mobile, reason">
            </div>
            <div class="filter-select">
                <label for="filter-party-type" class="form-label filter-label">Account Type</label>
                <select id="filter-party-type" name="party_type" class="form-select">
                    <option value="">All</option>
                    <option value="customer" @selected(request('party_type') === 'customer')>Customer</option>
                    <option value="supplier" @selected(request('party_type') === 'supplier')>Supplier</option>
                </select>
            </div>
            <div class="filter-select">
                <label for="filter-status" class="form-label filter-label">Status</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                    <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                </select>
            </div>
            <div class="filter-date">
                <label for="filter-from" class="form-label filter-label">From</label>
                <input id="filter-from" type="date" name="from" class="form-control" value="{{ request('from') }}">
            </div>
            <div class="filter-date">
                <label for="filter-to" class="form-label filter-label">To</label>
                <input id="filter-to" type="date" name="to" class="form-control" value="{{ request('to') }}">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button>
            </div>
        </form>
        <x-applied-filters :filters="$appliedFilters" />
    </div>

    <div class="card-clean">
        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Date</th>
                        <th>Account</th>
                        <th>Effect</th>
                        <th class="text-end">Amount</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>User</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adjustment)
                        @php
                            $party = $adjustment->party;
                        @endphp
                        <tr class="{{ $adjustment->status === 'voided' ? 'opacity-75' : '' }}">
                            <td class="fw-semibold text-nowrap">{{ $adjustment->adjustment_number }}</td>
                            <td class="text-nowrap">{{ $adjustment->adjustment_date?->format('d M Y') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $adjustment->party_name }}</div>
                                <div class="small text-secondary">
                                    {{ ucfirst($adjustment->party_type) }}{{ $party?->mobile ? ' · ' . $party->mobile : '' }}
                                </div>
                            </td>
                            <td>
                                @if ($adjustment->direction === 'increase')
                                    <span class="badge bg-danger-subtle text-danger-emphasis">Increase Balance</span>
                                @else
                                    <span class="badge bg-success-subtle text-success-emphasis">Decrease Balance</span>
                                @endif
                            </td>
                            <td
                                class="text-end fw-semibold {{ $adjustment->status === 'voided' ? 'text-decoration-line-through text-secondary' : '' }}">
                                Rs. {{ number_format((float) $adjustment->amount, 0) }}</td>
                            <td style="min-width:220px">
                                <div>{{ $adjustment->reason }}</div>
                                @if ($adjustment->notes)
                                    <div class="small text-secondary mt-1">{{ $adjustment->notes }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($adjustment->status === 'posted')
                                    <span class="badge badge-soft-success">Posted</span>
                                @else
                                    <span class="badge badge-soft-neutral">Voided</span>
                                    <div class="small text-secondary mt-1" title="{{ $adjustment->void_reason }}">
                                        {{ $adjustment->voided_at?->format('d M Y, h:i A') }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $adjustment->creator?->name ?? 'System' }}</div>
                                @if ($adjustment->voider)
                                    <div class="small text-secondary">Voided by {{ $adjustment->voider->name }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block"><button
                                        class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                        data-bs-toggle="dropdown">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><a class="dropdown-item"
                                                href="{{ route('account-adjustments.print', $adjustment) }}"
                                                target="_blank"><i class="bi bi-printer me-2"></i>Print</a></li>
                                        @if ($adjustment->party_type === 'customer' && auth()->user()->hasPermission('customers.view') && $party)
                                            <li><a class="dropdown-item" href="{{ route('customers.show', $party) }}"><i
                                                        class="bi bi-journal-text me-2"></i>Open Customer Account</a></li>
                                        @elseif($adjustment->party_type === 'supplier' && auth()->user()->hasPermission('suppliers.view') && $party)
                                            <li><a class="dropdown-item" href="{{ route('suppliers.show', $party) }}"><i
                                                        class="bi bi-journal-text me-2"></i>Open Supplier Account</a></li>
                                        @endif
                                        @if ($adjustment->status === 'posted' && auth()->user()->hasPermission('account_adjustments.void'))
                                            <li><button type="button" class="dropdown-item text-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#voidAdjustment{{ $adjustment->id }}"><i
                                                        class="bi bi-x-octagon me-2"></i>Void Adjustment</button></li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state title="No account adjustments found." icon="bi-journal-check" :filtered="(bool) $appliedFilters" :paginator="$adjustments" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($adjustments->hasPages())
            <div class="p-3 border-top">{{ $adjustments->links() }}</div>
        @endif
    </div>

    @if (auth()->user()->hasPermission('account_adjustments.void'))
        @foreach ($adjustments->where('status', 'posted') as $adjustment)
            <x-reason-dialog :id="'voidAdjustment'.$adjustment->id" title="Void Account Adjustment"
                confirm-label="Void Adjustment" reason-name="void_reason" :minlength="5"
                :reference="$adjustment->adjustment_number" :action="route('account-adjustments.void', $adjustment)">
                <p class="mb-2"><strong>{{ $adjustment->party_name }}</strong> · Rs. {{ number_format((float) $adjustment->amount, 0) }}</p>
                Voiding posts an equal and opposite ledger entry. The original adjustment stays in history.
            </x-reason-dialog>
        @endforeach
    @endif
@endsection
