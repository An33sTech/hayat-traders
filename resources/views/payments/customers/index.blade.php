@extends('layouts.app')
@section('title', 'Customer Payments')
@section('page_heading', 'Customer Payments')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'customer_id' => ['Customer', $selectedCustomer?->business_name ?: $selectedCustomer?->name ?: 'Customer #' . request()->integer('customer_id')],
            'type' => ['Type', ['customer_receipt' => 'Money Received', 'customer_credit_settlement' => 'Credit Settlement Paid']],
            'method' => ['Payment method', ['cash' => 'Cash', 'bank' => 'Bank']],
            'status' => ['Status', ['posted' => 'Posted', 'voided' => 'Voided']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Customer Payments</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('payments.settle') && auth()->user()->hasPermission('customers.view'))
                <a href="{{ route('customer-credit-settlements.create') }}" class="btn btn-outline-primary"><i
                        class="bi bi-arrow-up-right-circle me-1"></i>Settle Customer Credit</a>
            @endif
            @if (auth()->user()->hasPermission('payments.receive') && auth()->user()->hasPermission('customers.view'))
                <a href="{{ route('customer-receipts.create') }}" class="btn btn-primary"><i
                        class="bi bi-plus-lg me-1"></i>Receive Payment</a>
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
                    <label class="form-label filter-label" for="filter_customer_id_search">Customer</label>
                    <x-remote-select id="filter_customer_id" name="customer_id" :url="route('lookups.customers')" placeholder="Filter customer..." :value="request('customer_id')"
                        :text="$selectedCustomer
                            ? ($selectedCustomer->business_name ?: $selectedCustomer->name) .
                                ($selectedCustomer->mobile ? ' · ' . $selectedCustomer->mobile : '')
                            : ''" />
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_type">Type</label>
                    <select class="form-select" id="filter_type" name="type">
                        <option value="">All Types</option>
                        <option value="customer_receipt" @selected(request('type') === 'customer_receipt')>Money Received</option>
                        <option value="customer_credit_settlement" @selected(request('type') === 'customer_credit_settlement')>Credit Settlement Paid
                        </option>
                    </select>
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
        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Method</th>
                        <th>Applied To</th>
                        <th>Bank / Ref.</th>
                        <th>User</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $isSettlement = $payment->payment_type === 'customer_credit_settlement';
                            $isVoided = $payment->status === 'voided';
                            $customer = $payment->customer;
                            $customerName = $customer?->business_name ?: $customer?->name
                                ?: $payment->claim?->customer_name ?: $payment->sale?->guest_name
                                ?: ($payment->customer_id ? 'Customer unavailable' : 'Walk-in / Cash Guest');
                        @endphp
                        <tr class="{{ $isVoided ? 'opacity-75' : '' }}">
                            <td class="fw-semibold">{{ $payment->payment_number }}</td>
                            <td>
                                @if ($customer)
                                    <a href="{{ route('customers.show', $customer) }}">{{ $customerName }}</a>
                                @else
                                    {{ $customerName }}
                                @endif
                            </td>
                            <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td>
                                @if ($isSettlement)
                                    <span class="badge badge-soft-danger">Credit Settlement Paid</span>
                                @else
                                    <span class="badge badge-soft-success">Money Received</span>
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
                            <td>{{ ucfirst($payment->method) }}</td>
                            <td>
                                @if ($payment->claim_id)
                                    @if ($payment->claim && auth()->user()->hasPermission('claims.view'))
                                        <a href="{{ route('claims.show', $payment->claim) }}">{{ $payment->claim->claim_number }}</a>
                                    @else
                                        Warranty claim
                                    @endif
                                @elseif (!$isSettlement && $payment->sale)
                                    <a
                                        href="{{ route('sales.show', $payment->sale) }}">{{ $payment->sale->invoice_number }}</a>
                                @elseif($isSettlement)
                                <span class="text-secondary">Customer credit</span>@else<span
                                        class="text-secondary">General account</span>
                                @endif
                            </td>
                            <td>{{ $payment->reference_no ?: '—' }}</td>
                            <td>{{ $payment->creator?->name ?? 'System' }}</td>
                            <td
                                class="text-end fw-semibold {{ $isVoided ? 'text-secondary text-decoration-line-through' : ($isSettlement ? 'text-danger' : 'text-success') }}">
                                {{ $isSettlement ? '- ' : '+ ' }}Rs. {{ number_format((float) $payment->amount, 0) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('payments.print', $payment) }}" target="_blank"
                                    class="btn btn-sm btn-outline-secondary me-1" title="Print Voucher"><i
                                        class="bi bi-printer"></i></a>
                                @if ($customer && !$payment->claim_id && !$isSettlement && !$isVoided && auth()->user()->hasPermission('payments.void'))
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#voidCustomerPaymentModal"
                                        data-void-url="{{ route('customer-receipts.void', $payment) }}"
                                        data-payment-number="{{ $payment->payment_number }}"
                                        data-party-name="{{ $customerName }}"
                                        data-amount="{{ number_format((float) $payment->amount, 0) }}"><i
                                            class="bi bi-x-circle me-1"></i>Void</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <x-empty-state title="No customer payment activity found." icon="bi-cash-stack" :filtered="(bool) $appliedFilters" :paginator="$payments" />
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
        <div class="modal fade" id="voidCustomerPaymentModal" tabindex="-1" aria-labelledby="voidCustomerPaymentTitle" aria-describedby="voidCustomerPaymentImpact" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="voidCustomerPaymentForm">
                        @csrf @include('components.financial-operation-key')
                        <div class="modal-header">
                            <h2 class="modal-title h5" id="voidCustomerPaymentTitle">Void Customer Receipt</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning small" id="voidCustomerPaymentImpact">This does not delete the receipt. The receipt will be
                                marked voided and an equal reversal will be posted to the customer ledger.</div>
                            <div class="mb-3">
                                <div class="small text-secondary">Receipt</div>
                                <div class="fw-semibold" id="voidCustomerReceiptSummary"></div>
                            </div>
                            <label class="form-label" for="customer_void_reason">Reason for voiding <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" name="void_reason" id="customer_void_reason" rows="4" minlength="3"
                                maxlength="1000" required placeholder="Explain why this receipt is being voided."></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Void
                                Receipt</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            document.getElementById('voidCustomerPaymentModal')?.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const form = document.getElementById('voidCustomerPaymentForm');
                form.action = button.getAttribute('data-void-url');
                document.getElementById('voidCustomerReceiptSummary').textContent =
                    `${button.getAttribute('data-payment-number')} · ${button.getAttribute('data-party-name')} · Rs. ${button.getAttribute('data-amount')}`;
                document.getElementById('customer_void_reason').value = '';
            });
        </script>
    @endif
@endsection
