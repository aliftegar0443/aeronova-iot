@extends('layouts.auth')

@section('title', 'AeroNova Access')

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

    <p class="form-kicker">Secure access portal</p>
    <h2 class="login-title">AeroNova Access</h2>
    <p class="login-subtitle">Masuk untuk membuka pusat kendali kualitas udara dan perangkat IoT Anda.</p>

    @if (session('status'))
        <div class="success-message" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 2.5 2.5L16 9"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="error-message" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 8v4m0 4h.01"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-auth-form data-loading-text="MEMVERIFIKASI AKSES...">
        @csrf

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
                    autocomplete="username"
                    required
                >
            </div>
        </div>

        <div class="field">
            <label class="field-label" for="password">Password</label>
            <div class="input-shell">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
                </svg>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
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
        </div>

        <button class="submit-button" type="submit" data-submit-button>
            <span>MASUK KE DASHBOARD</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </button>
    </form>

    <nav class="auth-links" aria-label="Opsi akun">
        @if (app()->environment(['local', 'testing']))
            <div class="auth-link-primary">
                <a href="{{ route('password.request') }}">Lupa Password?</a>
            </div>
        @endif
        <div class="auth-link-secondary">
            Belum punya akun? <a href="{{ route('register') }}">Daftar Sekarang</a>
        </div>
    </nav>

    <script>
        try {
            sessionStorage.removeItem('aeronova_chat_history');
        } catch (error) {
            console.warn('Riwayat chat AeroNova tidak dapat dihapus pada halaman login.', error);
        }
    </script>
@endsection
