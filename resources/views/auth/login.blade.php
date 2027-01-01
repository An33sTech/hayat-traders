@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
    <div class="auth-card">
        @include('auth._brand')

        <h2 class="h5 fw-bold mb-1">Sign in to continue</h2>
        <p class="text-secondary mb-4">Use your system username or email and password.</p>

        @if (session('status'))
            <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="loginIdentifier" class="form-label fw-semibold">Username or Email</label>
                <input id="loginIdentifier" type="text" name="login" class="form-control" value="{{ old('login') }}" required autofocus
                    autocomplete="username">
            </div>
            <div class="mb-3">
                <label for="loginPassword" class="form-label fw-semibold">Password</label>
                <input id="loginPassword" type="password" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <label class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" value="1">
                    <span class="form-check-label">Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="small fw-semibold">Forgot Password?</a>
            </div>
            <button class="btn btn-primary w-100 py-2">Sign In</button>
        </form>
    </div>
@endsection
