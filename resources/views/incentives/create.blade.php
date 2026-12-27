@extends('layouts.app')
@section('title', 'New Company Policy')
@section('page_heading', 'Company Incentives')
@section('content')
<div class="d-flex justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="page-title">New Monthly Policy</h1>
        <div class="page-subtitle">Track the incentive the company should give for a month without changing the supplier ledger yet.</div>
    </div>
    <a href="{{ route('incentives.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form method="POST" action="{{ route('incentives.store') }}">
    @csrf @include('components.financial-operation-key')
    @include('incentives._form')
</form>
@endsection
