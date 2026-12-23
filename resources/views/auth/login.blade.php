<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sign in &middot; {{ config('app.name', 'IT Support System') }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-page">
<div class="login-wrap">

    {{-- ===== Left: help desk panel ===== --}}
    <aside class="login-brand">
        <div>
            <div class="brand-logo"><i class="bi bi-headset"></i></div>

            <h1 class="brand-title">{{ config('app.name', 'IT Support System') }}</h1>
            <p class="brand-text">
                Problem with a computer, printer, network or account? Look for an answer below,
                or contact the help desk. You can sign in to raise a ticket.
            </p>

            @if (filled($helpDesk['help_announcement'] ?? null))
                <div class="announcement">
                    <i class="bi bi-megaphone-fill"></i>
                    <div>{{ $helpDesk['help_announcement'] }}</div>
                </div>
            @endif

            @php
                $contacts = array_filter([
                    ['bi-telephone', 'Phone', $helpDesk['help_phone'] ?? null, false],
                    ['bi-envelope', 'Email', $helpDesk['help_email'] ?? null, true],
                    ['bi-clock', 'Working hours', $helpDesk['help_hours'] ?? null, false],
                    ['bi-geo-alt', 'Location', $helpDesk['help_location'] ?? null, false],
                ], fn ($c) => filled($c[2]));
            @endphp

            @if (count($contacts))
                <div class="contact-grid">
                    @foreach ($contacts as [$icon, $label, $value, $isEmail])
                        <div class="contact-card">
                            <i class="bi {{ $icon }}"></i>
                            <div>
                                <small>{{ $label }}</small>
                                @if ($isEmail)
                                    <strong><a href="mailto:{{ $value }}">{{ $value }}</a></strong>
                                @else
                                    <strong>{{ $value }}</strong>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <h2 class="section-title"><i class="bi bi-journal-text me-1"></i>Quick help</h2>

            <form method="GET" action="{{ route('help.index') }}" class="help-search">
                <input type="text" name="search" class="form-control" placeholder="Search the help articles" maxlength="100">
                <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
            </form>

            <ul class="article-links">
                @forelse ($helpArticles as $article)
                    <li>
                        <a href="{{ route('help.show', $article) }}">
                            <i class="bi bi-lightbulb"></i>{{ \Illuminate\Support\Str::limit($article->title, 60) }}
                        </a>
                    </li>
                @empty
                    <li class="opacity-75">No help articles yet.</li>
                @endforelse
            </ul>

            @if ($helpArticles->isNotEmpty())
                <a href="{{ route('help.index') }}" class="all-articles">See all articles &rarr;</a>
            @endif
        </div>

        <div class="brand-footer">&copy; {{ now()->year }} {{ config('app.name', 'IT Support System') }}</div>
    </aside>

    {{-- ===== Right: sign-in form ===== --}}
    <main class="login-panel">
        <div class="login-card">

            <div class="mobile-brand">
                <div class="brand-logo"><i class="bi bi-headset"></i></div>
                <span>{{ config('app.name', 'IT Support System') }}</span>
            </div>

            <h2>Welcome back</h2>
            <p class="subtitle">Sign in to your account to continue.</p>

            @if (session('status'))
                <div class="alert alert-success py-2">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-start py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="you@company.com"
                               autocomplete="email" required @unless ($errors->any()) autofocus @endunless>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group has-toggle">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input id="password" type="password" name="password"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="Enter your password"
                               autocomplete="current-password" required @if ($errors->any()) autofocus @endif>
                        <button type="button" class="btn btn-toggle" id="togglePassword"
                                aria-label="Show or hide password" tabindex="-1">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember"
                           {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">Keep me signed in</label>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-login" id="loginButton">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="loginSpinner" aria-hidden="true"></span>
                        <span id="loginText">Sign in</span>
                    </button>
                </div>
            </form>

            <div class="login-note">
                <i class="bi bi-info-circle me-1"></i>
                Accounts are created by your administrator. If you cannot sign in, please contact the help desk.
            </div>

            {{-- Visitors without an account can raise a ticket from here --}}
            <div class="text-center mt-3">
                <span>Need IT assistance?</span>
                <a href="#" id="raiseTicketLink" data-bs-toggle="modal" data-bs-target="#guestTicketModal"
                   class="fw-semibold">Raise a Ticket</a>
                <div class="small text-muted mt-1">Clicking Raise a Ticket opens the guest requester form.</div>
            </div>
        </div>
    </main>
</div>

{{-- The guest "Raise a Ticket" pop-up --}}
@include('partials.guest-ticket-modal')

<script>
document.addEventListener('DOMContentLoaded', function () {
    var password = document.getElementById('password');
    var toggle = document.getElementById('togglePassword');
    var icon = document.getElementById('toggleIcon');
    var form = document.getElementById('loginForm');
    var button = document.getElementById('loginButton');
    var spinner = document.getElementById('loginSpinner');
    var text = document.getElementById('loginText');

    // Show or hide the password.
    toggle.addEventListener('click', function () {
        var show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        password.focus();
    });

    // Stop double clicks and show that something is happening.
    form.addEventListener('submit', function () {
        button.disabled = true;
        spinner.classList.remove('d-none');
        text.textContent = 'Signing in...';
    });

    // If the user comes back with the browser Back button, reset the button.
    window.addEventListener('pageshow', function () {
        button.disabled = false;
        spinner.classList.add('d-none');
        text.textContent = 'Sign in';
    });
});
</script>
</body>
</html>