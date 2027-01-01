@extends('layouts.app')
@section('title', 'Scrapper Payments')
@section('page_heading', 'Scrapper Payments')
@section('content')
    <a href="{{ route('scrapper-payments.index', ['scrapper_id' => $scrapper?->id]) }}" class="small text-secondary">
        <i class="bi bi-arrow-left me-1"></i>Scrapper Payments
    </a>
    <h1 class="page-title mt-2 mb-4">{{ $receive ? 'Receive from Scrapper' : 'Pay Scrapper' }}</h1>
    <form class="card-clean p-3 p-md-4" method="POST" action="{{ route('scrapper-payments.store', $direction) }}">
        @csrf
        @include('components.financial-operation-key')
        <div class="row g-3">
            <div class="col-md-6">
                <label for="scrapper_id_search" class="form-label">Scrapper</label>
                <x-remote-select id="scrapper_id" name="scrapper_id" :url="route('lookups.scrappers')"
                    placeholder="Search by name or mobile..." :required="true" :value="$scrapper?->id"
                    :text="$scrapper?->business_name ?: $scrapper?->name"
                    :subtitle="$scrapper ? $scrapper->balance_label.' / Rs. '.number_format(abs($scrapper->current_balance)) : ''" />
            </div>
            <div class="col-md-6">
                <label for="field-amount" class="form-label">{{ $receive ? 'Amount received' : 'Amount paid' }}</label>
                <div class="input-group">
                    <span class="input-group-text">Rs.</span>
                    <input class="form-control" id="field-amount" type="number" min="1" step="1" name="amount" value="{{ old('amount') }}" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="method">Method</label>
                <select id="method" name="method" class="form-select">
                    <option value="cash">Cash</option>
                    <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="payment_date">Payment Date</label>
                <input class="form-control" type="date" id="payment_date" name="payment_date" max="{{ today()->toDateString() }}" value="{{ old('payment_date', today()->toDateString()) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="reference_no">Bank / Reference #</label>
                <input class="form-control" id="reference_no" name="reference_no" maxlength="100" value="{{ old('reference_no') }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="notes">Notes</label>
                <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
            </div>
        </div>
        <p class="small text-secondary mt-3">This updates the scrapper account without changing scrap stock. Exclude amounts already recorded with a scrap sale or purchase.</p>
        @include('payments.advance', ['partyType' => 'scrapper', 'account' => $scrapper])
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary">{{ $receive ? 'Save Receipt' : 'Save Payment' }}</button>
            <a href="{{ route('scrapper-payments.index', ['scrapper_id' => $scrapper?->id]) }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
@endsection
