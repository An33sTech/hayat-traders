@extends('layouts.app')
@section('title', 'Reports')
@section('page_heading', 'Reports')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Business Reports</h1>
        </div>
        @if ($access['daily'])
            <a href="{{ route('reports.daily') }}" class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i> Today's
                Closing Report</a>
        @endif
    </div>

    <div class="row g-3">
        @if ($access['daily'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.daily') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-calendar-check"></i></div>
                    <div class="fw-bold fs-5">Daily Business / Closing Report</div>
                    <div class="text-secondary small mt-1">Everything that happened on a selected day: sales, purchases,
                        payments, stock, scrap and balances.</div>
                </a>
            </div>
        @endif
        @if ($access['sales'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.sales') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-receipt"></i></div>
                    <div class="fw-bold fs-5">Sales Report</div>
                    <div class="text-secondary small mt-1">Invoice totals, returns, receipts and company-wise battery sales.
                    </div>
                </a>
            </div>
        @endif
        @if ($access['purchases'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.purchases') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-bag-check"></i></div>
                    <div class="fw-bold fs-5">Purchase Report</div>
                    <div class="text-secondary small mt-1">Supplier purchases, purchase returns, payments and company-wise
                        buying.</div>
                </a>
            </div>
        @endif
        @if ($access['stock'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.stock') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-box-seam"></i></div>
                    <div class="fw-bold fs-5">Stock Report</div>
                    <div class="text-secondary small mt-1">Current battery quantities, low stock and detailed stock movement
                        history.</div>
                </a>
            </div>
        @endif
        @if ($access['accounts'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.accounts') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-wallet2"></i></div>
                    <div class="fw-bold fs-5">Accounts Report</div>
                    <div class="text-secondary small mt-1">Customer outstanding, customer credits, supplier to-pay and
                        supplier receivables.</div>
                </a>
            </div>
        @endif
        @if ($access['scrap'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.scrap') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-recycle"></i></div>
                    <div class="fw-bold fs-5">Scrap Report</div>
                    <div class="text-secondary small mt-1">Scrap KG in/out, purchases, sales, old-battery exchange and
                        closing stock.</div>
                </a>
            </div>
        @endif
        @if ($access['incentives'])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.incentives') }}" class="card-clean report-link-card d-block h-100">
                    <div class="report-link-icon"><i class="bi bi-percent"></i></div>
                    <div class="fw-bold fs-5">Company Incentive Report</div>
                    <div class="text-secondary small mt-1">Expected, received and pending incentives with monthly and yearly
                        totals.</div>
                </a>
            </div>
        @endif
    </div>
@endsection
