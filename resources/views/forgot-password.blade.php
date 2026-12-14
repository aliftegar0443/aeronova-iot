@extends('layouts.auth')

@section('title', 'Reset Password · AeroNova IoT')

@section('auth-content')
    <div class="secure-mark" aria-hidden="true">
        <x-aeronova-logo />
    </div>

    <p class="form-kicker">Local recovery access</p>
    <h2 class="login-title">Atur Password Baru</h2>
    <p class="login-subtitle">Masukkan email akun dan password baru untuk memulihkan akses AeroNova.</p>

    <div class="local-reset-note" role="note">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v5m0-8h.01"/>
        </svg>
        <span>Reset password langsung hanya tersedia di lingkungan lokal.</span>
    </div>

    @if ($errors->any())
        <div class="error-message" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 8v4m0 4h.01"/>
            </svg>
            <ul class="error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" data-auth-form data-loading-text="MENYIMPAN PASSWORD...">
        @csrf

        <div class="field">
            <label class="field-label" for="email">Email Terdaftar</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="m3 7 9 6 9-6"/>
                </svg>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="nama@contoh.com"
                    autocomplete="email"
                    required
                >
            </div>
        </div>

        <div class="field">
            <label class="field-label" for="password">Password Baru (minimal 8 karakter)</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
                </svg>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan password baru"
                    autocomplete="new-password"
                    required
                    minlength="8"
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-password-toggle="password"
                    aria-label="Tampilkan password baru"
                    aria-pressed="false"
                    title="Tampilkan password baru"
                >
                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/>
                        <circle cx="12" cy="12" r="2.5"/>
                    </svg>
                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.3C3.9 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 1.9-.2 2.7-.5"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="field">
            <label class="field-label" for="password_confirmation">Konfirmasi Password Baru</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
                </svg>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Ulangi password baru"
                    autocomplete="new-password"
                    required
                    minlength="8"
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-password-toggle="password_confirmation"
                    aria-label="Tampilkan konfirmasi password"
                    aria-pressed="false"
                    title="Tampilkan konfirmasi password"
                >
                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/>
                        <circle cx="12" cy="12" r="2.5"/>
                    </svg>
                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3 3.5M6.2 6.3C3.9 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 1.9-.2 2.7-.5"/>
                    </svg>
                </button>
            </div>
        </div>

        <button class="submit-button" type="submit" data-submit-button>
            <span>SIMPAN PASSWORD BARU</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </button>
    </form>

    <nav class="auth-links" aria-label="Navigasi akun">
        <div class="auth-link-primary">
            <a href="{{ route('login') }}">Kembali ke Halaman Login</a>
        </div>
    </nav>
@endsection
