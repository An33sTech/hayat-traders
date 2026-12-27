@extends('layouts.app')

@section('title', 'Change Password')
@section('page_heading', 'Change Password')

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-6 col-lg-7">
            <div class="card-clean p-4">
                <h1 class="h5 fw-bold">Update Password</h1>
                <p class="text-secondary">For account security, use a password you do not share with other system members.
                </p>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="currentPassword" class="form-label">Current Password</label>
                        <input id="currentPassword" type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New Password</label>
                        <input id="newPassword" type="password" name="password" class="form-control" autocomplete="new-password" required>
                    </div>
                    <div class="mb-4">
                        <label for="confirmNewPassword" class="form-label">Confirm New Password</label>
                        <input id="confirmNewPassword" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-primary">Update Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection
