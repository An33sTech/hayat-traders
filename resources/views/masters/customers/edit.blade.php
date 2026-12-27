@extends('layouts.app')
@section('title', 'Edit Customer')
@section('page_heading', 'Edit Customer')
@section('content')
    <div class="mb-4"><a href="{{ route('customers.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to customers</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">{{ $customer->name }}</h1>
        </div>
        <form method="POST" action="{{ route('customers.update', $customer) }}">@csrf @method('PUT')
            @include('masters.customers._form')<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save
                    Changes</button><a href="{{ route('customers.show', $customer) }}" class="btn btn-light border">View
                    Account</a></div>
        </form>
    </div>
@endsection
