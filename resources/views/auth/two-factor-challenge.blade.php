@extends('layouts.auth')

@section('title', 'Two-Factor Authentication')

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

    @if($errors->any())
        <div class="alert alert-danger py-2 mb-3" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- TOTP Mode --}}
    <div id="totpSection">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-shield-lock-fill text-primary fs-4"></i>
            <h2 class="h5 fw-bold mb-0">Two-Factor Authentication</h2>
        </div>
        <p class="text-secondary mb-4 small">Enter the 6-digit verification code from your authenticator app.</p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" id="totpForm">
            @csrf
            <div class="mb-4">
                <label for="totpInput" class="form-label fw-semibold">Authentication Code</label>
                <input type="text"
                       name="code"
                       id="totpInput"
                       class="form-control form-control-lg text-center fw-bold fs-4"
                       placeholder="••••••"
                       maxlength="7"
                       pattern="[0-9]*"
                       inputmode="numeric"
                       autofocus
                       autocomplete="one-time-code">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">Verify</button>
            <div class="text-center">
                <button type="button" class="btn btn-link btn-sm text-decoration-none" data-csp-recovery>
                    <i class="bi bi-key me-1"></i> Use a recovery code instead
                </button>
            </div>
        </form>
    </div>

    {{-- Recovery Code Mode --}}
    <div id="recoverySection" style="display: none;">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-key-fill text-warning fs-4"></i>
            <h2 class="h5 fw-bold mb-0">Recovery Code</h2>
        </div>
        <p class="text-secondary mb-4 small">Enter one of your emergency recovery codes to regain access.</p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" id="recoveryForm">
            @csrf
            <div class="mb-4">
                <label for="recoveryInput" class="form-label fw-semibold">Recovery Code</label>
                <input type="text"
                       name="recovery_code"
                       id="recoveryInput"
                       class="form-control form-control-lg text-center font-monospace"
                       placeholder="xxxxxxxxxx-xxxxxxxxxx"
                       autocomplete="one-time-code"
                       disabled>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">Continue</button>
            <div class="text-center">
                <button type="button" class="btn btn-link btn-sm text-decoration-none" data-csp-totp>
                    <i class="bi bi-phone me-1"></i> Use an authenticator code instead
                </button>
            </div>
        </form>
    </div>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    function showRecoverySection() {
        document.getElementById('totpSection').style.display = 'none';
        document.getElementById('totpInput').disabled = true;

        document.getElementById('recoverySection').style.display = 'block';
        const recoveryInput = document.getElementById('recoveryInput');
        recoveryInput.disabled = false;
        recoveryInput.focus();
    }

    function showTotpSection() {
        document.getElementById('recoverySection').style.display = 'none';
        document.getElementById('recoveryInput').disabled = true;

        document.getElementById('totpSection').style.display = 'block';
        const totpInput = document.getElementById('totpInput');
        totpInput.disabled = false;
        totpInput.focus();
    }

    // Auto-toggle if recovery code error is present
    @if($errors->has('recovery_code'))
        document.addEventListener('DOMContentLoaded', showRecoverySection);
    @endif
</script>
@endsection


@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-recovery]')) showRecoverySection(); });
document.addEventListener('click', event => { if (event.target.closest('[data-csp-totp]')) showTotpSection(); });
</script>
@endpush
