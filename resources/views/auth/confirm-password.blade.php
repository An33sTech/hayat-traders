@extends('layouts.auth')

@section('title', 'Confirm Password')

@section('content')
<div class="auth-card">
    <div class="auth-brand mb-4">
        <img src="{{ $businessSettings['logo_main_url'] ?? asset('assets/branding/logo-main.png') }}" alt="{{ $businessSettings['business_name'] }}" class="auth-brand-logo">
        <div class="auth-brand-copy">
            <h1 class="h4 mb-0 fw-bold">{{ $businessSettings['business_name'] }}</h1>
            @if(!empty($businessSettings['business_subtitle']))
                <div class="text-secondary small">{{ $businessSettings['business_subtitle'] }}</div>
            @endif
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-shield-lock text-primary fs-4"></i>
        <h2 class="h5 fw-bold mb-0">Confirm Your Password</h2>
    </div>
    <p class="text-secondary mb-4 small">This is a secure area of the application. Please confirm your password before continuing.</p>

    @if($errors->any())
        <div class="alert alert-danger py-2 mb-3" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="mb-4">
            <label for="confirmPassword" class="form-label fw-semibold">Current Password</label>
            <input id="confirmPassword" type="password" name="password" class="form-control form-control-lg" required autofocus autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Confirm Password</button>
    </form>
</div>
@endsection

