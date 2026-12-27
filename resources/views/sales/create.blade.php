@extends('layouts.app')
@section('title','New Sales Invoice')
@section('page_heading','New Sales Invoice')
@section('content')
<x-record-header title="New Sales Invoice" :back-url="auth()->user()->hasPermission('sales.view') ? route('sales.index') : null"
    back-label="Back to Sales Invoices" />
<form method="POST" action="{{ route('sales.store') }}">
    @csrf @include('components.financial-operation-key')
    @include('sales._form')
</form>
@endsection
