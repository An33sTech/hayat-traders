@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('page_heading', 'Company Invoice Details')
@section('content')
    @php
        $user = auth()->user();
        $canReverse = $invoice->status === 'posted' && $user->hasPermission('purchases.cancel');
        $canReverseNow = $canReverse && $invoice->payments->isEmpty() && !$invoice->stockReturns->contains(fn ($return) => $return->credit_date !== null);
        $canPay = $invoice->status === 'posted' && $invoice->balance_due > 0 && !$invoice->company?->trashed()
            && $user->hasPermission('payments.make') && $user->hasPermission('companies.view');
    @endphp
    <x-record-header :title="$invoice->invoice_number" :back-url="route('company-invoices.index')" back-label="Back to Company Invoices">
        <x-slot:status><x-status-badge :status="$invoice->payment_status" :label="$invoice->payment_status_label" /></x-slot:status>
        <x-slot:subtitle>{{ $invoice->company->name }} · {{ $invoice->invoice_date->format('d F Y') }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('company-invoices.print', $invoice) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>Print
            </a>
            @if ($canPay)
                <a href="{{ route('company-payments.create', ['company_id' => $invoice->company_id, 'company_invoice_id' => $invoice->id]) }}" class="btn btn-primary">
                    <i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Record Payment
                </a>
            @endif
            @if ($canReverseNow)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseCompanyInvoiceModal">
                    <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>Reverse Invoice
                </button>
            @endif
        </x-slot:actions>
    </x-record-header>

    @if ($invoice->status === 'voided')
        <div class="alert alert-danger border-danger-subtle mb-4">
            <div class="fw-bold"><i class="bi bi-x-octagon me-1"></i>Invoice reversed {{ $invoice->voided_at?->format('d M Y') }}</div>
            <div class="small mt-1">{{ $invoice->void_reason }}</div>
        </div>
    @endif

    @include('purchases.company-invoices._document')

    <div class="card-clean mb-4">
        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between gap-2">
            <div class="fw-bold">Payments Applied to This Invoice</div>
            @if ($canReverse && !$canReverseNow)
                <span class="small text-secondary">Resolve linked payments and credits before reversing the invoice.</span>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-clean align-middle mb-0">
                <thead><tr><th>Date</th><th>Payment #</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    @forelse ($invoice->payments as $payment)
                        <tr>
                            <td class="text-nowrap">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="fw-semibold">{{ $payment->payment_number }}</td>
                            <td>{{ ucfirst($payment->method) }}</td>
                            <td class="text-end text-nowrap fw-semibold">Rs. {{ number_format((float) $payment->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state title="No posted payments." icon="bi-cash-stack" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach ($invoice->stockReturns as $return)
        <div class="card-clean mb-4">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold">Stock Return {{ $return->return_number }}</div>
                    <div class="small text-secondary">{{ $return->return_date->format('d M Y') }} · {{ $return->items->sum('quantity') }} units</div>
                </div>
                <x-status-badge :status="$return->credit_date ? 'posted' : 'pending'" :label="$return->credit_date ? 'Credit Posted' : 'Awaiting Credit'" />
            </div>
            <div class="p-3">
                @if ($return->credit_date)
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <span>{{ $return->credit_reference }} · {{ $return->credit_date->format('d M Y') }}</span>
                        <strong>Rs. {{ number_format((float) $return->total_amount) }}</strong>
                    </div>
                @elseif ($invoice->status === 'posted' && $user->hasPermission('purchases.return'))
                    <form method="POST" action="{{ route('company-invoices.returns.credit', [$invoice, $return]) }}" class="row g-3 align-items-end">
                        @csrf
                        @include('components.financial-operation-key')
                        <div class="col-md-4">
                            <label for="creditReference{{ $return->id }}" class="form-label">Credit Reference <span class="text-danger">*</span></label>
                            <input id="creditReference{{ $return->id }}" class="form-control" name="credit_reference" maxlength="100" required>
                        </div>
                        <div class="col-md-4">
                            <label for="creditDate{{ $return->id }}" class="form-label">Credit Date <span class="text-danger">*</span></label>
                            <input id="creditDate{{ $return->id }}" class="form-control" name="credit_date" type="date" value="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="creditAmount{{ $return->id }}" class="form-label">Credit Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input id="creditAmount{{ $return->id }}" class="form-control" name="credit_amount" type="number" min="1" step="1" required>
                            </div>
                        </div>
                        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Post Return Credit</button></div>
                    </form>
                @endif
            </div>
        </div>
    @endforeach

    @if ($canReverseNow)
        <x-reason-dialog id="reverseCompanyInvoiceModal" title="Reverse Company Invoice" :reference="$invoice->invoice_number"
            :action="route('company-invoices.void', $invoice)" confirm-label="Reverse Invoice" reason-name="void_reason" :minlength="5" :maxlength="500">
            This reverses the company ledger entry and makes the stock receipt available for billing again.
            Linked posted payments or credited returns block the reversal.
        </x-reason-dialog>
    @endif
@endsection
