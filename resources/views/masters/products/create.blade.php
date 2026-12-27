@extends('layouts.app')
@section('title', 'Add Battery')
@section('page_heading', 'Add Battery Product')
@section('content')
    <div class="mb-4"><a href="{{ route('products.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to battery products</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">Add Battery Product</h1>
        </div>
        <form method="POST" action="{{ route('products.store') }}">@csrf @include('masters.products._form')<div
                class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save Battery</button><a
                    href="{{ route('products.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
