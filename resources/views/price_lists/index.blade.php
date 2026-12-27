@extends('layouts.app')

@section('title', 'Company Price Lists')
@section('page_heading', 'Company Price Lists')

@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'company_id' => ['Company', $companies->firstWhere('id', request()->integer('company_id'))?->name ?? 'Company #' . request()->integer('company_id')],
            'year' => 'Year',
            'status' => ['Status', ['draft' => 'Draft', 'final' => 'Final']],
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Company Price Lists</h1>
        </div>
        @if (auth()->user()->hasPermission('price_lists.manage'))
            <a href="{{ route('price-lists.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Price
                List</a>
        @endif
    </div>

    <div class="card-clean">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="filter_search" name="search"
                            value="{{ request('search') }}" placeholder="Search company or title...">
                    </div>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_company_id">Company</label>
                    <select class="form-select" id="filter_company_id" name="company_id">
                        <option value="">All Companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_year">Year</label>
                    <select class="form-select" id="filter_year" name="year">
                        <option value="">All Years</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                        <option value="final" @selected(request('status') === 'final')>Final</option>
                    </select>
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Company / Period</th>
                        <th>Models</th>
                        <th>Taxes</th>
                        <th>Discount Columns</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($priceLists as $priceList)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $priceList->company->name }}</div>
                                <div class="small text-secondary">{{ $priceList->period_month->format('F Y') }} · Version
                                    {{ $priceList->version }}
                                </div>
                                @if ($priceList->title)
                                    <div class="small text-secondary">{{ $priceList->title }}</div>
                                @endif
                            </td>
                            <td>{{ number_format($priceList->items_count) }} models</td>
                            <td>
                                <div>GST
                                    {{ rtrim(rtrim(number_format((float) $priceList->gst_rate, 3, '.', ''), '0'), '.') }}%
                                </div>
                                <div class="small text-secondary">WHT
                                    {{ rtrim(rtrim(number_format((float) $priceList->wht_rate, 3, '.', ''), '0'), '.') }}%
                                </div>
                            </td>
                            <td><span class="badge badge-soft-neutral">{{ $priceList->discounts_count }} rates</span></td>
                            <td><span
                                    class="badge {{ $priceList->status === 'final' ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ ucfirst($priceList->status) }}</span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block"><button type="button"
                                        class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                        data-bs-toggle="dropdown" aria-expanded="false"
                                        aria-label="Actions for {{ $priceList->company->name }} price list, {{ $priceList->period_month->format('F Y') }}, version {{ $priceList->version }}">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><a class="dropdown-item" href="{{ route('price-lists.show', $priceList) }}"><i
                                                    class="bi bi-eye me-2"></i>View Price List</a></li>
                                        <li><a class="dropdown-item" href="{{ route('price-lists.print', $priceList) }}"
                                                target="_blank"><i class="bi bi-printer me-2"></i>Print</a></li>
                                        @if (auth()->user()->hasPermission('price_lists.manage'))
                                            @if ($priceList->status !== 'final')
                                                <li><a class="dropdown-item" href="{{ route('price-lists.edit', $priceList) }}"><i
                                                            class="bi bi-pencil me-2"></i>Edit Price List</a></li>
                                            @endif
                                            <li><a class="dropdown-item"
                                                    href="{{ route('price-lists.create', ['copy_from' => $priceList->id]) }}"><i
                                                        class="bi bi-copy me-2"></i>Copy to Another Month</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>@include('price_lists._delete', ['dropdown' => true])</li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state title="No company price lists found." icon="bi-table" :filtered="(bool) $appliedFilters" :paginator="$priceLists" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($priceLists->hasPages())
            <div class="p-3 border-top">{{ $priceLists->links() }}</div>
        @endif
    </div>
@endsection
