@extends('layouts.app')
@section('title', 'Edit Role')
@section('page_heading', 'Edit Role')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="page-title">{{ $managedRole->name }}</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-light border">Back</a>
            <button type="submit" form="roleForm" class="btn btn-primary">Save Permissions</button>
        </div>
    </div>
    <div class="card-clean p-3 p-md-4">
        <form id="roleForm" method="POST" action="{{ route('admin.roles.update', $managedRole) }}">
            @csrf @method('PUT')
            @include('admin.roles._form')
            <div class="mt-4"><button class="btn btn-primary">Save Permissions</button></div>
        </form>
    </div>
@endsection
