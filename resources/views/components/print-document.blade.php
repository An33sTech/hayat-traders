@props(['title', 'reference', 'backUrl' => null, 'backLabel' => 'Back to Record', 'compact' => false])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} {{ $reference }} | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">
    @include('layouts.print-document-styles', ['compactPrint' => $compact])
</head>
<body class="document-preview-page">
    <header class="screen-toolbar">
        <strong>{{ $title }} &middot; {{ $reference }}</strong>
        <div class="print-toolbar-actions">
            @if ($backUrl)
                <a href="{{ $backUrl }}" class="btn-back">&larr; {{ $backLabel }}</a>
            @endif
            <button type="button" class="btn-print" data-csp-print>Print</button>
        </div>
    </header>

    <x-print-preview :width="$compact ? '148mm' : '210mm'">
        <main @class(['print-sheet', 'print-sheet-compact' => $compact])>
            @include('layouts.print-document-brand', [
                'printLogoUrl' => $businessSettings['logo_invoice_url'] ?? asset('assets/branding/logo-invoice.png'),
                'printSubtitle' => $businessSettings['business_subtitle'] ?? null,
            ])
            <div class="doc-title-bar">
                <h2 class="doc-title">{{ $title }}</h2>
                {{ $status ?? '' }}
            </div>
            {{ $slot }}
            <div class="signatures-area">
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-title">Signature</div>
                </div>
            </div>
        </main>
    </x-print-preview>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.querySelector('[data-csp-print]').addEventListener('click', () => window.print());
    </script>
</body>
</html>
