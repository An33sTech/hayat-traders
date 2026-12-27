@extends('layouts.app')

@section('title', 'Activity Log')
@section('page_heading', 'Activity Log')

@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'user_id' => ['User', $users->firstWhere('id', request()->integer('user_id'))?->name ?? 'User #' . request()->integer('user_id')],
            'action' => 'Action',
            'date' => 'Date',
        ]);
    @endphp

    <div class="mb-4">
        <h1 class="page-title">Activity & Audit Log</h1>
    </div>

    <div class="card-clean">
        <div class="p-3 border-bottom">
            <form class="filter-toolbar" method="GET">
                <div class="filter-select">
                    <label for="auditFilterUser" class="form-label filter-label">User</label>
                    <select id="auditFilterUser" name="user_id" class="form-select">
                        <option value="">All users</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}
                                ({{ '@' . $user->username }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-search">
                    <label for="auditFilterAction" class="form-label filter-label">Action</label>
                    <input id="auditFilterAction" type="text" name="action" class="form-control" value="{{ request('action') }}"
                        placeholder="e.g. users.updated">
                </div>
                <div class="filter-date">
                    <label for="auditFilterDate" class="form-label filter-label">Date</label>
                    <input id="auditFilterDate" type="date" name="date" class="form-control" value="{{ request('date') }}">
                </div>
                <div class="filter-actions"><button type="submit" class="btn btn-primary">Apply filters</button></div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at?->format('d M Y, h:i:s A') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}<div class="small text-secondary">
                                    {{ $log->user ? '@' . $log->user->username : '' }}</div>
                            </td>
                            <td><span class="badge badge-soft-neutral">{{ $log->action }}</span></td>
                            <td style="min-width:260px">{{ $log->description ?: '—' }}</td>
                            <td class="text-nowrap">{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state title="No audit records found." icon="bi-clock-history" :filtered="(bool) $appliedFilters" :paginator="$logs" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="p-3 border-top">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
