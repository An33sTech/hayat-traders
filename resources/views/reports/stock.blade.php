@extends('layouts.app')
@section('title', 'Stock Report')
@section('page_heading', 'Stock Report')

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

            form.card-clean {
                display: none !important;
            }

            .report-page .page-title,
            .report-page .page-subtitle {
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
        $sharedFilters = [
            'Company' => request()->filled('company_id') ? ($companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')) : null,
            'Battery' => request()->filled('product_id') ? ($selectedProduct ? trim($selectedProduct->company?->name . ' ' . $selectedProduct->model) : 'Battery #' . request()->integer('product_id')) : null,
        ];
        $stockFilters = array_filter($sharedFilters + ['Current stock' => request()->boolean('low_stock') ? 'Low stock only' : null]);
        $movementFilters = array_filter($sharedFilters + [
            'Movement dates' => \App\Support\AppliedFilters::reportPeriod($from, $to),
            'Movement type' => request()->filled('movement_type') ? request()->string('movement_type')->headline() : null,
        ]);
    @endphp
    <div class="report-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="page-title">Stock Report</h1>
                <div class="page-subtitle">Current stock position and movements from {{ $from->format('d M Y') }} to
                    {{ $to->format('d M Y') }}.</div>
            </div>
            <div class="d-flex gap-2 no-print"><a href="{{ route('reports.index') }}" class="btn btn-outline-secondary"><i
                        class="bi bi-arrow-left me-1"></i> Reports</a>
                @if (request()->boolean('print'))
                    <button type="button" class="btn btn-outline-secondary" data-csp-print><i
                        class="bi bi-printer me-1"></i> Print</button>@else<a
                        href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank"
                        class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</a>
                @endif
            </div>
        </div>

        <form method="GET" class="card-clean p-3 mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2"><label for="reportFrom" class="form-label">From</label><input id="reportFrom" type="date" name="from"
                        class="form-control" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                <div class="col-sm-6 col-lg-2"><label for="reportTo" class="form-label">To</label><input id="reportTo" type="date" name="to"
                        class="form-control" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                <div class="col-md-4 col-lg-2"><label for="reportCompany" class="form-label">Company</label><select id="reportCompany" name="company_id"
                        class="form-select">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-3"><label for="reportProduct_search" class="form-label">Battery</label><x-remote-select id="reportProduct" name="product_id"
                        :url="route('lookups.products')" placeholder="All batteries / search..." :value="request('product_id')" :text="$selectedProduct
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
                <div class="col-md-4 col-lg-2"><label for="reportMovement" class="form-label">Movement</label><select id="reportMovement" name="movement_type"
                        class="form-select">
                        <option value="">All Movements</option>
                        @foreach ($movementTypes as $type)
                            <option value="{{ $type }}" @selected(request('movement_type') === $type)>
                                {{ str($type)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" value="1"
                            id="low_stock" name="low_stock" @checked(request()->boolean('low_stock'))><label class="form-check-label"
                            for="low_stock">Low stock only</label></div><button class="btn btn-primary">Apply filters</button>
                </div>
            </div>
            <x-applied-filters :filters="$stockFilters + $movementFilters" />
        </form>

        @include('reports._print_header', [
            'title' => 'Warehouse Battery Inventory & Stock Report',
            'subtitle' => 'Live on-hand inventory levels, low-stock alerts & stock movement audit',
            'type' => 'Stock Audit',
            'scope' => ['Movement dates' => $from->format('d M Y') . ' — ' . $to->format('d M Y')] + $movementFilters + $stockFilters,
        ])


        <div class="card-clean p-3 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Current Battery Units</div>
                    <div class="fw-bold fs-5">{{ number_format($summary['current_units']) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Stock In</div>
                    <div class="fw-bold fs-5 text-success">{{ number_format($summary['in_units']) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Stock Out</div>
                    <div class="fw-bold fs-5 text-danger">{{ number_format($summary['out_units']) }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small text-secondary">Low Stock Models</div>
                    <div class="fw-bold fs-5 {{ $summary['low_stock_count'] ? 'text-danger' : '' }}">
                        {{ number_format($summary['low_stock_count']) }}</div>
                    @if ($showCosts)
                        <div class="small text-secondary">Value: Rs. {{ number_format($summary['valuation'], 0) }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-clean mb-4 overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Current Battery Stock</div>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Model</th>
                            <th>Ampere</th>
                            <th>Voltage</th>
                            <th class="text-end">Current Stock</th>
                            <th class="text-end">Low Stock At</th>
                            @if ($showCosts)
                                <th class="text-end">Purchase Rate</th>
                                <th class="text-end">Stock Value</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>{{ $product->company?->name }}</td>
                                <td class="fw-semibold">{{ $product->model }}</td>
                                <td>{{ $product->capacity_display ?: '-' }}</td>
                                <td>{{ $product->voltage_display ?: '-' }}</td>
                                <td
                                    class="text-end {{ $product->low_stock_level > 0 && $product->current_stock <= $product->low_stock_level ? 'text-danger fw-bold' : '' }}">
                                    {{ number_format($product->current_stock) }}</td>
                                <td class="text-end">{{ number_format($product->low_stock_level) }}</td>
                                @if ($showCosts)
                                    <td class="text-end">Rs. {{ number_format((float) $product->purchase_price, 0) }}</td>
                                    <td class="text-end">Rs.
                                        {{ number_format($product->current_stock * (float) $product->purchase_price, 0) }}
                                    </td>
                                @endif
                            </tr>
                        @empty<tr>
                                <td colspan="{{ $showCosts ? 8 : 6 }}">
                                    <x-empty-state title="No batteries found." :filtered="!$isPrint && (bool) $stockFilters" :paginator="$products" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($products, 'hasPages') && $products->hasPages())
                <div class="p-3 border-top no-print">{{ $products->links() }}</div>
            @endif
        </div>
        <div class="card-clean overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Stock Movement History</div>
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
                            <th>Reference / Note</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $movement)
                            <tr>
                                <td class="text-nowrap">{{ $movement->movement_date?->format('d M Y h:i A') }}</td>
                                <td>{{ $movement->product?->company?->name }} {{ $movement->product?->model }}</td>
                                <td>{{ str($movement->movement_type)->replace('_', ' ')->title() }}</td>
                                <td class="text-end text-success">{{ $movement->quantity_in ?: '-' }}</td>
                                <td class="text-end text-danger">{{ $movement->quantity_out ?: '-' }}</td>
                                <td class="text-end fw-semibold">{{ $movement->balance_after }}</td>
                                <td>{{ $movement->note ?: '-' }}</td>
                                <td>{{ $movement->user?->name ?: 'System' }}</td>
                        </tr>@empty<tr>
                                <td colspan="8">
                                    <x-empty-state title="No stock movements found in this period." :filtered="!$isPrint && (bool) $movementFilters" :paginator="$movements" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($movements, 'hasPages') && $movements->hasPages())
                <div class="p-3 no-print">{{ $movements->links() }}</div>
            @endif
        </div>
        @include('reports._print_footer')
    </div>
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
