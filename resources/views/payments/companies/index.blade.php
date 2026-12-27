@extends('layouts.app')
@section('title', 'Company Payments')
@section('page_heading', 'Company Payments')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'company_id' => ['Company', $selectedCompany?->name ?? 'Company #' . request()->integer('company_id')],
            'method' => ['Payment method', ['cash' => 'Cash', 'bank' => 'Bank']],
            'status' => ['Status', ['posted' => 'Posted', 'voided' => 'Voided']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Company Payments</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('payments.make') && auth()->user()->hasPermission('companies.view'))
                <a href="{{ route('company-payments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Make
                    Company Payment</a>
            @endif
        </div>
    </div>

    @if ($errors->has('payment'))
        <div class="alert alert-danger">{{ $errors->first('payment') }}</div>
    @endif

    <div class="card-clean">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_company_id_search">Company</label>
                    <x-remote-select id="filter_company_id" name="company_id" :url="route('lookups.companies')" placeholder="Filter company..." :value="request('company_id')"
                        :text="$selectedCompany
                            ? $selectedCompany->name . ($selectedCompany->phone ? ' · ' . $selectedCompany->phone : '')
                            : ''" />
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_method">Payment method</label>
                    <select class="form-select" id="filter_method" name="method">
                        <option value="">All Methods</option>
                        <option value="cash" @selected(request('method') === 'cash')>Cash</option>
                        <option value="bank" @selected(request('method') === 'bank')>Bank</option>
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                        <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                    </select>
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_from">From date</label>
                    <input type="date" id="filter_from" name="from" class="form-control" value="{{ request('from') }}"
                        title="From Date">
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_to">To date</label>
                    <input type="date" id="filter_to" name="to" class="form-control" value="{{ request('to') }}" title="To Date">
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary"><i
                            class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>
        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Date</th>
                        <th>Company</th>
                        <th>Status</th>
                        <th>Purchase</th>
                        <th>Method</th>
                        <th>Bank / Ref.</th>
                        <th>User</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $company = $payment->company ?? $payment->purchase?->company;
                            $isVoided = $payment->status === 'voided';
                        @endphp
                        <tr class="{{ $isVoided ? 'opacity-75' : '' }}">
                            <td class="fw-semibold">{{ $payment->payment_number }}</td>
                            <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td>
                                @if ($company)
                                    <a href="{{ route('companies.show', $company) }}">{{ $company->name }}</a>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($isVoided)
                                    <span class="badge badge-soft-neutral">Voided</span>
                                    <div class="small text-secondary mt-1">
                                        {{ $payment->voided_at?->format('d M Y, h:i A') }}</div>
                                    <div class="small text-secondary">By {{ $payment->voider?->name ?? 'System' }}</div>
                                    @if ($payment->void_reason)
                                        <div class="small text-danger mt-1">{{ $payment->void_reason }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-soft-success">Posted</span>
                                @endif
                            </td>
                            <td>
                                @if ($payment->companyInvoice)
                                    <a href="{{ route('company-invoices.show', $payment->companyInvoice) }}">{{ $payment->companyInvoice->invoice_number }}</a>
                                @elseif ($payment->purchase)
                                    <a
                                        href="{{ route('purchases.show', $payment->purchase) }}">{{ $payment->purchase->purchase_number }}</a>
                                @else
                                    <span class="text-secondary">General account payment</span>
                                @endif
                            </td>
                            <td>{{ ucfirst($payment->method) }}</td>
                            <td>{{ $payment->reference_no ?: '—' }}</td>
                            <td>{{ $payment->creator?->name ?? 'System' }}</td>
                            <td
                                class="text-end fw-semibold {{ $isVoided ? 'text-secondary text-decoration-line-through' : 'text-danger' }}">
                                - Rs. {{ number_format((float) $payment->amount, 0) }}
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('payments.print', $payment) }}" target="_blank"
                                    class="btn btn-sm btn-outline-secondary me-1" title="Print Voucher"><i
                                        class="bi bi-printer"></i></a>
                                @if (!$isVoided && auth()->user()->hasPermission('payments.void'))
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#voidCompanyPaymentModal"
                                        data-void-url="{{ route('company-payments.void', $payment) }}"
                                        data-payment-number="{{ $payment->payment_number }}"
                                        data-party-name="{{ $company?->name ?? 'Company' }}"
                                        data-amount="{{ number_format((float) $payment->amount, 0) }}">
                                        <i class="bi bi-x-circle me-1"></i>Void
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <x-empty-state title="No company payment activity found." icon="bi-building-check" :filtered="(bool) $appliedFilters" :paginator="$payments" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="p-3 border-top">{{ $payments->links() }}</div>
        @endif
    </div>

    @if (auth()->user()->hasPermission('payments.void'))
        <div class="modal fade" id="voidCompanyPaymentModal" tabindex="-1" aria-labelledby="voidCompanyPaymentTitle" aria-describedby="voidCompanyPaymentImpact" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="voidCompanyPaymentForm">
                        @csrf @include('components.financial-operation-key')
                        <div class="modal-header">
                            <h2 class="modal-title h5" id="voidCompanyPaymentTitle">Void Company Payment</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning small" id="voidCompanyPaymentImpact">This does not delete the payment. The payment will be
                                marked voided and an equal reversal will be posted to the company ledger.</div>
                            <div class="mb-3">
                                <div class="small text-secondary">Payment</div>
                                <div class="fw-semibold" id="voidCompanyPaymentSummary"></div>
                            </div>
                            <label class="form-label" for="company_void_reason">Reason for voiding <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" name="void_reason" id="company_void_reason" rows="4" minlength="3"
                                maxlength="1000" required placeholder="Explain why this company payment is being voided."></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Void
                                Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            document.getElementById('voidCompanyPaymentModal')?.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const form = document.getElementById('voidCompanyPaymentForm');
                form.action = button.getAttribute('data-void-url');
                document.getElementById('voidCompanyPaymentSummary').textContent =
                    `${button.getAttribute('data-payment-number')} · ${button.getAttribute('data-party-name')} · Rs. ${button.getAttribute('data-amount')}`;
                document.getElementById('company_void_reason').value = '';
            });
        </script>
    @endif
@endsection
