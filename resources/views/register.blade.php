@extends('layouts.auth')

@section('title', 'Daftar Akun · AeroNova IoT')

@section('auth-content')
    <nav class="auth-home-nav" aria-label="Navigasi utama">
        <a class="auth-home-link" href="{{ url('/') }}">← Kembali ke Halaman Utama</a>
    </nav>

    <a class="auth-home-brand" href="{{ url('/') }}" aria-label="AeroNova, kembali ke halaman utama">
        <span class="secure-mark" aria-hidden="true">
            <x-aeronova-logo />
        </span>
        <span class="auth-home-brand-name">AeroNova</span>
    </a>

    <p class="form-kicker">Create your access</p>
    <h2 class="login-title">Buat Akun Baru</h2>
    <p class="login-subtitle">Daftarkan akun untuk mengakses sistem kontrol AeroNova.</p>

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

    <form method="POST" action="{{ route('register.store') }}" data-auth-form data-loading-text="MEMBUAT AKUN...">
        @csrf

        <div class="field">
            <label class="field-label" for="name">Nama Lengkap</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>
                </svg>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Nama Anda"
                    autocomplete="name"
                    required
                    maxlength="255"
                >
            </div>
            @error('name')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label class="field-label" for="email">Email</label>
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
                    maxlength="255"
                >
            </div>
            @error('email')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label class="field-label" for="password">Password (minimal 8 karakter)</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
                </svg>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Buat password"
                    autocomplete="new-password"
                    required
                    minlength="8"
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-password-toggle="password"
                    aria-label="Tampilkan password"
                    aria-pressed="false"
                    title="Tampilkan password"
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
            @error('password')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label class="field-label" for="password_confirmation">Konfirmasi Password</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
                </svg>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Ulangi password"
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
            <span>DAFTAR AKUN BARU</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </button>
    </form>

    <nav class="auth-links" aria-label="Navigasi akun">
        <div class="auth-link-primary">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </div>
    </nav>
@endsection
