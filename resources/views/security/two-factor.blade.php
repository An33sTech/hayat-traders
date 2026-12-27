@extends('layouts.app')

@section('title', 'Security & Two-Factor Authentication')
@section('page_heading', 'Security & Two-Factor Authentication')

@section('content')
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h1 class="page-title">Security & Two-Factor Authentication</h1>
        <div class="page-subtitle">Protect your account with TOTP authenticator app verification.</div>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Dashboard
    </a>
</div>

{{-- Freshly Generated / Regenerated Recovery Codes Display --}}
@if(!empty($recoveryCodes))
    <div class="card-clean border-warning p-4 mb-4" style="background-color: #fffdf5;">
        <div class="d-flex align-items-center gap-2 mb-2 text-warning-emphasis">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <h2 class="h5 fw-bold mb-0">Emergency Recovery Codes</h2>
        </div>
        <p class="text-secondary small mb-3">
            Save these recovery codes in a secure password manager or offline location immediately.
            If you ever lose your phone or authenticator app, each code can be used <strong>once</strong> to log in.
            These codes will <strong>not</strong> be shown again.
        </p>

        <div class="p-3 bg-white border rounded mb-3">
            <div class="row g-2" id="recoveryCodesGrid">
                @foreach($recoveryCodes as $code)
                    <div class="col-sm-6 col-md-3">
                        <code class="d-block p-2 bg-light rounded text-center font-monospace fw-bold user-select-all">{{ $code }}</code>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="button" class="btn btn-dark btn-sm" data-csp-copy-recovery>
                <i class="bi bi-clipboard me-1"></i> Copy Recovery Codes
            </button>
        </div>
    </div>
@endif

<div class="card-clean p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 border-bottom mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-shield-lock-fill text-primary fs-4"></i>
                <h2 class="h5 fw-bold mb-0">Authenticator App (TOTP)</h2>
            </div>
            <p class="text-secondary small mb-0">Use applications such as Google Authenticator, Microsoft Authenticator, 1Password, or Authy to generate secure verification codes.</p>
        </div>
        <div>
            @if($user->hasTwoFactorEnabled())
                <span class="badge bg-success px-3 py-2 fs-6">
                    <i class="bi bi-check-circle-fill me-1"></i> Enabled
                </span>
            @elseif($isPendingConfirmation)
                <span class="badge bg-warning text-dark px-3 py-2 fs-6">
                    <i class="bi bi-clock-history me-1"></i> Setup in Progress
                </span>
            @else
                <span class="badge bg-secondary px-3 py-2 fs-6">Disabled</span>
            @endif
        </div>
    </div>

    {{-- State 1: Disabled --}}
    @if(! $user->two_factor_secret)
        <div class="py-2">
            <p class="text-secondary mb-4">
                Two-factor authentication adds an extra layer of protection to your account. When enabled, signing in requires both your password and a 6-digit code from your authenticator app.
            </p>

            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#enable2faCollapse" aria-expanded="false">
                <i class="bi bi-shield-plus me-1"></i> Enable Two-Factor Authentication
            </button>

            <div class="collapse mt-4" id="enable2faCollapse">
                <div class="card card-body bg-light-subtle border p-4" style="max-width: 500px;">
                    <h3 class="h6 fw-bold mb-2">Confirm Password to Begin</h3>
                    <p class="text-secondary small mb-3">Please enter your current password to start setting up two-factor authentication.</p>

                    <form method="POST" action="{{ route('security.two-factor.enable') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="enableTwoFactorPassword" class="form-label fw-semibold small">Current Password</label>
                            <input id="enableTwoFactorPassword" type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Enter current password">
                            @error('current_password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Continue Setup</button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#enable2faCollapse">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    {{-- State 2: Setup in progress (pending confirmation) --}}
    @elseif($isPendingConfirmation)
        <div class="py-2">
            <div class="alert alert-info py-3 mb-4">
                <div class="fw-semibold"><i class="bi bi-info-circle me-1"></i> Two-Factor Authentication is NOT active yet.</div>
                <div class="small">Scan the QR code below into your authenticator app and enter the 6-digit code to complete setup.</div>
            </div>

            <div class="row g-4">
                <div class="col-md-5 col-lg-4 text-center">
                    <div class="p-3 border rounded bg-white d-inline-block shadow-sm mb-2">
                        {!! $qrCodeSvg !!}
                    </div>
                    <div class="text-secondary small">Scan using your authenticator app</div>
                </div>

                <div class="col-md-7 col-lg-8">
                    <h3 class="h6 fw-bold mb-2">1. Scan the QR code or enter the key manually</h3>
                    <p class="text-secondary small mb-3">If you cannot scan the QR code, manually add the following secret key into your authenticator app:</p>

                    <div class="input-group mb-4" style="max-width: 420px;">
                        <input type="text" id="manualSetupKey" class="form-control font-monospace user-select-all" aria-label="Manual setup key" value="{{ $manualKey }}" readonly>
                        <button class="btn btn-outline-secondary" type="button" data-csp-copy-key aria-label="Copy manual setup key">
                            <i class="bi bi-clipboard" aria-hidden="true"></i>
                        </button>
                    </div>

                    <h3 class="h6 fw-bold mb-2">2. Enter the 6-digit verification code</h3>
                    <p class="text-secondary small mb-3">Enter the 6-digit code generated by your authenticator app to verify the configuration.</p>

                    <form method="POST" action="{{ route('security.two-factor.confirm') }}" style="max-width: 320px;">
                        @csrf
                        <div class="mb-3">
                            <label for="confirmTwoFactorCode" class="form-label fw-semibold small">6-Digit Code</label>
                            <input id="confirmTwoFactorCode" type="text"
                                   name="code"
                                   class="form-control form-control-lg text-center fw-bold fs-4"
                                   placeholder="••••••"
                                   maxlength="7"
                                   pattern="[0-9]*"
                                   inputmode="numeric"
                                   required
                                   autofocus
                                   autocomplete="one-time-code">
                            @error('code', 'confirmTwoFactorAuthentication')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                            @error('code')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Confirm & Enable</button>
                        </div>
                    </form>

                    <hr class="my-4" style="max-width: 420px;">

                    <form method="POST" action="{{ route('security.two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-x-circle me-1"></i> Cancel Setup
                        </button>
                    </form>
                </div>
            </div>
        </div>

    {{-- State 3: Enabled & Confirmed --}}
    @else
        <div class="py-2">
            <p class="text-secondary mb-4">
                Two-factor authentication is currently active on your account. When signing in, you will be prompted for a 6-digit verification code from your authenticator app.
            </p>

            <div class="d-flex flex-wrap gap-3">
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#regenerateCollapse" aria-expanded="false">
                    <i class="bi bi-arrow-repeat me-1"></i> Regenerate Recovery Codes
                </button>

                <button type="button" class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#disableCollapse" aria-expanded="false">
                    <i class="bi bi-shield-x me-1"></i> Disable Two-Factor Authentication
                </button>
            </div>

            {{-- Regenerate Recovery Codes Collapse --}}
            <div class="collapse mt-4" id="regenerateCollapse">
                <div class="card card-body bg-light-subtle border p-4" style="max-width: 500px;">
                    <h3 class="h6 fw-bold mb-2">Regenerate Recovery Codes</h3>
                    <p class="text-secondary small mb-3">
                        Regenerating recovery codes will invalidate all your existing recovery codes. Enter your password to continue.
                    </p>

                    <form method="POST" action="{{ route('security.two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="regenerateRecoveryPassword" class="form-label fw-semibold small">Current Password</label>
                            <input id="regenerateRecoveryPassword" type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Enter current password">
                            @error('current_password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning text-dark">Regenerate Now</button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#regenerateCollapse">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Disable 2FA Collapse --}}
            <div class="collapse mt-4" id="disableCollapse">
                <div class="card card-body bg-danger-subtle border border-danger-subtle p-4" style="max-width: 500px;">
                    <h3 class="h6 fw-bold text-danger mb-2">Disable Two-Factor Authentication</h3>
                    <p class="text-secondary small mb-3">
                        Disabling two-factor authentication will remove this additional security layer from your account. Enter your current password to confirm.
                    </p>

                    <form method="POST" action="{{ route('security.two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <div class="mb-3">
                            <label for="disableTwoFactorPassword" class="form-label fw-semibold small">Current Password</label>
                            <input id="disableTwoFactorPassword" type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Enter current password">
                            @error('current_password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-danger">Disable 2FA</button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#disableCollapse">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    function copyManualKey() {
        const copyText = document.getElementById("manualSetupKey");
        copyText.select();
        copyText.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(copyText.value);
        alert("Manual setup key copied to clipboard.");
    }

    function copyRecoveryCodes() {
        const codes = [];
        document.querySelectorAll("#recoveryCodesGrid code").forEach(el => codes.push(el.innerText.trim()));
        navigator.clipboard.writeText(codes.join("\n"));
        alert("Recovery codes copied to clipboard. Store them safely.");
    }
</script>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('click', event => { if (event.target.closest('[data-csp-copy-recovery]')) copyRecoveryCodes(); });
document.addEventListener('click', event => { if (event.target.closest('[data-csp-copy-key]')) copyManualKey(); });
</script>
@endpush
