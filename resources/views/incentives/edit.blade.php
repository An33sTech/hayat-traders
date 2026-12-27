@extends('layouts.app')
@section('title', 'Edit Company Policy')
@section('page_heading', 'Company Incentives')
@section('content')
<div class="d-flex justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="page-title">Edit Monthly Policy</h1>
        <div class="page-subtitle">{{ $policy->company->name }} · {{ $policy->period_month->format('F Y') }}</div>
    </div>
    <a href="{{ route('incentives.show', $policy) }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form method="POST" action="{{ route('incentives.update', $policy) }}">
    @csrf @include('components.financial-operation-key')
    @method('PUT')
    @include('incentives._form')
</form>
@endsection
