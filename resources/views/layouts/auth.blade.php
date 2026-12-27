<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">
    <link rel="shortcut icon" href="{{ $businessSettings['logo_favicon_url'] ?? asset('favicon.ico') }}">
    <link rel="apple-touch-icon"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <main class="auth-shell">
        @yield('content')
    </main>
    @stack('scripts')
</body>

</html>