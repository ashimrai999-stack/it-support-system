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

    {{-- ===== Left: brand panel ===== --}}
    <aside class="login-brand">
        <div>
            <div class="brand-logo"><i class="bi bi-headset"></i></div>

            <h1 class="brand-title">{{ config('app.name', 'IT Support System') }}</h1>
            <p class="brand-text">
                One place to report IT problems, follow their progress and get them solved quickly.
            </p>

            <ul class="feature-list">
                <li>
                    <div class="feature-icon"><i class="bi bi-ticket-perforated"></i></div>
                    <div>
                        <strong>Raise a ticket in seconds</strong>
                        <span>Describe the problem, pick your branch and leave a number to be called on.</span>
                    </div>
                </li>
                <li>
                    <div class="feature-icon"><i class="bi bi-bell"></i></div>
                    <div>
                        <strong>Stay informed</strong>
                        <span>Get notified when your ticket is assigned, worked on and closed.</span>
                    </div>
                </li>
                <li>
                    <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                    <div>
                        <strong>Secure and tracked</strong>
                        <span>Every action is recorded, and access depends on your role.</span>
                    </div>
                </li>
            </ul>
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
                Accounts are created by your administrator. If you cannot sign in, please contact the IT administrator.
            </div>
        </div>
    </main>
</div>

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