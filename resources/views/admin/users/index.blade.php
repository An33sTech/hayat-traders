@extends('layouts.app')

@section('title', 'Users')
@section('page_heading', 'Users')

@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">System Users</h1>
        </div>
        @if (auth()->user()->hasPermission('users.create'))
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Add
                User</a>
        @endif
    </div>

    <div class="card-clean">
        <div class="p-3 border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-md-5 col-lg-4">
                    <input type="search" class="form-control" name="search" aria-label="Search users" value="{{ request('search') }}"
                        placeholder="Search name, username, email or phone">
                </div>
                <div class="col-auto"><button class="btn btn-primary">Search</button></div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Roles</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-secondary">{{ '@' . $user->username }}</div>
                            </td>
                            <td>
                                @foreach ($user->roles as $role)
                                    <span class="badge badge-soft-neutral me-1">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td>
                                <div>{{ $user->email ?: '—' }}</div>
                                <div class="small text-secondary">{{ $user->phone ?: '' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $user->is_active ? 'badge-soft-success' : 'badge-soft-neutral' }}">
                                    {{ $user->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td>{{ $user->last_login_at?->format('d M Y, h:i A') ?? 'Never' }}</td>
                            <td class="text-end text-nowrap">
                                @if (auth()->user()->hasPermission('users.update'))
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary"><i
                                            class="bi bi-pencil"></i></a>
                                @endif
                                @if (auth()->user()->hasPermission('users.toggle') && !auth()->user()->is($user) && !$user->hasRole('owner'))
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="d-inline"
                                        data-confirm="Change status for {{ $user->name }}?"
                                        data-confirm-title="Confirm User Status">
                                        @csrf @method('PATCH')
                                        <button
                                            class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            <i class="bi {{ $user->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state title="No system users found." icon="bi-people" :filtered="(bool) $appliedFilters" :paginator="$users" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="p-3 border-top">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
