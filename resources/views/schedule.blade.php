@extends('layouts.app')

@section('title', 'Penjadwalan Otomatis · AeroNova IoT')

@push('styles')
    <style>
        .schedule-page {
            display: grid;
            gap: 20px;
        }

        .schedule-success {
            padding: 13px 16px;
            border: 1px solid rgba(52, 211, 153, 0.22);
            border-radius: 13px;
            background: rgba(16, 185, 129, 0.08);
            color: #a7f3d0;
            font-size: 11px;
        }

        .smart-schedule-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 19px 22px;
            border-color: rgba(56, 189, 248, 0.22);
            background:
                radial-gradient(circle at 90% 15%, rgba(56, 189, 248, 0.13), transparent 34%),
                linear-gradient(145deg, rgba(17, 24, 39, 0.94), rgba(15, 23, 42, 0.78));
        }

        .smart-schedule-banner h2 {
            margin: 0;
            font-size: 14px;
        }

        .smart-schedule-banner p {
            margin: 6px 0 0;
            color: #94a3b8;
            font-size: 10px;
            line-height: 1.7;
        }

        .smart-schedule-banner .smart-schedule-window {
            color: #bae6fd;
            font-size: 14px;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }

        .smart-schedule-apply {
            min-height: 42px;
            flex: 0 0 auto;
            padding: 0 15px;
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 11px;
            background: rgba(56, 189, 248, 0.12);
            color: #bae6fd;
            cursor: pointer;
            font: inherit;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .smart-schedule-apply:hover:not(:disabled) {
            background: rgba(56, 189, 248, 0.2);
        }

        .smart-schedule-apply:disabled {
            cursor: wait;
            opacity: 0.55;
        }

        .smart-schedule-feedback {
            color: #99f6e4 !important;
        }

        .schedule-top-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(310px, 0.85fr);
            gap: 18px;
        }

        .schedule-panel {
            min-width: 0;
            padding: clamp(20px, 3vw, 29px);
        }

        .schedule-panel-heading {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 20px;
        }

        .schedule-panel-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.2);
            border-radius: 14px;
            background: rgba(45, 212, 191, 0.08);
            color: var(--teal);
        }

        .schedule-panel-icon svg {
            width: 21px;
            height: 21px;
        }

        .schedule-panel-heading h2 {
            margin: 1px 0 5px;
            font-size: 15px;
            font-weight: 600;
        }

        .schedule-panel-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        .schedule-form {
            display: grid;
            gap: 14px;
        }

        .schedule-form-row {
            display: grid;
            grid-template-columns: minmax(130px, 0.8fr) minmax(150px, 1fr);
            gap: 13px;
        }

        .schedule-field {
            display: grid;
            min-width: 0;
            align-content: start;
            gap: 7px;
        }

        .schedule-field label {
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 500;
        }

        .schedule-input,
        .schedule-select {
            width: 100%;
            min-height: 45px;
            padding: 0 12px;
            border: 1px solid rgba(148, 163, 184, 0.15);
            border-radius: 11px;
            outline: none;
            background: rgba(8, 15, 28, 0.72);
            color: #f8fafc;
            color-scheme: dark;
            font: inherit;
            font-size: 11px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .schedule-input[type="time"] {
            min-height: 58px;
            font-size: 23px;
            font-variant-numeric: tabular-nums;
        }

        .schedule-input:focus,
        .schedule-select:focus {
            border-color: rgba(45, 212, 191, 0.6);
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.08);
        }

        .schedule-input::placeholder {
            color: #64748b;
        }

        .schedule-action-select {
            border-color: rgba(45, 212, 191, 0.25);
        }

        .schedule-action-select option[value="ON"] {
            color: #34d399;
        }

        .schedule-action-select option[value="OFF"] {
            color: #fb7185;
        }

        .schedule-field-error {
            margin: 0;
            color: #fb7185;
            font-size: 9px;
        }

        .schedule-add-button {
            display: inline-flex;
            min-height: 47px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 17px;
            border: 1px solid rgba(45, 212, 191, 0.25);
            border-radius: 12px;
            background: linear-gradient(135deg, #2dd4bf, #14b8a6);
            color: #042f2e;
            cursor: pointer;
            font: inherit;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.06em;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .schedule-add-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 22px rgba(45, 212, 191, 0.2);
        }

        .schedule-add-button:disabled,
        .schedule-add-button:disabled:hover {
            transform: none;
            box-shadow: none;
            cursor: not-allowed;
            opacity: 0.45;
        }

        .schedule-add-button:focus-visible,
        .schedule-action-button:focus-visible,
        .schedule-delete-button:focus-visible,
        .schedule-clear-button:focus-visible {
            outline: 2px solid #99f6e4;
            outline-offset: 3px;
        }

        .schedule-clock-panel {
            position: relative;
            display: flex;
            min-height: 100%;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background:
                radial-gradient(circle at 90% 10%, rgba(56, 189, 248, 0.13), transparent 34%),
                linear-gradient(145deg, rgba(17, 24, 39, 0.94), rgba(15, 23, 42, 0.8));
        }

        .schedule-clock-panel::after {
            position: absolute;
            right: -78px;
            bottom: -132px;
            width: 270px;
            height: 270px;
            border: 1px solid rgba(45, 212, 191, 0.11);
            border-radius: 50%;
            box-shadow: 0 0 0 32px rgba(45, 212, 191, 0.025), 0 0 0 66px rgba(56, 189, 248, 0.02);
            content: '';
            pointer-events: none;
        }

        .schedule-clock-content,
        .schedule-sync-card {
            position: relative;
            z-index: 1;
        }

        .schedule-clock-label {
            margin: 0 0 8px;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .schedule-clock {
            color: #e2e8f0;
            font-size: clamp(30px, 4vw, 39px);
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        .schedule-clock-zone {
            margin: 5px 0 0;
            color: var(--teal);
            font-size: 9px;
        }

        .schedule-active-count {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin: 21px 0;
        }

        .schedule-active-count strong {
            color: #99f6e4;
            font-size: 30px;
            font-weight: 600;
            line-height: 1;
        }

        .schedule-active-count span {
            color: var(--muted);
            font-size: 10px;
        }

        .schedule-sync-card {
            display: flex;
            gap: 10px;
            padding: 12px;
            border: 1px solid rgba(45, 212, 191, 0.14);
            border-radius: 12px;
            background: rgba(45, 212, 191, 0.045);
        }

        .schedule-sync-dot {
            width: 7px;
            height: 7px;
            flex: 0 0 7px;
            margin-top: 4px;
            border-radius: 50%;
            background: var(--teal);
            box-shadow: 0 0 10px rgba(45, 212, 191, 0.7);
        }

        .schedule-sync-card p {
            margin: 0;
            color: #a7b3c5;
            font-size: 9px;
            line-height: 1.7;
        }

        .schedule-sync-card code {
            color: #99f6e4;
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        }

        .schedule-list-panel {
            padding: clamp(18px, 3vw, 27px);
        }

        .schedule-list-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 17px;
        }

        .schedule-list-title {
            display: flex;
            align-items: baseline;
            gap: 10px;
        }

        .schedule-list-title h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
        }

        .schedule-list-title span {
            color: var(--soft);
            font-size: 9px;
        }

        .schedule-clear-button {
            min-height: 35px;
            padding: 0 12px;
            border: 1px solid rgba(251, 113, 133, 0.22);
            border-radius: 10px;
            background: rgba(251, 113, 133, 0.07);
            color: #fda4af;
            cursor: pointer;
            font: inherit;
            font-size: 9px;
            font-weight: 600;
        }

        .schedule-clear-button:hover,
        .schedule-delete-button:hover {
            background: rgba(251, 113, 133, 0.15);
        }

        .schedule-list {
            display: grid;
            gap: 9px;
        }

        .schedule-item {
            display: grid;
            grid-template-columns: minmax(100px, 0.28fr) minmax(180px, 1fr) auto;
            align-items: center;
            gap: 16px;
            padding: 14px 15px;
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 14px;
            background: linear-gradient(110deg, rgba(15, 23, 42, 0.74), rgba(17, 24, 39, 0.52));
            transition: border-color 0.2s ease, background 0.2s ease;
        }

        .schedule-item:hover {
            border-color: rgba(45, 212, 191, 0.18);
            background: rgba(17, 24, 39, 0.84);
        }

        .schedule-item-time {
            color: #f1f5f9;
            font-size: clamp(22px, 3vw, 29px);
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            letter-spacing: -0.035em;
            white-space: nowrap;
        }

        .schedule-item-time small {
            margin-left: 3px;
            color: var(--soft);
            font-size: 8px;
            font-weight: 500;
            letter-spacing: 0.08em;
        }

        .schedule-item-info {
            display: grid;
            min-width: 0;
            gap: 6px;
        }

        .schedule-item-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .schedule-action-badge,
        .schedule-enabled-badge {
            display: inline-flex;
            min-height: 22px;
            align-items: center;
            padding: 3px 8px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .schedule-action-badge.on {
            border-color: rgba(52, 211, 153, 0.18);
            background: rgba(52, 211, 153, 0.08);
            color: #6ee7b7;
        }

        .schedule-action-badge.off {
            border-color: rgba(251, 113, 133, 0.18);
            background: rgba(251, 113, 133, 0.08);
            color: #fda4af;
        }

        .schedule-enabled-badge {
            border-color: rgba(148, 163, 184, 0.14);
            background: rgba(148, 163, 184, 0.06);
            color: #94a3b8;
        }

        .schedule-enabled-badge.active {
            border-color: rgba(45, 212, 191, 0.16);
            background: rgba(45, 212, 191, 0.06);
            color: #99f6e4;
        }

        .schedule-item-label {
            overflow: hidden;
            margin: 0;
            color: #cbd5e1;
            font-size: 10px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .schedule-item-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .schedule-action-button,
        .schedule-delete-button {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 10px;
            border: 1px solid rgba(45, 212, 191, 0.16);
            border-radius: 9px;
            background: rgba(45, 212, 191, 0.06);
            color: #99f6e4;
            cursor: pointer;
            font: inherit;
            font-size: 8px;
            font-weight: 600;
            white-space: nowrap;
        }

        .schedule-delete-button {
            width: 34px;
            padding: 0;
            border-color: rgba(251, 113, 133, 0.18);
            background: rgba(251, 113, 133, 0.06);
            color: #fda4af;
        }

        .schedule-delete-button svg {
            width: 15px;
            height: 15px;
        }

        .schedule-empty {
            display: grid;
            min-height: 145px;
            place-items: center;
            padding: 25px;
            border: 1px dashed rgba(148, 163, 184, 0.17);
            border-radius: 14px;
            color: #94a3b8;
            font-size: 11px;
            text-align: center;
        }

        .schedule-offline-panel {
            display: grid;
            min-height: 180px;
            align-content: center;
            justify-items: center;
            gap: 9px;
            padding: 28px;
            border-color: rgba(239, 68, 68, 0.2);
            text-align: center;
        }

        .schedule-offline-panel[hidden],
        .schedule-list-panel[hidden] {
            display: none;
        }

        .schedule-offline-panel strong {
            color: #fca5a5;
            font-size: 13px;
        }

        .schedule-offline-panel p {
            max-width: 620px;
            margin: 0;
            color: #94a3b8;
            font-size: 10px;
            line-height: 1.8;
        }

        .schedule-footnote {
            margin: 12px 0 0;
            color: #718096;
            font-size: 9px;
            line-height: 1.7;
        }

        @media (max-width: 900px) {
            .schedule-top-grid {
                grid-template-columns: 1fr;
            }

            .schedule-clock-panel {
                min-height: 220px;
            }
        }

        @media (max-width: 650px) {
            .smart-schedule-banner {
                align-items: stretch;
                flex-direction: column;
            }

            .schedule-form-row {
                grid-template-columns: 1fr;
            }

            .schedule-item {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .schedule-item-actions {
                justify-content: flex-start;
            }

            .schedule-item-time {
                font-size: 27px;
            }
        }

        @media (max-width: 420px) {
            .schedule-list-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .schedule-action-button {
                flex: 1;
            }
        }
    </style>
@endpush

@section('content')
    <div class="schedule-page">
        <header class="page-heading">
            <div>
                <p class="eyebrow">Automation controls</p>
                <h1 class="page-title">Penjadwalan Otomatis</h1>
                <p class="page-subtitle">Atur jadwal harian yang disimpan langsung pada memori flash ESP32-S3.</p>
            </div>
        </header>

        @if (session('status'))
            <div class="schedule-success" role="status">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="schedule-success" role="alert" style="border-color: rgba(239, 68, 68, 0.25); background: rgba(239, 68, 68, 0.07); color: #fca5a5;">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="schedule-success" role="alert" style="border-color: rgba(251, 113, 133, 0.25); background: rgba(251, 113, 133, 0.07); color: #fda4af;">
                Periksa kembali data jadwal yang dimasukkan.
            </div>
        @endif

        <section class="smart-schedule-banner glass-panel" aria-label="Smart Schedule Recommendation (AI)" aria-live="polite">
            <div>
                <p class="eyebrow">AI recommendation</p>
                <h2>Smart Schedule Recommendation (AI)</h2>
                <p class="smart-schedule-window" id="smart-schedule-window">Menghitung jam rawan polusi...</p>
                <p id="smart-schedule-reason">Rekomendasi berdasarkan pola kadar asap pada log sensor.</p>
                <p class="smart-schedule-feedback" id="smart-schedule-feedback"></p>
            </div>
            <button class="smart-schedule-apply" id="smart-schedule-apply" type="button" disabled>
                Terapkan Jadwal Ini
            </button>
        </section>

        <section class="schedule-top-grid" aria-label="Tambah jadwal dan status sinkronisasi">
            <article class="schedule-panel glass-panel">
                <div class="schedule-panel-heading">
                    <span class="schedule-panel-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/><circle cx="12" cy="12" r="9"/></svg>
                    </span>
                    <div>
                        <h2>Tambah Jadwal Baru</h2>
                        <p>Tentukan waktu dan aksi kipas untuk jadwal harian.</p>
                    </div>
                </div>

                <form class="schedule-form" method="POST" action="{{ route('schedule.add') }}">
                    @csrf
                    <div class="schedule-form-row">
                        <div class="schedule-field">
                            <label for="schedule-time">Waktu (WIB)</label>
                            <input class="schedule-input" id="schedule-time" name="time" type="time" value="{{ old('time') }}" required>
                            @error('time')
                                <p class="schedule-field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="schedule-field">
                            <label for="schedule-action">Aksi Perangkat</label>
                            <select class="schedule-select schedule-action-select" id="schedule-action" name="action" required>
                                <option value="ON" @selected(old('action', 'ON') === 'ON')>HIDUPKAN KIPAS (ON)</option>
                                <option value="OFF" @selected(old('action') === 'OFF')>MATIKAN KIPAS (OFF)</option>
                            </select>
                            @error('action')
                                <p class="schedule-field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button class="schedule-add-button" type="submit" @disabled(!$isOnline)>
                        <span aria-hidden="true">+</span>
                        TAMBAH &amp; SIMPAN KE ESP32
                    </button>
                    @unless ($isOnline)
                        <p class="schedule-field-error" role="status">Perangkat offline. Hubungkan ESP32-S3 untuk mengubah jadwal.</p>
                    @endunless
                </form>
            </article>

            <aside class="schedule-panel schedule-clock-panel glass-panel" aria-label="Jam dan informasi sinkronisasi">
                <div class="schedule-clock-content">
                    <p class="schedule-clock-label">Jam Server Real-Time</p>
                    <div class="schedule-clock" id="schedule-clock">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</div>
                    <p class="schedule-clock-zone">WIB · Asia/Jakarta</p>
                    <div class="schedule-active-count">
                        <strong>{{ $activeScheduleCount }}</strong>
                        <span>jadwal aktif dari {{ count($schedules) }} di memori flash</span>
                    </div>
                </div>
                <div class="schedule-sync-card">
                    <span class="schedule-sync-dot" aria-hidden="true"></span>
                    <p>Jadwal disimpan 100% di memori internal flash ESP32-S3 (bukan di server Laravel). Saat perangkat terputus, daftar jadwal tidak terbaca oleh web dan akan otomatis dimuat ulang dari chip ESP32 saat terhubung.</p>
                </div>
            </aside>
        </section>

        <section id="schedule-list-panel" class="schedule-list-panel glass-panel" aria-label="Daftar jadwal perangkat" @unless ($isOnline) hidden @endunless>
            <div class="schedule-list-header">
                <div class="schedule-list-title">
                    <h2>Daftar Jadwal Perangkat</h2>
                    <span>{{ count($schedules) }} jadwal</span>
                </div>
                @if (count($schedules) > 0)
                    <form method="POST" action="{{ route('schedule.clear') }}" onsubmit="return confirm('Hapus semua jadwal? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        <button class="schedule-clear-button" type="submit">Hapus Semua</button>
                    </form>
                @endif
            </div>

            @if (count($schedules) > 0)
                <div class="schedule-list">
                    @foreach ($schedules as $schedule)
                        <article class="schedule-item">
                            <time class="schedule-item-time">{{ $schedule['time'] }} <small>WIB</small></time>
                            <div class="schedule-item-info">
                                <div class="schedule-item-badges">
                                    <span class="schedule-action-badge {{ $schedule['action'] === 'ON' ? 'on' : 'off' }}">
                                        {{ $schedule['action'] === 'ON' ? 'HIDUP (ON)' : 'MATI (OFF)' }}
                                    </span>
                                    <span class="schedule-enabled-badge {{ $schedule['enabled'] ? 'active' : '' }}">
                                        {{ $schedule['enabled'] ? 'AKTIF' : 'NONAKTIF' }}
                                    </span>
                                </div>
                                <p class="schedule-item-label">{{ $schedule['label'] }}</p>
                            </div>
                            <div class="schedule-item-actions">
                                <form method="POST" action="{{ route('schedule.toggle', $schedule['id']) }}">
                                    @csrf
                                    <button class="schedule-action-button" type="submit">
                                        {{ $schedule['enabled'] ? 'NONAKTIFKAN' : 'AKTIFKAN' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('schedule.destroy', $schedule['id']) }}" onsubmit="return confirm('Hapus jadwal {{ $schedule['time'] }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="schedule-delete-button" type="submit" aria-label="Hapus jadwal {{ $schedule['time'] }}" title="Hapus jadwal">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="schedule-footnote">Jadwal diurutkan berdasarkan waktu paling pagi hingga malam. Perubahan aktif/nonaktif dan penghapusan ikut diperbarui pada respons API berikutnya.</p>
            @else
                <div class="schedule-empty">Belum ada jadwal tersimpan. Tambahkan jadwal baru di atas.</div>
            @endif
        </section>

        <section id="schedule-offline-panel" class="schedule-panel schedule-offline-panel glass-panel" aria-live="polite" @if ($isOnline) hidden @endif>
            <strong>Perangkat ESP32-S3 Terputus —</strong>
            <p>Data jadwal berada di dalam memori ESP32 dan tidak disimpan di web.</p>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const clock = document.getElementById('schedule-clock');
            if (!clock) {
                return;
            }

            const serverTimeAtLoad = new Date(@json(now()->toIso8601String()));
            const browserTimeAtLoad = Date.now();
            const formatter = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });

            const updateClock = () => {
                const elapsed = Date.now() - browserTimeAtLoad;
                clock.textContent = formatter.format(new Date(serverTimeAtLoad.getTime() + elapsed));
            };

            updateClock();
            window.setInterval(updateClock, 1000);

            const deviceIsOnline = @json($isOnline);
            let isCheckingConnection = false;
            let smartSchedule = null;
            let isLoadingSmartSchedule = false;
            const smartScheduleEndpoint = @json(route('ml.anomaly-schedule'));
            const applySmartScheduleButton = document.getElementById('smart-schedule-apply');

            const refreshSmartSchedule = async () => {
                if (isLoadingSmartSchedule) {
                    return;
                }

                isLoadingSmartSchedule = true;

                try {
                    const response = await fetch(smartScheduleEndpoint, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`ML schedule API returned ${response.status}`);
                    }

                    const result = await response.json();
                    const recommendation = result.rekomendasi_jadwal;
                    if (
                        !recommendation
                        || !Number.isInteger(recommendation.jam_mulai)
                        || !Number.isInteger(recommendation.jam_selesai)
                    ) {
                        throw new Error('ML schedule response is missing recommended hours.');
                    }

                    smartSchedule = recommendation;
                    const sourceNote = result.source === 'fallback' ? ' · Jadwal cadangan' : '';
                    document.getElementById('smart-schedule-window').textContent =
                        `Jam rawan: ${String(recommendation.jam_mulai).padStart(2, '0')}:00–${String(recommendation.jam_selesai).padStart(2, '0')}:00 WIB${sourceNote}`;
                    document.getElementById('smart-schedule-reason').textContent = recommendation.alasan;
                    applySmartScheduleButton.disabled = false;
                } catch (error) {
                    document.getElementById('smart-schedule-window').textContent = 'Rekomendasi belum tersedia.';
                    document.getElementById('smart-schedule-reason').textContent =
                        'Jadwal akan dimuat kembali secara otomatis.';
                    applySmartScheduleButton.disabled = true;
                    console.error('Smart schedule recommendation failed.', error);
                } finally {
                    isLoadingSmartSchedule = false;
                }
            };

            applySmartScheduleButton.addEventListener('click', () => {
                if (!smartSchedule) {
                    return;
                }

                const startTime = `${String(smartSchedule.jam_mulai).padStart(2, '0')}:00`;
                const timeInput = document.getElementById('schedule-time');
                const actionInput = document.getElementById('schedule-action');
                timeInput.value = startTime;
                actionInput.value = 'ON';
                timeInput.dispatchEvent(new Event('input', { bubbles: true }));
                actionInput.dispatchEvent(new Event('change', { bubbles: true }));
                timeInput.focus();
                document.getElementById('smart-schedule-feedback').textContent =
                    `Form diisi: kipas ON mulai ${startTime}. Atur aksi OFF terpisah bila perlu.`;
            });

            refreshSmartSchedule();
            window.setInterval(refreshSmartSchedule, 10000);

            const checkDeviceConnection = async () => {
                if (isCheckingConnection) {
                    return;
                }

                isCheckingConnection = true;

                try {
                    const response = await fetch('/api/sensor/latest', {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`Sensor API returned ${response.status}`);
                    }

                    const data = await response.json();
                    const isOnline = data.is_online === true;

                    if (isOnline !== deviceIsOnline) {
                        window.location.reload();
                        return;
                    }
                } catch (error) {
                    console.error('Unable to check ESP32 connection status.', error);
                } finally {
                    isCheckingConnection = false;
                }
            };

            window.setInterval(checkDeviceConnection, 2500);
        })();
    </script>
@endpush
