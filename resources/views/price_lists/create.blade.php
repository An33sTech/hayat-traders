@extends('layouts.app')

@section('title', 'New Price List')
@section('page_heading', 'New Company Price List')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">New Company Price List</h1>
        </div>
        <a href="{{ route('price-lists.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </div>

    @if (!$selectedCompany)
        <div class="card-clean p-3 p-md-4">
            <h5 class="mb-1">Step 1 - Select Company</h5>
            <p class="text-secondary mb-4">The system will load all active battery models for the selected company.</p>
            <form method="GET" action="{{ route('price-lists.create') }}" class="row g-3">
                <div class="col-md-9">
                    <label for="field-company-id" class="form-label">Battery Company</label>
                    <select id="field-company-id" name="company_id" class="form-select" required>
                        <option value="">Select company</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100">Load Models</button>
                </div>
            </form>
        </div>
    @else
        @if ($source)
            <div class="alert alert-info border mb-4">
                <strong>Copied from:</strong> {{ $source->company->name }} — {{ $source->period_month->format('F Y') }}
                (Version {{ $source->version }}).
                Change the month or rates below, then save as a new price list.
            </div>
        @endif
        <form method="POST" action="{{ route('price-lists.store') }}">
            @csrf @include('components.financial-operation-key')
            @include('price_lists._form')
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('price-lists.index') }}" class="btn btn-light border">Cancel</a>
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Price List</button>
            </div>
        </form>
    @endif
@endsection
