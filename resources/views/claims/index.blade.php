@extends('layouts.app')
@section('title', 'Claims Register')
@section('page_heading', 'Claims Register')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'status' => ['Status', ['received' => 'Received (In Store)', 'replacement_issued' => 'Replacement Issued', 'submitted' => 'Submitted to Company', 'awaiting_return' => 'Awaiting physical return', 'settled' => 'Approved / Settled', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <x-record-header title="Warranty Claims Register">
        <x-slot:actions>
            <a href="{{ route('claims.stock') }}" class="btn btn-outline-secondary">
                <i class="bi bi-box2 me-1"></i> Claim Stock
            </a>
            @if (auth()->user()->hasPermission('claims.dispatch'))
                <a href="{{ route('claim-dispatches.create') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-truck me-1" aria-hidden="true"></i>Dispatch to Company
                </a>
            @endif
            @if (auth()->user()->hasPermission('claims.create'))
                <a href="{{ route('claims.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Find original sale
                </a>
            @endif
        </x-slot:actions>
    </x-record-header>

    {{-- Claims Summary Strip --}}
    <div class="card-clean p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-sm-4 col-lg">
                <div class="small text-secondary fw-semibold">Total Claims</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($counts['total']) }}</div>
            </div>
            <div class="col-6 col-sm-4 col-lg">
                <div class="small text-secondary fw-semibold">In Shop Shelf</div>
                <div class="fs-4 fw-bold text-info-emphasis">{{ number_format($counts['in_store']) }}</div>
            </div>
            <div class="col-6 col-sm-4 col-lg">
                <div class="small text-secondary fw-semibold">With Company</div>
                <div class="fs-4 fw-bold text-warning-emphasis">{{ number_format($counts['submitted']) }}</div>
            </div>
            <div class="col-6 col-sm-6 col-lg">
                <div class="small text-secondary fw-semibold">Approved / Settled</div>
                <div class="fs-4 fw-bold text-success">{{ number_format($counts['settled']) }}</div>
            </div>
            <div class="col-12 col-sm-6 col-lg">
                <div class="small text-secondary fw-semibold">Rejected by Company</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format($counts['rejected']) }}</div>
            </div>
        </div>
    </div>

    <div class="card-clean shadow-sm">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_search" name="search"
                            value="{{ request('search') }}" placeholder="Claim #, invoice #, customer, serial, model...">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_company_id">Company</label>
                    <select class="form-select" id="filter_company_id" name="company_id">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="received" @selected(request('status') === 'received')>Received (In Store)</option>
                        <option value="replacement_issued" @selected(request('status') === 'replacement_issued')>Replacement Issued</option>
                        <option value="submitted" @selected(request('status') === 'submitted')>Submitted to Company</option>
                        <option value="settled" @selected(request('status') === 'settled')>Approved / Settled</option>
                        <option value="awaiting_return" @selected(request('status') === 'awaiting_return')>Awaiting physical return</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_from">From date</label>
                    <input type="date" class="form-control" id="filter_from" name="from" value="{{ request('from') }}"
                        title="From Date">
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_to">To date</label>
                    <input type="date" class="form-control" id="filter_to" name="to" value="{{ request('to') }}" title="To Date">
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary"><i
                            class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <x-scroll-table label="Warranty claims">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th class="record-reference">Claim #</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Defective Battery</th>
                        <th>Serial / Warranty #</th>
                        <th>Customer handover</th>
                        <th>Charges</th>
                        <th>Company recovery</th>
                        <th class="record-actions text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($claims as $claim)
                        <tr>
                            <td class="record-reference">
                                <a class="fw-semibold text-decoration-none" href="{{ route('claims.show', $claim) }}">
                                    {{ $claim->claim_number }}
                                </a>
                                @if ($claim->saleItem)<div class="small text-secondary">{{ $claim->saleItem->sale->invoice_number }}</div>@endif
                                @if ($claim->dispatch)
                                    <div class="small text-muted">
                                        <i class="bi bi-truck me-1"></i>{{ $claim->dispatch->dispatch_number }}
                                    </div>
                                @endif
                                <div class="d-md-none mt-1"><span class="badge {{ $claim->status_badge_class }}">{{ $claim->status_label }}</span></div>
                            </td>
                            <td>
                                <div>{{ $claim->claim_date?->format('d M Y') }}</div>
                                <div class="small text-secondary">Purchased: {{ $claim->battery_purchase_date?->format('d M Y') ?? 'Unknown' }}</div>
                                <div class="small text-secondary">{{ $claim->created_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark">{{ $claim->customer_display_name }}</div>
                                @if ($claim->customer_phone)
                                    <div class="small text-secondary"><i
                                            class="bi bi-telephone me-1"></i>{{ $claim->customer_phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $claim->product->model }}</div>
                                <div class="small text-secondary">{{ $claim->company->name }} ·
                                    {{ $claim->product->capacity_display }}</div>
                            </td>
                            <td>
                                @if ($claim->serial_number)
                                    <div class="font-monospace small"><span class="text-muted">SN:</span>
                                        {{ $claim->serial_number }}</div>
                                @endif
                                @if ($claim->warranty_card_no)
                                    <div class="font-monospace small"><span class="text-muted">WC:</span>
                                        {{ $claim->warranty_card_no }}</div>
                                @endif
                                @if (!$claim->serial_number && !$claim->warranty_card_no)
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($claim->replacement_issued)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check2-circle me-1"></i>{{ $claim->status === 'cancelled' ? 'Reversed' : 'Served' }}
                                    </span>
                                    @if ($claim->replacementProduct)
                                        <div class="small text-dark mt-1">{{ $claim->replacementProduct->model }}</div>
                                    @endif
                                @else
                                    <span class="small text-secondary">{{ $claim->isOpen() ? 'Awaiting handover' : 'No handover' }}</span>
                                @endif
                            </td>
                            <td>
                                @if ((float) $claim->charges_amount > 0)
                                    <div
                                        class="fw-semibold {{ $claim->charges_type === 'charge_customer' ? 'text-primary' : 'text-danger' }}">
                                        {{ $claim->charges_type === 'charge_customer' ? '+ Rs.' : '- Rs.' }}
                                        {{ number_format((float) $claim->charges_amount, 0) }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ ucfirst(str_replace('_', ' ', $claim->payment_method ?? '')) }}</div>
                                @else
                                    <span class="text-muted small">Rs. 0</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $claim->status_badge_class }}">
                                    {{ $claim->recovery_label }}
                                </span>
                                <div class="small text-secondary">{{ $claim->location_label }}</div>
                                @if ($claim->status === 'settled' && $claim->settlement_type === 'company_credit')
                                    <div class="small text-success mt-1 fw-medium">+ Rs.
                                        {{ number_format((float) $claim->company_accepted_amount, 0) }} credit</div>
                                @endif
                            </td>
                            <td class="record-actions text-end">
                                <x-record-menu :label="'Actions for claim ' . $claim->claim_number"
                                    :view-url="route('claims.show', $claim)"
                                    :edit-url="$claim->isOpen() && auth()->user()->hasPermission('claims.create') ? route('claims.edit', $claim) : null"
                                    :print-url="auth()->user()->hasPermission('claims.print') ? route('claims.print', $claim) : null">
                                    @if (auth()->user()->hasPermission('claims.print') && in_array($claim->status, ['settled', 'rejected'], true))
                                        <li><a class="dropdown-item" href="{{ route('claims.settlement-print', $claim) }}" target="_blank" rel="noopener">
                                            <i class="bi bi-file-earmark-check me-2" aria-hidden="true"></i>Print Settlement
                                        </a></li>
                                    @endif
                                </x-record-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state title="No warranty claims found" icon="bi-shield-check" :filtered="(bool) $appliedFilters" :paginator="$claims" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-scroll-table>

        @if ($claims->hasPages())
            <div class="p-3 border-top">
                {{ $claims->links() }}
            </div>
        @endif
    </div>
@endsection
