@extends('layouts.app')
@section('title','Edit '.$sale->invoice_number)
@section('page_heading','Edit Sales Invoice')
@section('content')
<x-record-header title="Edit Sales Invoice" :back-url="auth()->user()->hasPermission('sales.view') ? route('sales.show', $sale) : null"
    :back-label="'Back to ' . $sale->invoice_number">
    <x-slot:subtitle>Correct the invoice details here. Stock and customer balance are adjusted automatically.</x-slot:subtitle>
</x-record-header>
<form method="POST" action="{{ route('sales.update',$sale) }}">
    @csrf @include('components.financial-operation-key')
    @method('PUT')
    @include('sales._form')
</form>
@endsection
