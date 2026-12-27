@extends('layouts.app')
@section('title', 'Add Customer')
@section('page_heading', 'Add Customer')
@section('content')
    <div class="mb-4"><a href="{{ route('customers.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to customers</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">Add Customer</h1>
        </div>
        <form method="POST" action="{{ route('customers.store') }}">@csrf @include('masters.customers._form')<div
                class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save Customer</button><a
                    href="{{ route('customers.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
