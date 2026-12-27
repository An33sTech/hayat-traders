@extends('layouts.app')
@section('title', 'Edit Company')
@section('page_heading', 'Edit Battery Company')
@section('content')
    <div class="mb-4"><a href="{{ route('companies.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to companies</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">{{ $company->name }}</h1>
        </div>
        <form method="POST" action="{{ route('companies.update', $company) }}">@csrf @method('PUT')
            @include('masters.companies._form')
            <div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save Changes</button><a
                    href="{{ route('companies.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
