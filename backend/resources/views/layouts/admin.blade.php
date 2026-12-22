<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — AstroConnect Admin</title>

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Vite: Bootstrap 5 + app SCSS --}}
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    @stack('styles')
</head>
<body>

<div class="admin-wrapper">

    {{-- ===================== SIDEBAR ===================== --}}
    <aside class="sidebar" id="adminSidebar">

        <div class="sidebar__brand">
            <a href="{{ route('admin.dashboard') }}" class="brand-logo">
                <i class="bi bi-stars"></i>
                Astro<span>Connect</span>
            </a>
        </div>

        <nav class="sidebar__nav">

            <div class="sidebar__section-title">Main</div>

            <a href="{{ route('admin.dashboard') }}"
               class="sidebar__link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i>
                Dashboard
            </a>

            <div class="sidebar__section-title">Management</div>

            <a href="{{ route('admin.astrologers.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.astrologers*') ? 'active' : '' }}">
                <i class="bi bi-person-badge-fill"></i>
                Astrologers
            </a>

            <a href="{{ route('admin.users.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i>
                Users
            </a>

            <a href="{{ route('admin.consultations.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.consultations*') ? 'active' : '' }}">
                <i class="bi bi-chat-dots-fill"></i>
                Consultations
            </a>

            <div class="sidebar__section-title">Finance</div>

            <a href="{{ route('admin.payments.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.payments*') ? 'active' : '' }}">
                <i class="bi bi-credit-card-fill"></i>
                Payments
            </a>

            <a href="{{ route('admin.wallet.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.wallet*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i>
                Wallet Recharges
            </a>

            <div class="sidebar__section-title">System</div>

            <a href="{{ route('admin.settings.index') }}"
               class="sidebar__link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                <i class="bi bi-gear-fill"></i>
                Settings
            </a>

        </nav>

        <div class="sidebar__footer">
            &copy; {{ date('Y') }} AstroConnect
        </div>

    </aside>

    {{-- ===================== MAIN ===================== --}}
    <div class="admin-main">

        {{-- Top Navbar --}}
        <header class="admin-topbar">
            <h1 class="admin-topbar__title">@yield('page-title', 'Dashboard')</h1>

            <div class="admin-topbar__actions">
                {{-- Notifications --}}
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-light btn-sm position-relative"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Notifications">
                        <i class="bi bi-bell"></i>
                        @if (($adminNotifications ?? collect())->isNotEmpty())
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                {{ $adminNotifications->count() }}
                            </span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm p-0 notification-dropdown">
                        <li class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between bg-light">
                            <span class="fw-bold small">Notifications</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill">
                                {{ ($adminNotifications ?? collect())->count() }}
                            </span>
                        </li>
                        @forelse ($adminNotifications ?? [] as $item)
                            <li>
                                <a class="dropdown-item py-2 border-bottom d-flex align-items-start gap-2 text-wrap"
                                   href="{{ $item['url'] }}">
                                    <i class="bi {{ $item['icon'] }} mt-1"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold small">{{ $item['title'] }}</div>
                                        <div class="text-muted notification-item__sub">{{ $item['sub'] }}</div>
                                        <div class="text-muted notification-item__sub">{{ $item['time'] }}</div>
                                    </div>
                                </a>
                            </li>
                        @empty
                            <li class="px-3 py-4 text-center text-muted small">
                                <i class="bi bi-bell-slash d-block fs-5 mb-1"></i>
                                No new notifications
                            </li>
                        @endforelse
                        <li class="p-2 text-center bg-light">
                            <a href="{{ route('admin.consultations.index') }}" class="small fw-semibold text-decoration-none">
                                View All Activity
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Admin user dropdown --}}
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2"
                            type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5"></i>
                        <span>{{ Auth::user()->name ?? 'Admin' }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="admin-content">

            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')

        </main>

    </div>{{-- /.admin-main --}}

</div>{{-- /.admin-wrapper --}}

@stack('scripts')
</body>
</html>

