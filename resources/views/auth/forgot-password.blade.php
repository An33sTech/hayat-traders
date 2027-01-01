@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
    <div class="auth-card">
        @include('auth._brand')
        <h2 class="h5 fw-bold mb-1">Forgot your password?</h2>
        <p class="text-secondary mb-4">Enter your account email. The reset link expires in {{ config('auth.passwords.users.expire') }} minutes.</p>
        @if (session('status'))
            <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            <button class="btn btn-primary w-100 py-2">Send Reset Link</button>
        </form>
        <p class="small text-secondary mt-3">No email on your account? Ask your administrator to reset your password.</p>
        <a href="{{ route('login') }}">Back to Sign In</a>
    </div>
@endsection
