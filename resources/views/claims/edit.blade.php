@extends('layouts.app')
@section('title', 'Edit Claim ' . $claim->claim_number)
@section('page_heading', 'Edit Claim ' . $claim->claim_number)
@section('content')
<x-record-header :title="'Edit Claim ' . $claim->claim_number" :back-url="auth()->user()->hasPermission('claims.view') ? route('claims.show', $claim) : null"
    :back-label="'Back to ' . $claim->claim_number">
    <x-slot:subtitle>Update serial number, warranty card details, defect observation or customer remarks.</x-slot:subtitle>
</x-record-header>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('claims.update', $claim) }}" class="card-clean p-4 shadow-sm">
            @csrf @include('components.financial-operation-key')
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="claimCompany" class="form-label small text-secondary mb-1">Company</label>
                    <input id="claimCompany" type="text" class="form-control bg-light" value="{{ $claim->company->name }}" disabled>
                </div>
                <div class="col-md-6">
                    <label for="claimBattery" class="form-label small text-secondary mb-1">Battery Model</label>
                    <input id="claimBattery" type="text" class="form-control bg-light" value="{{ $claim->product->model }}" disabled>
                </div>

                <div class="col-md-6">
                    <label for="field-customer-name" class="form-label small text-secondary mb-1">Customer / Guest Name</label>
                    <input id="field-customer-name" type="text" class="form-control" name="customer_name" value="{{ old('customer_name', $claim->customer_name) }}" {{ ($claim->customer_id || $claim->sale_item_id) ? 'disabled' : '' }}>
                </div>
                <div class="col-md-6">
                    <label for="field-customer-phone" class="form-label small text-secondary mb-1">Customer Phone</label>
                    <input id="field-customer-phone" type="text" class="form-control" name="customer_phone" @disabled($claim->sale_item_id) value="{{ old('customer_phone', $claim->customer_phone) }}">
                </div>

                <div class="col-md-6">
                    <label for="field-serial-number" class="form-label small text-secondary mb-1">Battery Serial Number</label>
                    <input id="field-serial-number" type="text" class="form-control font-monospace" name="serial_number" @disabled($claim->sale_item_id) value="{{ old('serial_number', $claim->serial_number) }}">
                </div>
                <div class="col-md-6">
                    <label for="field-warranty-card-no" class="form-label small text-secondary mb-1">Warranty Card Number</label>
                    <input id="field-warranty-card-no" type="text" class="form-control font-monospace" name="warranty_card_no" value="{{ old('warranty_card_no', $claim->warranty_card_no) }}">
                </div>

                @unless($claim->sale_item_id)
                    <div class="col-md-6">
                        <label for="originalPurchaseDate" class="form-label small text-secondary mb-1">Original Purchase Date (Optional)</label>
                        <input id="originalPurchaseDate" type="date" class="form-control" name="original_purchase_date"
                            max="{{ min($claim->claim_date->toDateString(), today()->toDateString()) }}"
                            value="{{ old('original_purchase_date', $claim->original_purchase_date?->toDateString()) }}">
                        @error('original_purchase_date')<div class="small text-danger">{{ $message }}</div>@enderror
                    </div>
                @endunless

                <div class="col-12">
                    <label for="field-defect-description" class="form-label small text-secondary mb-1">Defect Description / Fault Reported</label>
                    <textarea id="field-defect-description" class="form-control" name="defect_description" rows="3">{{ old('defect_description', $claim->defect_description) }}</textarea>
                </div>

                <div class="col-12">
                    <label for="field-notes" class="form-label small text-secondary mb-1">Additional Notes</label>
                    <textarea id="field-notes" class="form-control" name="notes" rows="2">{{ old('notes', $claim->notes) }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                @if (auth()->user()->hasPermission('claims.view'))
                    <a href="{{ route('claims.show', $claim) }}" class="btn btn-light border">Cancel</a>
                @endif
                <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
