@extends('layouts.app')

@section('title', 'Profil Akun · AeroNova IoT')

@push('styles')
    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .profile-card {
            min-width: 0;
            padding: clamp(20px, 3vw, 29px);
        }

        .profile-card-heading {
            margin-bottom: 22px;
        }

        .profile-card-heading h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .profile-card-heading p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .identity-summary {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 23px;
        }

        .profile-avatar {
            display: grid;
            width: 66px;
            height: 66px;
            flex: 0 0 66px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.55);
            border-radius: 21px;
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.2), rgba(56, 189, 248, 0.1));
            box-shadow: 0 0 30px rgba(45, 212, 191, 0.17), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            color: #ccfbf1;
            font-size: 21px;
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .identity-name {
            overflow-wrap: anywhere;
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .identity-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 8px;
        }

        .identity-badge,
        .joined-badge {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 3px 9px;
            border: 1px solid rgba(45, 212, 191, 0.19);
            border-radius: 999px;
            background: rgba(45, 212, 191, 0.07);
            color: #99f6e4;
            font-size: 9px;
            font-weight: 500;
        }

        .joined-badge {
            border-color: rgba(148, 163, 184, 0.16);
            background: rgba(148, 163, 184, 0.05);
            color: var(--muted);
        }

        .profile-form-grid,
        .password-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .profile-field {
            display: grid;
            min-width: 0;
            gap: 7px;
        }

        .profile-field label {
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 500;
        }

        .profile-field input {
            width: 100%;
            min-height: 45px;
            padding: 0 13px;
            border: 1px solid rgba(148, 163, 184, 0.17);
            border-radius: 11px;
            outline: none;
            background: rgba(8, 15, 28, 0.55);
            color: var(--text);
            font: inherit;
            font-size: 11px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .profile-field input:focus {
            border-color: rgba(45, 212, 191, 0.65);
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.09);
        }

        .profile-field input::placeholder {
            color: #64748b;
        }

        .profile-field-error {
            margin: 0;
            color: #fb7185;
            font-size: 10px;
            line-height: 1.5;
        }

        .device-api-key-control {
            display: flex;
            gap: 9px;
        }

        .device-api-key-control input {
            flex: 1;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }

        .profile-form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
        }

        .profile-submit {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 16px;
            border: 1px solid rgba(45, 212, 191, 0.4);
            border-radius: 11px;
            background: linear-gradient(120deg, rgba(45, 212, 191, 0.17), rgba(56, 189, 248, 0.11));
            color: #ccfbf1;
            cursor: pointer;
            font: inherit;
            font-size: 10px;
            font-weight: 600;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .profile-submit:hover {
            transform: translateY(-1px);
            border-color: var(--teal);
            box-shadow: 0 0 23px rgba(45, 212, 191, 0.14);
        }

        .profile-submit svg {
            width: 16px;
            height: 16px;
        }

        .profile-success {
            margin: 0 0 17px;
            padding: 10px 12px;
            border: 1px solid rgba(52, 211, 153, 0.22);
            border-radius: 10px;
            background: rgba(52, 211, 153, 0.07);
            color: #6ee7b7;
            font-size: 10px;
        }

        .hardware-card {
            position: relative;
            overflow: hidden;
        }

        .hardware-card::after {
            position: absolute;
            top: -90px;
            right: -80px;
            width: 210px;
            height: 210px;
            border: 1px solid rgba(45, 212, 191, 0.1);
            border-radius: 50%;
            box-shadow: 0 0 0 28px rgba(45, 212, 191, 0.025), 0 0 0 58px rgba(56, 189, 248, 0.02);
            content: '';
            pointer-events: none;
        }

        .hardware-card > * {
            position: relative;
            z-index: 1;
        }

        .connection-summary {
            display: flex;
            align-items: center;
            gap: 13px;
            margin: 0 0 20px;
            padding: 15px;
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 14px;
            background: rgba(8, 15, 28, 0.38);
        }

        .connection-light {
            position: relative;
            width: 10px;
            height: 10px;
            flex: 0 0 10px;
            border-radius: 50%;
        }

        .connection-light.is-online {
            background: var(--green);
            box-shadow: 0 0 13px rgba(52, 211, 153, 0.8);
        }

        .connection-light.is-online::after {
            position: absolute;
            inset: -4px;
            border: 1px solid rgba(52, 211, 153, 0.55);
            border-radius: 50%;
            animation: pulse 1.8s ease-out infinite;
            content: '';
        }

        .connection-light.is-offline {
            background: var(--red);
            box-shadow: 0 0 13px rgba(251, 113, 133, 0.7);
        }

        .connection-copy {
            min-width: 0;
        }

        .connection-label {
            display: block;
            color: #fda4af;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
        }

        .connection-label.is-online {
            color: #6ee7b7;
        }

        .connection-description {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 9px;
            line-height: 1.6;
        }

        .hardware-details {
            display: grid;
            gap: 0;
            margin: 0;
        }

        .hardware-detail {
            display: grid;
            grid-template-columns: minmax(105px, 0.72fr) minmax(0, 1.28fr);
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(148, 163, 184, 0.09);
        }

        .hardware-detail:last-child {
            border-bottom: 0;
        }

        .hardware-detail dt {
            color: var(--soft);
            font-size: 9px;
        }

        .hardware-detail dd {
            min-width: 0;
            overflow-wrap: anywhere;
            margin: 0;
            color: #dbeafe;
            font-size: 10px;
            line-height: 1.7;
        }

        .last-seen-age {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: 9px;
        }

        .hardware-live-message {
            margin: 12px 0 0;
            color: #7dd3fc;
            font-size: 9px;
            line-height: 1.6;
        }

        .hardware-live-message.has-error {
            color: #fbbf24;
        }

        .profile-security-card {
            grid-column: 1 / -1;
        }

        .password-fields {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .password-control {
            position: relative;
        }

        .password-control input {
            padding-right: 45px;
        }

        .password-visibility {
            position: absolute;
            top: 50%;
            right: 9px;
            display: grid;
            width: 30px;
            height: 30px;
            transform: translateY(-50%);
            place-items: center;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }

        .password-visibility:hover {
            background: rgba(45, 212, 191, 0.08);
            color: var(--teal);
        }

        .password-visibility svg {
            width: 17px;
            height: 17px;
        }

        @media (max-width: 900px) {
            .password-fields {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .profile-grid,
            .profile-form-grid,
            .password-fields {
                grid-template-columns: minmax(0, 1fr);
            }

            .profile-security-card,
            .profile-form-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .profile-submit {
                width: 100%;
            }

            .hardware-detail {
                grid-template-columns: minmax(90px, 0.75fr) minmax(0, 1.25fr);
            }
        }
    </style>
@endpush

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">AeroNova Account Center</p>
            <h1 class="page-title">Profil Akun &amp; Informasi Perangkat</h1>
            <p class="page-subtitle">Kelola identitas, keamanan akun, dan pantau koneksi perangkat AeroNova Anda.</p>
        </div>
    </section>

    <section class="profile-grid" aria-label="Pengaturan profil dan informasi perangkat">
        <article class="profile-card glass-panel">
            <div class="profile-card-heading">
                <h2>Identitas &amp; Pengaturan Akun</h2>
                <p>Perbarui informasi yang digunakan pada dashboard AeroNova.</p>
            </div>

            <div class="identity-summary">
                <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
                <div>
                    <p class="identity-name">{{ $user->name }}</p>
                    <div class="identity-badges">
                        <span class="identity-badge">Team ZERO - Administrator</span>
                        <span class="joined-badge">Bergabung {{ $user->created_at->format('d/m/Y') }}</span>
                    </div>
                </div>
            </div>

            @if (session('profile_status'))
                <p class="profile-success" role="status">{{ session('profile_status') }}</p>
            @endif

            <form method="POST" action="{{ route('profile.info.update') }}">
                @csrf
                <div class="profile-form-grid">
                    <div class="profile-field">
                        <label for="profile-name">Nama Lengkap</label>
                        <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                        @error('name', 'profile')
                            <p class="profile-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="profile-email">Alamat Email (Gmail)</label>
                        <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                        @error('email', 'profile')
                            <p class="profile-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="profile-form-footer">
                    <span class="live-note">Informasi profil hanya dapat diubah oleh Anda.</span>
                    <button class="profile-submit" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7.5"/></svg>
                        Simpan Profil
                    </button>
                </div>
            </form>
        </article>

        <article
            class="profile-card glass-panel hardware-card"
            id="hardware-status-card"
            data-status-url="{{ route('sensor.latest') }}"
            data-api-key="{{ $user->device_api_key }}"
            data-is-online="{{ $isOnline ? 'true' : 'false' }}"
            data-last-seen="{{ $lastSeenAt?->toIso8601String() }}"
        >
            <div class="profile-card-heading">
                <h2>Status Perangkat Terhubung</h2>
                <p>Telemetri koneksi ESP32-S3 diperbarui otomatis.</p>
            </div>

            <div class="connection-summary" aria-live="polite">
                <span id="connection-light" class="connection-light {{ $isOnline ? 'is-online' : 'is-offline' }}" aria-hidden="true"></span>
                <div class="connection-copy">
                    <span id="connection-label" class="connection-label {{ $isOnline ? 'is-online' : '' }}">{{ $isOnline ? 'TERHUBUNG' : 'TERPUTUS' }}</span>
                    <p id="connection-description" class="connection-description">{{ $isOnline ? 'ONLINE / TERHUBUNG' : 'OFFLINE / TIDAK TERHUBUNG' }}</p>
                </div>
            </div>

            <dl class="hardware-details">
                <div class="hardware-detail">
                    <dt>Nama perangkat aktif</dt>
                    <dd id="active-device-name">{{ $device_name }}</dd>
                </div>
                <div class="hardware-detail">
                    <dt>Data terakhir diterima</dt>
                    <dd>
                        <time id="device-last-seen" @if ($lastSeenAt) datetime="{{ $lastSeenAt->toIso8601String() }}" @endif>
                            {{ $lastSeenAt?->format('d/m/Y H:i:s') ?? 'Belum ada data diterima' }}
                        </time>
                        <span class="last-seen-age" id="device-last-seen-age">{{ $lastSeenAt ? 'Memeriksa usia data...' : 'Belum pernah menerima telemetri.' }}</span>
                    </dd>
                </div>
                <div class="hardware-detail">
                    <dt>Spesifikasi hardware</dt>
                    <dd id="hardware-specification" style="color: {{ $isOnline ? '#f8fafc' : '#64748b' }};">{{ $hardware_spec }}</dd>
                </div>
                <div class="hardware-detail">
                    <dt>Modul sensor aktif</dt>
                    <dd id="active-sensor-modules" style="color: {{ $isOnline ? '#f8fafc' : '#64748b' }};">{{ $active_sensors }}</dd>
                </div>
            </dl>

            <p class="hardware-live-message" id="hardware-live-message" role="status" aria-live="polite">Memeriksa status perangkat...</p>
        </article>

        <article class="profile-card glass-panel">
            <div class="profile-card-heading">
                <h2>Koneksi Perangkat IoT (Device API Key)</h2>
                <p>Gunakan key ini pada konfigurasi ESP32 agar telemetri dan perintah terhubung ke akun Anda.</p>
            </div>

            @if (session('device_api_key_status'))
                <p class="profile-success" role="status">{{ session('device_api_key_status') }}</p>
            @endif

            <div class="profile-field">
                <label for="device-api-key">Device API Key</label>
                <div class="device-api-key-control">
                    <input id="device-api-key" type="text" value="{{ $user->device_api_key }}" readonly autocomplete="off">
                    <button class="profile-submit" type="button" id="copy-device-api-key">Salin Key</button>
                </div>
                <p class="profile-field-error" id="device-api-key-copy-status" role="status" aria-live="polite"></p>
            </div>

            <form method="POST" action="{{ route('profile.device-api-key.regenerate') }}" class="profile-form-footer">
                @csrf
                <span class="live-note">Generate ulang akan langsung menonaktifkan key sebelumnya.</span>
                <button class="profile-submit" type="submit">Generate Ulang Key</button>
            </form>
        </article>

        <article class="profile-card glass-panel profile-security-card">
            <div class="profile-card-heading">
                <h2>Keamanan &amp; Ganti Password</h2>
                <p>Gunakan password lama untuk mengonfirmasi perubahan kata sandi akun.</p>
            </div>

            @if (session('password_status'))
                <p class="profile-success" role="status">{{ session('password_status') }}</p>
            @endif

            <form method="POST" action="{{ route('profile.password.update') }}">
                @csrf
                <div class="password-fields">
                    <div class="profile-field">
                        <label for="current_password">Password Lama</label>
                        <div class="password-control">
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                            <button class="password-visibility" type="button" data-password-toggle="current_password" aria-label="Tampilkan password lama" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            </button>
                        </div>
                        @error('current_password', 'password')
                            <p class="profile-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="new_password">Password Baru</label>
                        <div class="password-control">
                            <input id="new_password" type="password" name="password" autocomplete="new-password" required>
                            <button class="password-visibility" type="button" data-password-toggle="new_password" aria-label="Tampilkan password baru" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            </button>
                        </div>
                        @error('password', 'password')
                            <p class="profile-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="password_confirmation">Konfirmasi Password Baru</label>
                        <div class="password-control">
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                            <button class="password-visibility" type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            </button>
                        </div>
                        @error('password_confirmation', 'password')
                            <p class="profile-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="profile-form-footer">
                    <span class="live-note">Password minimal 8 karakter dan harus dikonfirmasi.</span>
                    <button class="profile-submit" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6v5.3c0 4.6 3.2 7.8 7.5 9.7 4.3-1.9 7.5-5.1 7.5-9.7V6L12 3z"/><path d="m9 12 2 2 4-4"/></svg>
                        Perbarui Password
                    </button>
                </div>
            </form>
        </article>
    </section>
@endsection

@push('scripts')
    <script>
        const deviceApiKeyCopyButton = document.getElementById('copy-device-api-key');
        deviceApiKeyCopyButton?.addEventListener('click', async () => {
            const apiKeyInput = document.getElementById('device-api-key');
            const copyStatus = document.getElementById('device-api-key-copy-status');
            try {
                await navigator.clipboard.writeText(apiKeyInput.value);
                copyStatus.textContent = 'Device API Key berhasil disalin.';
            } catch (error) {
                console.error('Gagal menyalin Device API Key.', error);
                copyStatus.textContent = 'Key tidak dapat disalin otomatis. Pilih dan salin key secara manual.';
            }
        });

        (() => {
            const hardwareCard = document.getElementById('hardware-status-card');
            if (!hardwareCard) {
                return;
            }

            const connectionLight = document.getElementById('connection-light');
            const connectionLabel = document.getElementById('connection-label');
            const connectionDescription = document.getElementById('connection-description');
            const activeDeviceName = document.getElementById('active-device-name');
            const hardwareSpecification = document.getElementById('hardware-specification');
            const activeSensorModules = document.getElementById('active-sensor-modules');
            const lastSeen = document.getElementById('device-last-seen');
            const lastSeenAge = document.getElementById('device-last-seen-age');
            const liveMessage = document.getElementById('hardware-live-message');
            let lastReceivedAt = null;
            let latestStatusOnline = hardwareCard.dataset.isOnline === 'true';
            let lastReportedDeviceName = 'Air Purifier AeroNova v1';
            let lastReportedHardware = 'ESP32-S3 Dev Module (Client Mode)';
            let lastReportedSensors = 'DHT11 (Suhu & Kelembaban), HC-SR04 (Jarak Pandang), MQ-2 (Gas/Asap), Dual Relay, OLED SSD1306';

            const renderStatus = (timestamp, deviceName, hardware, sensors, statusIsOnline = latestStatusOnline) => {
                lastReceivedAt = timestamp ? new Date(timestamp) : null;
                if (lastReceivedAt && Number.isNaN(lastReceivedAt.getTime())) {
                    throw new Error('The sensor endpoint returned an invalid timestamp.');
                }
                latestStatusOnline = statusIsOnline === true;

                if (typeof deviceName === 'string' && deviceName.trim() !== '' && deviceName !== 'Belum Terdeteksi (Offline)') {
                    lastReportedDeviceName = deviceName.trim();
                }

                const ageInMilliseconds = lastReceivedAt ? Date.now() - lastReceivedAt.getTime() : Number.POSITIVE_INFINITY;
                const isOnline = latestStatusOnline && ageInMilliseconds >= 0 && ageInMilliseconds <= 10000;
                connectionLight.classList.toggle('is-online', isOnline);
                connectionLight.classList.toggle('is-offline', !isOnline);
                connectionLabel.classList.toggle('is-online', isOnline);
                connectionLabel.textContent = isOnline ? 'TERHUBUNG' : 'TERPUTUS';
                connectionDescription.textContent = isOnline ? 'ONLINE / TERHUBUNG' : 'OFFLINE / TIDAK TERHUBUNG';
                activeDeviceName.textContent = isOnline ? lastReportedDeviceName : 'Belum Terdeteksi (Offline)';
                if (isOnline) {
                    if (typeof hardware === 'string' && hardware.trim() !== '') {
                        lastReportedHardware = hardware;
                    }
                    if (typeof sensors === 'string' && sensors.trim() !== '') {
                        lastReportedSensors = sensors;
                    }

                    hardwareSpecification.textContent = lastReportedHardware;
                    activeSensorModules.textContent = lastReportedSensors;
                    hardwareSpecification.style.color = '#f8fafc';
                    activeSensorModules.style.color = '#f8fafc';
                } else {
                    hardwareSpecification.textContent = 'Tidak terbaca (Menunggu perangkat terhubung)';
                    activeSensorModules.textContent = 'Tidak terbaca (Menunggu perangkat terhubung)';
                    hardwareSpecification.style.color = '#64748b';
                    activeSensorModules.style.color = '#64748b';
                }

                if (!lastReceivedAt) {
                    lastSeen.textContent = 'Belum ada data diterima';
                    lastSeen.removeAttribute('datetime');
                    lastSeenAge.textContent = 'Belum pernah menerima telemetri.';

                    return;
                }

                lastSeen.dateTime = lastReceivedAt.toISOString();
                lastSeen.textContent = new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }).format(lastReceivedAt);

                const ageInSeconds = Math.max(0, Math.floor(ageInMilliseconds / 1000));
                if (ageInSeconds < 60) {
                    lastSeenAge.textContent = `${ageInSeconds} detik yang lalu`;
                } else {
                    lastSeenAge.textContent = `${Math.floor(ageInSeconds / 60)} menit yang lalu`;
                }
            };

            const refreshStatus = async () => {
                try {
                    const response = await fetch(hardwareCard.dataset.statusUrl, {
                        headers: {
                            Accept: 'application/json',
                            'X-API-KEY': hardwareCard.dataset.apiKey,
                        },
                        cache: 'no-store',
                    });
                    if (!response.ok) {
                        throw new Error(`Sensor status request returned ${response.status}.`);
                    }

                    const result = await response.json();
                    renderStatus(
                        result.latest?.created_at ?? null,
                        result.device_name ?? null,
                        result.hardware_spec ?? null,
                        result.active_sensors ?? null,
                        result.is_online === true,
                    );
                    liveMessage.textContent = 'Status perangkat diperbarui otomatis.';
                    liveMessage.classList.remove('has-error');
                } catch (error) {
                    console.error('Gagal memperbarui status perangkat AeroNova.', error);
                    liveMessage.textContent = 'Pemeriksaan real-time gagal. Status terakhir yang diterima tetap ditampilkan.';
                    liveMessage.classList.add('has-error');
                } finally {
                    window.setTimeout(refreshStatus, 5000);
                }
            };

            renderStatus(
                hardwareCard.dataset.lastSeen || null,
                activeDeviceName.textContent,
                hardwareSpecification.textContent,
                activeSensorModules.textContent,
                latestStatusOnline,
            );
            window.setInterval(() => {
                if (lastReceivedAt) {
                    renderStatus(lastReceivedAt.toISOString(), lastReportedDeviceName);
                }
            }, 1000);
            refreshStatus();

            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const passwordInput = document.getElementById(button.dataset.passwordToggle);
                    const shouldShowPassword = passwordInput.type === 'password';

                    passwordInput.type = shouldShowPassword ? 'text' : 'password';
                    button.setAttribute('aria-pressed', String(shouldShowPassword));
                    button.setAttribute(
                        'aria-label',
                        shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password',
                    );
                });
            });
        })();
    </script>
@endpush
