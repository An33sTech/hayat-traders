@extends('layouts.app')
@section('title', 'Stock Ledger')
@section('page_heading', 'Stock Ledger')

@push('styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }

        @if (request()->boolean('print'))
            .sidebar,
            .topbar {
                display: none !important;
            }

            .main-wrap {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .stock-ledger-filters {
                display: none !important;
            }

            .page-title,
            .page-subtitle {
                display: none !important;
            }

            .print-report-heading {
                display: block !important;
            }
        @endif
    </style>
@endpush

@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'product_id' => ['Battery', $selectedProduct ? trim($selectedProduct->company?->name . ' ' . $selectedProduct->model) : 'Battery #' . request()->integer('product_id')],
            'movement_type' => ['Movement', request()->string('movement_type')->headline()],
            'date_from' => ['From', $from?->format('d M Y')],
            'date_to' => ['To', $to?->format('d M Y')],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Stock Ledger</h1>
        </div>
        <div class="d-flex gap-2 no-print">
            <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary"><i class="bi bi-box-seam me-1"></i>Current
                Stock</a>
            @if (request()->boolean('print'))
                <button type="button" class="btn btn-outline-secondary" data-csp-print><i
                        class="bi bi-printer me-1"></i>Print</button>
            @else
                <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank"
                    class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print</a>
            @endif
        </div>
    </div>

    @include('reports._print_header', [
        'title' => 'Product Stock Movement Ledger',
        'subtitle' => 'Detailed In/Out Battery Movements History',
        'scope' => [
            'From' => $from?->format('d M Y'),
            'To' => $to?->format('d M Y'),
            'Company' => request()->filled('company_id') ? ($companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')) : null,
            'Battery' => request()->filled('product_id') ? ($selectedProduct ? trim($selectedProduct->company?->name . ' ' . $selectedProduct->model) : 'Battery #' . request()->integer('product_id')) : null,
            'Movement type' => request()->filled('movement_type') ? request()->string('movement_type')->headline() : null,
        ],
    ])

    <div class="card-clean">
        <div class="stock-ledger-filters p-3 border-bottom no-print">
            <form class="filter-toolbar" method="GET">
                <div class="filter-select">
                    <label for="ledgerCompany" class="form-label filter-label">Company</label>
                    <select id="ledgerCompany" class="form-select" name="company_id">
                        <option value="">All companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label for="ledgerProduct_search" class="form-label filter-label">Battery</label>
                    <x-remote-select id="ledgerProduct" name="product_id" :url="route('lookups.products')" placeholder="Filter battery..." :value="request('product_id')"
                        :text="$selectedProduct
                            ? implode(
                                ' · ',
                                array_filter([
                                    $selectedProduct->company?->name,
                                    $selectedProduct->model,
                                    $selectedProduct->capacity_display,
                                ]),
                            )
                            : ''" />
                </div>
                <div class="filter-select">
                    <label for="ledgerMovement" class="form-label filter-label">Movement</label>
                    <select id="ledgerMovement" class="form-select" name="movement_type">
                        <option value="">All types</option>
                        @foreach ($movementTypes as $type)
                            <option value="{{ $type }}" @selected(request('movement_type') === $type)>
                                {{ ucwords(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-date">
                    <label for="ledgerFrom" class="form-label filter-label">From</label>
                    <input id="ledgerFrom" type="date" class="form-control" name="date_from" value="{{ request('date_from') }}">
                </div>
                <div class="filter-date">
                    <label for="ledgerTo" class="form-label filter-label">To</label>
                    <input id="ledgerTo" type="date" class="form-control" name="date_to" value="{{ request('date_to') }}">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                </div>
            </form>
            @unless ($isPrint)
                <x-applied-filters :filters="$appliedFilters" />
            @endunless
        </div>

        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Battery</th>
                        <th>Movement</th>
                        <th class="text-end">In</th>
                        <th class="text-end">Out</th>
                        <th class="text-end">Balance</th>
                        <th>User / Note</th>
                        <th class="text-end no-print" style="width: 50px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td class="text-nowrap">{{ $movement->movement_date?->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $movement->product->company->name }}</div>
                                <div class="small text-secondary">{{ $movement->product->model }}</div>
                            </td>
                            <td><span
                                    class="badge badge-soft-neutral">{{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}</span>
                            </td>
                            <td class="text-end text-success fw-semibold">
                                {{ $movement->quantity_in ? '+' . number_format($movement->quantity_in) : '—' }}</td>
                            <td class="text-end text-danger fw-semibold">
                                {{ $movement->quantity_out ? '-' . number_format($movement->quantity_out) : '—' }}</td>
                            <td class="text-end fw-bold">{{ number_format($movement->balance_after) }}</td>
                            <td>
                                <div>{{ $movement->user?->name ?? 'System' }}</div>
                                <div class="small text-secondary" style="max-width:360px">{{ $movement->note ?: '—' }}
                                </div>
                            </td>
                            <td class="text-end no-print">
                                <a href="{{ route('stock.movements.print', $movement) }}" target="_blank"
                                    class="btn btn-sm btn-outline-secondary py-0 px-2" title="Print"><i
                                        class="bi bi-printer"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state title="No stock movements found." icon="bi-clock-history" :filtered="!$isPrint && (bool) $appliedFilters" :paginator="$movements" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($movements, 'hasPages') && $movements->hasPages())
            <div class="p-3 border-top no-print">{{ $movements->links() }}</div>
        @endif
    </div>

    @include('reports._print_footer')
    @if (request()->boolean('print'))
        @push('scripts')
            <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                window.addEventListener('DOMContentLoaded', () => {
                    window.print();
                });
            </script>
        @endpush
    @endif
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
</script>
@endpush
