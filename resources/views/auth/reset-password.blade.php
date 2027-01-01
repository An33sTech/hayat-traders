@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
    <div class="auth-card">
        @include('auth._brand')
        <h2 class="h5 fw-bold mb-1">Reset your password</h2>
        <p class="text-secondary mb-4">Use at least 8 characters, including letters and numbers.</p>
        @if ($errors->any())
            <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.store') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
            <label for="password" class="form-label fw-semibold">New password</label>
            <input class="form-control mb-3" id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
            <label for="confirmation" class="form-label fw-semibold">Confirm new password</label>
            <input class="form-control mb-4" id="confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button class="btn btn-primary w-100 py-2">Reset Password</button>
        </form>
        <a class="d-inline-block mt-3" href="{{ route('login') }}">Back to Sign In</a>
    </div>
@endsection
