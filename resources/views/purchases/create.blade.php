@extends('layouts.app')
@section('title','New Purchase')
@section('page_heading','New Purchase')
@section('content')
<x-record-header title="New Battery Purchase" :back-url="auth()->user()->hasPermission('purchases.view') ? route('purchases.index', ['source' => $initialSource === 'supplier' ? 'supplier' : 'company']) : null"
    back-label="Back to Battery Purchases" />
<form method="POST" action="{{ route('purchases.store') }}">@csrf @include('components.financial-operation-key') @include('purchases._form')</form>
@endsection
