@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page_heading', 'Roles & Permissions')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Roles & Permissions</h1>
        </div>
        @if (auth()->user()->hasPermission('roles.create'))
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-shield-plus me-1"></i> Add
                Role</a>
        @endif
    </div>

    <div class="row g-3">
        @foreach ($roles as $role)
            <div class="col-xl-4 col-md-6">
                <div class="card-clean p-3 p-md-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h2 class="h5 fw-bold mb-0">{{ $role->name }}</h2>
                                @if ($role->is_system)
                                    <span class="badge badge-soft-neutral">System</span>
                                @endif
                            </div>
                            <div class="text-secondary small">{{ $role->description ?: 'Custom access role' }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-4 mt-4 pt-3 border-top">
                        <div>
                            <div class="fw-bold fs-5">{{ $role->users_count }}</div>
                            <div class="small text-secondary">Users</div>
                        </div>
                        <div>
                            <div class="fw-bold fs-5">{{ $role->permissions_count }}</div>
                            <div class="small text-secondary">Permissions</div>
                        </div>
                    </div>
                    @if (auth()->user()->hasPermission('roles.update') && $role->slug !== 'owner')
                        <div class="mt-4"><a href="{{ route('admin.roles.edit', $role) }}"
                                class="btn btn-outline-secondary btn-sm">Manage Permissions</a></div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
