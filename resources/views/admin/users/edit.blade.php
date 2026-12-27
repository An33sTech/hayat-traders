@extends('layouts.app')
@section('title', 'Edit User')
@section('page_heading', 'Edit User')
@section('content')
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h1 class="page-title">Edit {{ $managedUser->name }}</h1>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light border">Back</a>
    </div>
    <div class="card-clean p-4">
        <form method="POST" action="{{ route('admin.users.update', $managedUser) }}">
            @csrf @method('PUT')
            @include('admin.users._form')
            <div class="mt-4"><button class="btn btn-primary">Save Changes</button></div>
        </form>
    </div>

    @if (auth()->user()->hasRole('owner'))
        @if ($managedUser->hasTwoFactorEnabled())
            <div class="card-clean p-4 mt-4 border-danger-subtle">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="h5 fw-bold text-danger mb-0">Two-Factor Authentication (2FA)</h2>
                    <span class="badge bg-success">Enabled</span>
                </div>
                <p class="text-secondary small mb-3">
                    If this user has lost their authenticator device and all recovery codes, an owner can perform an
                    emergency reset.
                    Resetting will clear their 2FA credentials, terminate all their active sessions, and require them to set
                    up 2FA again.
                </p>

                @if (auth()->user()->is($managedUser))
                    <div class="alert alert-info py-2 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i> To manage or disable Two-Factor Authentication for your own
                        account, please visit <a href="{{ route('security.two-factor') }}" class="alert-link">Security &
                            2FA</a>.
                    </div>
                @elseif($managedUser->hasRole('owner'))
                    <div class="alert alert-warning py-2 mb-0 small">
                        <i class="bi bi-shield-lock me-1"></i> Owner accounts cannot have their Two-Factor Authentication
                        reset by other administrators.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.users.reset-two-factor', $managedUser) }}"
                        data-confirm="Reset 2FA for this user? All their active sessions will be terminated immediately."
                        data-confirm-title="Reset two-factor authentication" data-confirm-action="Reset 2FA" data-confirm-danger="true">
                        @csrf
                        <div class="mb-3" style="max-width: 360px;">
                            <label for="field-admin-password" class="form-label fw-semibold small">Your Password (Owner Confirmation) <span
                                    class="text-danger">*</span></label>
                            <input id="field-admin-password" type="password" name="admin_password" class="form-control" required
                                placeholder="Enter your current password">
                            @error('admin_password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-shield-x me-1"></i> Reset Two-Factor Authentication
                        </button>
                    </form>
                @endif
            </div>
        @else
            <div class="card-clean p-4 mt-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Two-Factor Authentication (2FA)</h2>
                        <p class="text-secondary small mb-0">This user has not enabled two-factor authentication.</p>
                    </div>
                    <span class="badge bg-secondary">Disabled</span>
                </div>
            </div>
        @endif
    @endif
@endsection