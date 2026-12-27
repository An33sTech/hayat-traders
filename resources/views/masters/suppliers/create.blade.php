@extends('layouts.app')
@section('title', 'Add Supplier')
@section('page_heading', 'Add Supplier')
@section('content')
    <div class="mb-4"><a href="{{ route('suppliers.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to suppliers</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">Add Supplier</h1>
        </div>
        <form method="POST" action="{{ route('suppliers.store') }}">@csrf @include('masters.suppliers._form')<div
                class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save Supplier</button><a
                    href="{{ route('suppliers.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
