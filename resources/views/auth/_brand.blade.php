<div class="auth-brand mb-4">
    <img src="{{ $businessSettings['logo_main_url'] ?? asset('assets/branding/logo-main.png') }}"
        alt="{{ $businessSettings['business_name'] }}" class="auth-brand-logo">
    <div class="auth-brand-copy">
        <h1 class="h4 mb-0 fw-bold">{{ $businessSettings['business_name'] }}</h1>
        @if (!empty($businessSettings['business_subtitle']))
            <div class="text-secondary small">{{ $businessSettings['business_subtitle'] }}</div>
        @endif
    </div>
</div>
