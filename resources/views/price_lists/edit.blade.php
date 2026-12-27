@extends('layouts.app')

@section('title', 'Edit Price List')
@section('page_heading', 'Edit Company Price List')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Edit Price List</h1>
            <div class="page-subtitle">{{ $priceList->company->name }} · {{ $priceList->period_month->format('F Y') }} ·
                Version {{ $priceList->version }}</div>
        </div>
        <a href="{{ route('price-lists.show', $priceList) }}" class="btn btn-light border"><i
                class="bi bi-arrow-left me-1"></i> Back</a>
    </div>

    <form method="POST" action="{{ route('price-lists.update', $priceList) }}">
        @csrf @include('components.financial-operation-key')
        @method('PUT')
        @include('price_lists._form')
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('price-lists.show', $priceList) }}" class="btn btn-light border">Cancel</a>
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Update Price List</button>
        </div>
    </form>
@endsection
