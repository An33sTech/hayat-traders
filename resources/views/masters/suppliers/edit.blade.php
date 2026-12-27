@extends('layouts.app')
@section('title', 'Edit Supplier')
@section('page_heading', 'Edit Supplier')
@section('content')
    <div class="mb-4"><a href="{{ route('suppliers.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to suppliers</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">{{ $supplier->name }}</h1>
        </div>
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">@csrf @method('PUT')
            @include('masters.suppliers._form')<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save
                    Changes</button><a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-light border">View
                    Account</a></div>
        </form>
    </div>
@endsection
