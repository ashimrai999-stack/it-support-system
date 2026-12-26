<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'IT Support System') }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
@php
    // [label, route name, route patterns that mark it active, icon]
    $links = [];

    if (auth()->check()) {
        if (auth()->user()->isAdmin()) {
            $links = [
                ['Dashboard', 'admin.dashboard', ['admin.dashboard'], 'bi-speedometer2'],
                ['Tickets', 'tickets.index', ['tickets.*'], 'bi-ticket-perforated'],
                ['Reports', 'admin.reports.index', ['admin.reports.*'], 'bi-bar-chart-line'],
                ['Users', 'admin.users.index', ['admin.users.*'], 'bi-people'],
                ['Branches', 'admin.branches.index', ['admin.branches.*'], 'bi-building'],
                ['Categories', 'admin.categories.index', ['admin.categories.*'], 'bi-tags'],
                ['Help Desk', 'admin.articles.index', ['admin.articles.*', 'admin.help-settings.*', 'help.*'], 'bi-life-preserver'],
                ['Audit Log', 'admin.audit-logs.index', ['admin.audit-logs.*'], 'bi-shield-check'],
                ['SLA', 'admin.sla.edit', ['admin.sla.*'], 'bi-stopwatch'],


            ];
        } elseif (auth()->user()->isTechnician()) {
            $links = [
                ['Dashboard', 'technician.dashboard', ['technician.dashboard'], 'bi-speedometer2'],
                ['Tickets', 'tickets.index', ['tickets.*'], 'bi-ticket-perforated'],
                ['Help Desk', 'help.index', ['help.*'], 'bi-life-preserver'],
            ];
        } else {
            $links = [
                ['Dashboard', 'requester.dashboard', ['requester.dashboard'], 'bi-speedometer2'],
                ['My Tickets', 'tickets.index', ['tickets.index', 'tickets.show'], 'bi-ticket-perforated'],
                ['New Ticket', 'tickets.create', ['tickets.create'], 'bi-plus-circle'],
                ['Help Desk', 'help.index', ['help.*'], 'bi-life-preserver'],
            ];
        }
    }
@endphp

<div id="app" class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark app-navbar shadow-sm">
        <div class="container-xxl">
            <a class="navbar-brand fw-semibold" href="{{ url('/') }}">
                <i class="bi bi-headset me-1"></i> {{ config('app.name', 'IT Support System') }}
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    @foreach ($links as [$label, $route, $patterns, $icon])
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}"
                               href="{{ route($route) }}">
                                <i class="bi {{ $icon }} me-1"></i>{{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center">
                    @guest
                        @if (Route::has('login'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                        @endif
                    @else
                        @include('partials.notification-bell')

                        <li class="nav-item dropdown">
                            <a id="userDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                               data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
                                <span class="badge bg-light text-dark ms-1">{{ Auth::user()->role->label() }}</span>
                            </a>

                            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <span class="dropdown-item-text small text-muted">
                                    <i class="bi bi-building me-1"></i>{{ Auth::user()->branch?->name ?? 'No branch assigned' }}
                                </span>
                                <div class="dropdown-divider"></div>

                                <a class="dropdown-item" href="{{ route('account.password.edit') }}">
                                    <i class="bi bi-key me-1"></i> Change password
                                </a>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="py-4 flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="app-footer">
        {{ config('app.name', 'IT Support System') }} &middot; {{ now()->year }}
    </footer>
</div>

@stack('scripts')
</body>
</html>