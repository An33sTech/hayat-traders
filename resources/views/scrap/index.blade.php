@extends('layouts.app')
@section('title', 'Scrap Management')
@section('page_heading', 'Scrap Management')
@section('content')
    @php
        $scrapTypes = ['purchase' => 'Purchase', 'sale' => 'Sale', 'exchange_in' => 'Invoice Exchange', 'adjustment_in' => 'Adjustment In', 'adjustment_out' => 'Adjustment Out'];
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'type' => ['Type', $scrapTypes],
            'status' => ['Status', ['posted' => 'Posted', 'voided' => 'Voided']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Scrap Management</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('scrap.purchase'))
                <a href="{{ route('scrap.create', ['type' => 'purchase']) }}" class="btn btn-primary"><i
                        class="bi bi-plus-lg me-1"></i>Scrap Purchase</a>
            @endif
            @if (auth()->user()->hasPermission('scrap.sell'))
                <a href="{{ route('scrap.create', ['type' => 'sale']) }}" class="btn btn-outline-primary"><i
                        class="bi bi-arrow-up-right me-1"></i>Scrap Sale</a>
            @endif
            @if (auth()->user()->hasPermission('scrap.adjust'))
                <a href="{{ route('scrap.create', ['type' => 'adjustment_in']) }}" class="btn btn-outline-secondary"><i
                        class="bi bi-sliders me-1"></i>Adjustment</a>
            @endif
        </div>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <div class="card-clean p-3 h-100">
                <div class="text-secondary small">Current Scrap Stock</div>
                <div class="fs-3 fw-bold">{{ number_format($stock, 3) }} KG</div>
            </div>
        </div>
        <div class="col">
            <div class="card-clean p-3 h-100" title="Weighted-average cost of scrap on hand">
                <div class="text-secondary small">Current Scrap Value</div>
                <div class="fs-3 fw-bold text-break">Rs. {{ number_format($stockValue, 0) }}</div>
            </div>
        </div>
        <div class="col">
            <div class="card-clean p-3 h-100">
                <div class="text-secondary small">Active Purchases</div>
                <div class="fs-3 fw-bold">{{ number_format($purchased, 3) }} KG</div>
            </div>
        </div>
        <div class="col">
            <div class="card-clean p-3 h-100">
                <div class="text-secondary small">Active Sales</div>
                <div class="fs-3 fw-bold">{{ number_format($sold, 3) }} KG</div>
            </div>
        </div>
    </div>
    <div class="card-clean p-3 mb-3">
        <form method="GET" class="filter-toolbar">
            <div class="filter-select"><label for="scrapFilterType" class="form-label filter-label">Type</label><select id="scrapFilterType" name="type" class="form-select">
                    <option value="">All</option>
                    @foreach ($scrapTypes as $v => $l)
                        <option value="{{ $v }}" @selected(request('type') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-select"><label for="scrapFilterStatus" class="form-label filter-label">Status</label><select id="scrapFilterStatus" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                    <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                </select></div>
            <div class="filter-date"><label for="scrapFilterFrom" class="form-label filter-label">From</label><input id="scrapFilterFrom" type="date" name="from"
                    value="{{ request('from') }}" class="form-control"></div>
            <div class="filter-date"><label for="scrapFilterTo" class="form-label filter-label">To</label><input id="scrapFilterTo" type="date" name="to"
                    value="{{ request('to') }}" class="form-control"></div>
            <div class="filter-actions"><button type="submit" class="btn btn-primary">Apply filters</button></div>
        </form>
        <x-applied-filters :filters="$appliedFilters" />
    </div>
    <div class="card-clean">
        <div class="table-responsive">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Party / Invoice</th>
                        <th class="text-end">Weight</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Stock After</th>
                        <th>By</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        <tr class="{{ $tx->status === 'voided' ? 'opacity-75' : '' }}">
                            <td>{{ $tx->transaction_date?->format('d M Y') }}</td>
                            <td class="fw-semibold">{{ $tx->transaction_number }}@if ($tx->reversalOf)
                                <div class="small text-secondary">Reverses {{ $tx->reversalOf->transaction_number }}
                                </div>
                            @endif
                            </td>
                            <td><span
                                    class="badge text-bg-light border">{{ str_replace('_', ' ', ucwords($tx->transaction_type, '_')) }}</span>
                            </td>
                            <td>
                                @if ($tx->status === 'voided')
                                <span class="badge badge-soft-neutral">Voided</span>@else<span
                                    class="badge badge-soft-success">Posted</span>
                                @endif
                            </td>
                            <td>
                                @if ($tx->customer)
                                    {{ $tx->customer->business_name ?: $tx->customer->name }}
                                    <span class="small text-secondary">(Customer)</span>
                                @elseif($tx->supplier)
                                    {{ $tx->supplier->business_name ?: $tx->supplier->name }} <span
                                        class="small text-secondary">(Supplier)</span>
                                @elseif($tx->scrapper)
                                    {{ $tx->scrapper->business_name ?: $tx->scrapper->name }} <span
                                        class="small text-secondary">(Scrapper)</span>
                                @elseif($tx->guest_name !== null)
                                    {{ $tx->guest_name === 'Walk-in Customer' ? $tx->guest_name : $tx->guest_name . ' (Walk-in)' }}
                                @elseif($tx->sale)
                                {{ $tx->sale->invoice_number }}@else—
                                @endif
                            </td>
                            <td class="text-end">{{ number_format((float) $tx->weight_kg, 3) }} KG</td>
                            <td class="text-end">
                                Rs. {{ number_format($tx->total_amount, 0) }}
                            </td>
                            <td class="text-end fw-semibold">{{ number_format((float) $tx->stock_after_kg, 3) }} KG</td>
                            <td>{{ $tx->creator?->name ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                @if (auth()->user()->hasPermission('scrap.view'))
                                    <a href="{{ route('scrap.print', $tx) }}" target="_blank"
                                        class="btn btn-sm btn-outline-secondary me-1" title="Print"><i
                                            class="bi bi-printer"></i></a>
                                @endif
                                @if (
                                        auth()->user()->hasPermission('scrap.void') &&
                                        $tx->status === 'posted' &&
                                        !$tx->sale_id &&
                                        !$tx->reversal_of_id &&
                                        in_array($tx->transaction_type, ['purchase', 'sale', 'adjustment_in', 'adjustment_out'], true)
                                    )
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#voidScrapModal" data-action="{{ route('scrap.void', $tx) }}"
                                        data-number="{{ $tx->transaction_number }}">Void</button>
                                @endif
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="10"><x-empty-state title="No scrap transactions found."
                                    :filtered="(bool) $appliedFilters" :paginator="$transactions" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="p-3 border-top">{{ $transactions->links() }}</div>
        @endif
    </div>

    @if (auth()->user()->hasPermission('scrap.void'))
        <x-reason-dialog id="voidScrapModal" title="Void Scrap Transaction"
            confirm-label="Void Scrap Transaction" reason-name="void_reason" :minlength="5">
            Voiding records an opposite entry for scrap weight and any account balance. The original transaction stays in history.
        </x-reason-dialog>
    @endif
@endsection
