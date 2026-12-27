<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">
    <link rel="shortcut icon" href="{{ $businessSettings['logo_favicon_url'] ?? asset('favicon.ico') }}">
    <link rel="apple-touch-icon"
        href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/apple-touch-icon.png') }}">

    {{-- High Performance Typography --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body>
    <a class="skip-to-content visually-hidden-focusable" href="#main-content">Skip to main content</a>
    <div class="app-shell">
        @include('layouts.sidebar')

        <div class="main-wrap">
            <header class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn btn-sm btn-light border d-lg-none mobile-menu-toggle"
                        data-sidebar-open aria-controls="appSidebar" aria-label="Open menu" aria-expanded="false">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                    </button>
                    <button type="button"
                        class="btn btn-sm btn-light border d-none d-lg-inline-flex sidebar-desktop-toggle"
                        data-sidebar-toggle aria-controls="appSidebar" aria-expanded="true"
                        aria-label="Collapse sidebar" title="Collapse sidebar">
                        <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                    </button>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 1.02rem; letter-spacing: -0.01em;">
                            @yield('page_heading', 'Dashboard')
                        </div>
                        <div class="topbar-date">
                            <i class="bi bi-calendar3"></i>
                            <span>{{ now()->format('l, d F Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="topbar-account btn btn-light border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2"
                        data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ auth()->user()->name }}, account menu">
                        <span
                            class="rounded-circle bg-dark text-white d-inline-grid align-items-center justify-content-center fw-bold flex-shrink-0"
                            style="width:32px;height:32px;font-size:0.85rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="topbar-account-copy d-none d-sm-inline text-start me-1">
                            <span class="d-block fw-semibold" style="line-height:1.1">{{ auth()->user()->name }}</span>
                            <small class="text-secondary d-block"
                                style="font-size:0.75rem;">{{ '@' . auth()->user()->username }}</small>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="{{ route('password.change') }}"><i
                                    class="bi bi-key me-2"></i>Change Password</a></li>
                        <li><a class="dropdown-item" href="{{ route('security.two-factor') }}"><i
                                    class="bi bi-shield-lock me-2"></i>Security & 2FA</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item text-danger"><i
                                        class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main class="page-content" id="main-content" tabindex="-1">
                {{-- Unified Feedback Alerts --}}
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill fs-5 me-1 text-success"></i>
                        <div class="flex-grow-1 pt-1">{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-x-circle-fill fs-5 me-1 text-danger"></i>
                        <div class="flex-grow-1 pt-1">{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5 me-1 text-warning"></i>
                        <div class="flex-grow-1 pt-1">{{ session('warning') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('info'))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="bi bi-info-circle-fill fs-5 me-1 text-info"></i>
                        <div class="flex-grow-1 pt-1">{{ session('info') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-octagon-fill fs-5 me-1 text-danger"></i>
                        <div class="flex-grow-1 pt-1">
                            <strong>Please review the following errors:</strong>
                            <ul class="mb-0 mt-2 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>

</html>
