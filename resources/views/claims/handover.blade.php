@extends('layouts.app')
@section('title', 'Warranty Handover')
@section('page_heading', 'Warranty Handover')
@section('content')
    @php
        $sale = $item->sale;
        $code = request('code');
        $print = auth()->user()->hasPermission('claims.print');
    @endphp
    <x-record-header title="Hand over replacement" :back-url="route('claims.create', ['search' => $sale->invoice_number])" back-label="Select another unit">
        <x-slot:subtitle>{{ $sale->invoice_number }} &middot; {{ $sale->customer_display_name }} &middot; Sold {{ $sale->invoice_date->format('d M Y') }}</x-slot:subtitle>
    </x-record-header>
    <form method="POST" action="{{ route('claims.store') }}" class="row g-4">
        @csrf
        @include('components.financial-operation-key')
        <input type="hidden" name="sale_item_id" value="{{ $item->id }}">
        <input type="hidden" name="invoice_unit_code" value="{{ $code }}">
        <input type="hidden" name="issue_replacement_now" value="1">
        <div class="col-lg-7">
            <section class="card-clean p-3 mb-4">
                <h2 class="h6 fw-bold">Defective battery</h2>
                <p>{{ $item->company_name_snapshot }} {{ $item->product_model_snapshot }} @if ($code !== null) &middot; Serial {{ $code }} @endif</p>
                @if ($code === null)
                    <label for="observedSerial" class="form-label">Serial on defective battery, if legible</label>
                    <input id="observedSerial" name="serial_number" class="form-control mb-3" maxlength="100" value="{{ old('serial_number') }}">
                @endif
                @if ($item->returned_quantity)
                    <p class="alert alert-warning small">{{ $item->returned_quantity }} previously returned. Verify this physical unit before handover.</p>
                @endif
                <label for="claimDate" class="form-label">Handover date</label>
                <input type="date" id="claimDate" name="claim_date" class="form-control mb-3" min="{{ $sale->invoice_date->toDateString() }}" value="{{ old('claim_date', now()->toDateString()) }}" required>
                <label class="form-label" for="fault">Reported fault</label>
                <input id="fault" name="defect_description" class="form-control" maxlength="1000" value="{{ old('defect_description') }}" required>
                <label for="warrantyCard" class="form-label mt-3">Warranty card number, if available</label>
                <input id="warrantyCard" name="warranty_card_no" class="form-control" maxlength="100" value="{{ old('warranty_card_no') }}">
            </section>
            <section class="card-clean p-3">
                <h2 class="h6 fw-bold">Replacement issued to customer</h2>
                <label for="replacement_search" class="form-label">Replacement battery</label>
                <x-remote-select id="replacement" name="replacement_product_id" :url="route('lookups.products', ['context' => 'sale'])" :value="$replacement?->id" :text="$replacement?->model" placeholder="Find an in-stock model" :required="true" />
                <label for="newSerial" class="form-label mt-3">Replacement serial, if available</label>
                <input id="newSerial" name="replacement_serial" class="form-control" maxlength="100" value="{{ old('replacement_serial') }}">
            </section>
        </div>
        <div class="col-lg-5"><section class="card-clean p-3">
            <h2 class="h6 fw-bold">Customer settlement</h2>
            <label for="chargeType" class="form-label">Agreed difference</label>
            <select id="chargeType" name="charges_type" class="form-select">
                @foreach (['none' => 'Free replacement', 'charge_customer' => 'Charge customer', 'refund_customer' => 'Refund customer'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('charges_type', 'none') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <fieldset id="handoverMoney" class="mt-3">
                <label for="difference" class="form-label">Amount (Rs.)</label>
                <input id="difference" name="charges_amount" type="number" min="0.01" step="0.01" class="form-control mb-3" value="{{ old('charges_amount') }}" required>
                <label for="method" class="form-label">Payment method</label>
                <select id="method" name="payment_method" class="form-select">
                    <option value="cash">Cash</option><option value="bank" @selected(old('payment_method') === 'bank')>Bank</option>
                    @if ($sale->customer_id)<option value="customer_ledger" @selected(old('payment_method') === 'customer_ledger')>Customer ledger (Udhaar)</option>@endif
                </select>
            </fieldset>
            <button class="btn btn-primary w-100 mt-4">Confirm handover{{ $print ? ' & print voucher' : '' }}</button>
        </section></div>
    </form>
    <script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
        const chargeType = document.getElementById('chargeType');
        function updateMoneyFields() {
            const fields = document.getElementById('handoverMoney');
            fields.hidden = fields.disabled = chargeType.value === 'none';
        }
        chargeType.addEventListener('change', updateMoneyFields);
        updateMoneyFields();
    </script>
@endsection
