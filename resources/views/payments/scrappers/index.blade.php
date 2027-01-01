@extends('layouts.app')
@section('title', 'Scrapper Payments')
@section('page_heading', 'Scrapper Payments')
@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
        <div>
            <h1 class="page-title">Scrapper Payments</h1>
            <div class="page-subtitle">Account payments and advances recorded separately from scrap transactions.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(auth()->user()->hasPermission('payments.receive'))
                <a class="btn btn-primary" href="{{ route('scrapper-payments.create', ['direction' => 'receive', 'scrapper_id' => $scrapper?->id]) }}">
                    <i class="bi bi-arrow-down-left me-1"></i>Receive from Scrapper
                </a>
            @endif
            @if(auth()->user()->hasPermission('payments.make'))
                <a class="btn btn-outline-primary" href="{{ route('scrapper-payments.create', ['direction' => 'pay', 'scrapper_id' => $scrapper?->id]) }}">
                    <i class="bi bi-arrow-up-right me-1"></i>Pay Scrapper
                </a>
            @endif
        </div>
    </div>
    <form class="card-clean p-3 mb-3" method="GET">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label class="form-label" for="scrapper_id_search">Scrapper</label>
                <x-remote-select id="scrapper_id" name="scrapper_id" :url="route('lookups.scrappers')" placeholder="All scrappers"
                    :value="$scrapper?->id" :text="$scrapper?->business_name ?: $scrapper?->name" />
            </div>
            <div class="col-lg-2 col-md-4">
                <label for="type" class="form-label">Direction</label>
                <select name="type" id="type" class="form-select">
                    <option value="">Both</option>
                    <option value="scrapper_receipt" @selected(request('type') === 'scrapper_receipt')>Received</option>
                    <option value="scrapper_payment" @selected(request('type') === 'scrapper_payment')>Paid</option>
                </select>
            </div>
            @foreach(['from', 'to'] as $date)
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="{{ $date }}">{{ ucfirst($date) }}</label>
                    <input class="form-control" type="date" name="{{ $date }}" id="{{ $date }}" value="{{ request($date) }}">
                </div>
            @endforeach
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-primary">Filter</button>
                <a class="btn btn-light border" href="{{ route('scrapper-payments.index') }}">Reset</a>
            </div>
        </div>
    </form>
    @if($scrapper)
        <div class="d-flex flex-wrap gap-3 mb-3">
            <a href="{{ route('scrappers.show', $scrapper) }}">{{ $scrapper->business_name ?: $scrapper->name }}</a>
            <strong>{{ $scrapper->balance_label }} &middot; Rs. {{ number_format(abs($scrapper->current_balance)) }}</strong>
            <a target="_blank" href="{{ route('scrappers.statement', $scrapper) }}">Print Statement</a>
        </div>
    @endif
    <div class="card-clean">
        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead><tr>
                    <th>Date / Number</th><th>Scrapper</th><th>Method / Reference</th>
                    <th class="text-end">Received</th><th class="text-end">Paid</th><th>Status</th>
                </tr></thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr @class(['text-secondary' => $payment->status === 'voided'])>
                            <td>{{ $payment->payment_date->format('d M Y') }}<div class="small">{{ $payment->payment_number }}</div></td>
                            <td>
                                <a href="{{ route('scrappers.show', $payment->scrapper) }}">{{ $payment->scrapper->business_name ?: $payment->scrapper->name }}</a>
                                <div class="small text-secondary text-break">{{ $payment->notes }}</div>
                            </td>
                            <td>{{ ucfirst($payment->method) }}<div class="small text-break">{{ $payment->reference_no }}</div></td>
                            @foreach(['scrapper_receipt', 'scrapper_payment'] as $type)
                                <td class="text-end text-nowrap {{ $payment->status === 'voided' ? 'text-decoration-line-through' : 'fw-semibold' }}">
                                    {{ $payment->payment_type === $type ? 'Rs. '.number_format($payment->amount) : '-' }}
                                </td>
                            @endforeach
                            <td>
                                @if($payment->status === 'voided')
                                    <strong class="text-danger">Voided</strong> by {{ $payment->voider?->name }}
                                    <div class="small text-break">{{ $payment->void_reason }}</div>
                                @else
                                    Posted by {{ $payment->creator?->name }}
                                    @if(auth()->user()->hasPermission('payments.void'))
                                        <details>
                                            <summary class="small text-danger">Void transaction</summary>
                                            <form method="POST" action="{{ route('scrapper-payments.void', $payment) }}" class="py-2">
                                                @csrf
                                                @include('components.financial-operation-key')
                                                <textarea class="form-control mb-2" name="void_reason" aria-label="Reason for void" placeholder="Reason for void" minlength="3" maxlength="1000" required></textarea>
                                                <button class="btn btn-sm btn-danger">Confirm Void</button>
                                            </form>
                                        </details>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state title="No scrapper payments found." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    </div>
@endsection
