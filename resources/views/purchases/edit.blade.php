@extends('layouts.app')
@section('title', 'Edit Purchase')
@section('page_heading', 'Edit Purchase')
@section('content')
    <x-record-header title="Edit Purchase" :back-url="auth()->user()->hasPermission('purchases.view') ? route('purchases.show', $purchase) : null"
        :back-label="'Back to ' . $purchase->purchase_number" />
    @if ($purchase->allReturns->isNotEmpty())
        <div class="alert alert-warning">This purchase already has return transactions. Financial item editing is protected
            and will be rejected to preserve historical accuracy.</div>
    @endif
    <form method="POST" action="{{ route('purchases.update', $purchase) }}">@csrf @include('components.financial-operation-key') @method('PUT')
        @include('purchases._form')</form>
@endsection
