@php($logoUrl = $printLogoUrl ?? ($businessSettings['logo_main_url'] ?? null))
<div class="brand-header">
    <div class="brand-info">
        <h1>{{ $businessSettings['business_name'] }}</h1>
        @if (!empty($printSubtitle))
            <p>{{ $printSubtitle }}</p>
        @endif
        <p>{{ $businessSettings['business_address'] ?? 'Authorized Battery Wholesale & Distribution' }}</p>
        <p>Phone: {{ $businessSettings['business_phone'] ?? '—' }} | Email: {{ $businessSettings['business_email'] ?? '—' }}</p>
    </div>
    <div>
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $businessSettings['business_name'] }}" class="brand-logo">
        @endif
    </div>
</div>
