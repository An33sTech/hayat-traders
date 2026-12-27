@extends('layouts.app')
@section('title', 'Add User')
@section('page_heading', 'Add User')
@section('content')
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h1 class="page-title">Add System User</h1>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light border">Back</a>
    </div>
    <div class="card-clean p-4">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.users._form')
            <div class="mt-4"><button class="btn btn-primary">Create User</button></div>
        </form>
    </div>
@endsection
