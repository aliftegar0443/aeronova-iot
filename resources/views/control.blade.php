@extends('layouts.app')

@section('title', 'Kendali Perangkat · AeroNova IoT')

@push('styles')
    <style>
        .mode-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .mode-value.is-off::before {
            background: #94a3b8;
            box-shadow: none;
        }

        .mode-value.is-disabled {
            opacity: 0.65;
        }

        .mode-toggle {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 8px 11px;
            border: 1px solid transparent;
            border-radius: 999px;
            color: #ecfeff;
            font: inherit;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.06em;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
        }

        .mode-toggle:hover {
            transform: translateY(-1px);
        }

        .mode-toggle.is-on {
            border-color: rgba(45, 212, 191, 0.3);
            background: rgba(13, 148, 136, 0.2);
            color: #99f6e4;
        }

        .mode-toggle.is-off {
            border-color: rgba(148, 163, 184, 0.2);
            background: rgba(71, 85, 105, 0.3);
            color: #cbd5e1;
        }

        .mode-toggle.is-disabled,
        .mode-toggle:disabled {
            filter: grayscale(1);
            opacity: 0.45;
            cursor: not-allowed;
            transform: none;
        }

        .mode-toggle-track {
            display: flex;
            width: 25px;
            height: 14px;
            align-items: center;
            padding: 2px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.45);
        }

        .mode-toggle.is-on .mode-toggle-track {
            background: #0f9f92;
        }

        .mode-toggle-knob {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #f8fafc;
            transition: transform 0.2s ease;
        }

        .mode-toggle.is-on .mode-toggle-knob {
            transform: translateX(11px);
        }

        .mode-feedback {
            margin: 12px 0 0;
            color: #99f6e4;
            font-size: 10px;
        }

        .mode-feedback.is-error {
            color: #fca5a5;
        }

        .ml-sensor-health {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 13px;
            padding: 11px 12px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 12px;
            background: rgba(8, 15, 28, 0.48);
        }

        .ml-sensor-health-dot {
            width: 8px;
            height: 8px;
            flex: 0 0 8px;
            margin-top: 4px;
            border-radius: 50%;
            background: #94a3b8;
        }

        .ml-sensor-health.is-normal {
            border-color: rgba(52, 211, 153, 0.22);
        }

        .ml-sensor-health.is-normal .ml-sensor-health-dot {
            background: #34d399;
            box-shadow: 0 0 9px rgba(52, 211, 153, 0.5);
        }

        .ml-sensor-health.is-anomaly {
            border-color: rgba(251, 113, 133, 0.28);
            background: rgba(127, 29, 29, 0.12);
        }

        .ml-sensor-health.is-anomaly .ml-sensor-health-dot {
            background: #fb7185;
            box-shadow: 0 0 9px rgba(251, 113, 133, 0.5);
        }

        .ml-sensor-health-label {
            margin: 0;
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 600;
        }

        .ml-sensor-health-detail {
            margin: 4px 0 0;
            color: #94a3b8;
            font-size: 9px;
            line-height: 1.6;
        }

        .control-log-table-wrap {
            overflow-x: auto;
        }

        .control-log-table {
            width: 100%;
            min-width: 500px;
            border-collapse: collapse;
            text-align: left;
        }

        .control-log-table th {
            padding: 10px 12px;
            color: #94a3b8;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .control-log-table td {
            padding: 12px;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
            color: #cbd5e1;
            font-size: 10px;
            white-space: nowrap;
        }

        .control-log-table-empty {
            color: #94a3b8 !important;
            text-align: center;
        }
    </style>
@endpush

@section('content')
    <header class="page-heading">
        <div>
            <p class="eyebrow">Device operations</p>
            <h1 class="page-title">Kendali Perangkat</h1>
            <p class="page-subtitle">Kelola kipas AeroNova secara langsung atau biarkan sistem bekerja berdasarkan sensor.</p>
        </div>
        <p class="live-note" id="control-data-status">Menghubungkan ke sensor...</p>
    </header>

    <section class="control-grid">
        <article class="fan-panel glass-panel">
            <div>
                <div class="fan-visual" id="control-fan-icon" aria-label="Visual status kipas">
                    <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M50 50c-12-10-19-29-4-39 16 8 9 29 4 39z"/>
                        <path d="M50 50c10-12 29-19 39-4-8 16-29 9-39 4z"/>
                        <path d="M50 50c12 10 19 29 4 39-16-8-9-29-4-39z"/>
                        <path d="M50 50c-10 12-29 19-39 4 8-16 29-9 39-4z"/>
                        <circle cx="50" cy="50" r="7"/>
                    </svg>
                </div>
                <p class="fan-state-label">Status kipas saat ini</p>
                <p class="fan-state" id="control-fan-status">Memuat status...</p>
                <button class="relay-button" id="relay-toggle" type="button">MEMUAT STATUS KIPAS...</button>
                <p class="data-note" id="control-command-feedback" role="status" aria-live="polite"></p>
            </div>
        </article>

        <article class="mode-panel glass-panel">
            <div>
                <div class="mode-heading">
                    <div>
                        <p class="panel-kicker">Mode operasi</p>
                        <p class="mode-value {{ $autoMode ? 'is-on' : 'is-off' }} {{ $isOnline ? '' : 'is-disabled' }}" id="control-mode">Otomatis Sensor</p>
                    </div>
                    <form method="POST" action="{{ route('control.auto-mode.toggle') }}">
                        @csrf
                        <button
                            class="mode-toggle {{ $autoMode ? 'is-on' : 'is-off' }} {{ $isOnline ? '' : 'is-disabled' }}"
                            id="control-auto-mode-toggle"
                            type="submit"
                            @disabled(! $isOnline)
                            aria-pressed="{{ $autoMode ? 'true' : 'false' }}"
                            aria-label="{{ ! $isOnline ? 'Perangkat offline' : ($autoMode ? 'Nonaktifkan mode otomatis' : 'Aktifkan mode otomatis') }}"
                        >
                            <span class="mode-toggle-track" aria-hidden="true">
                                <span class="mode-toggle-knob"></span>
                            </span>
                            <span data-auto-mode-label>{{ $isOnline ? ($autoMode ? 'AKTIF (ON)' : 'NONAKTIF (OFF)') : 'OFFLINE' }}</span>
                        </button>
                    </form>
                </div>
                <p class="mode-description" id="control-mode-description" aria-live="polite">
                    @if (! $isOnline)
                        Perangkat ESP32-S3 terputus — Status mode otomatis tersimpan di chip ESP32 dan akan menyesuaikan otomatis saat terhubung.
                    @elseif ($autoMode)
                        Aktif — Kipas menyala otomatis jika suhu, kelembaban, atau polusi melewati batas.
                    @else
                        Nonaktif — Pemicu otomatis sensor dimatikan (hanya mengikuti tombol manual & jadwal).
                    @endif
                </p>
                <div class="ml-sensor-health is-pending" id="control-sensor-health" role="status" aria-live="polite">
                    <span class="ml-sensor-health-dot" aria-hidden="true"></span>
                    <div>
                        <p class="ml-sensor-health-label" id="control-sensor-health-label">Memeriksa kesehatan sensor...</p>
                        <p class="ml-sensor-health-detail" id="control-sensor-health-detail">Analisis otomatis menggunakan pembacaan terbaru.</p>
                    </div>
                </div>
                @if (session('status'))
                    <p class="mode-feedback" role="status">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="mode-feedback is-error" role="alert">{{ session('error') }}</p>
                @endif
            </div>

            <div>
                <hr class="mode-divider">
                <div class="control-stat">
                    <span>Ambang suhu</span>
                    <strong>&ge; 32.0 °C</strong>
                </div>
                <div class="control-stat">
                    <span>Ambang kelembaban</span>
                    <strong>&ge; 75 %</strong>
                </div>
                <div class="control-stat">
                    <span>Ambang polusi</span>
                    <strong>&ge; 1.500 ppm</strong>
                </div>
                <div class="control-stat">
                    <span>Perintah</span>
                    <strong>Relay ESP32</strong>
                </div>
            </div>
        </article>
    </section>

    <section class="history-panel glass-panel">
        <h2>Riwayat Aktivitas Kipas</h2>
        <p>Lima perubahan status terakhir yang tercatat oleh sensor.</p>
        <div class="history-list" id="control-history" aria-live="polite">
            <p class="history-empty">Memuat riwayat aktivitas...</p>
        </div>
    </section>

    <section class="history-panel glass-panel">
        <h2>Riwayat Aktivitas Kendali Kipas Terbaru</h2>
        <p>Sepuluh perintah kendali terakhir untuk akun Anda.</p>
        <div class="control-log-table-wrap">
            <table class="control-log-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu Perintah</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Sumber Pemicu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($controlLogs as $controlLog)
                        <tr>
                            <td>
                                <time datetime="{{ $controlLog->waktu_perintah->toIso8601String() }}">
                                    {{ $controlLog->waktu_perintah->format('d/m/Y H:i:s') }}
                                </time>
                            </td>
                            <td>{{ $controlLog->aksi_kipas }}</td>
                            <td>{{ $controlLog->sumber_perintah }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="control-log-table-empty" colspan="3">Belum ada riwayat kendali kipas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const initialIsOnline = @json($isOnline);
            const initialAutoMode = @json($autoMode);
            const anomalyEndpoint = @json(route('ml.anomaly-schedule'));
            let lastAnalyzedSensorId = null;
            let isLoadingSensorHealth = false;

            const refreshSensorHealth = async (sensorId) => {
                if (isLoadingSensorHealth || sensorId === lastAnalyzedSensorId) {
                    return;
                }

                isLoadingSensorHealth = true;

                try {
                    const response = await fetch(anomalyEndpoint, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`ML anomaly API returned ${response.status}`);
                    }

                    const result = await response.json();
                    const panel = document.getElementById('control-sensor-health');
                    const isWaiting = result.pesan_anomali.includes('Belum ada data');
                    const state = isWaiting ? 'pending' : result.is_anomaly ? 'anomaly' : 'normal';
                    panel.classList.remove('is-pending', 'is-normal', 'is-anomaly');
                    panel.classList.add(`is-${state}`);
                    document.getElementById('control-sensor-health-label').textContent = isWaiting
                        ? 'Menunggu data sensor'
                        : result.is_anomaly
                            ? 'Anomali Terdeteksi'
                            : 'Normal';
                    document.getElementById('control-sensor-health-detail').textContent = result.source === 'fallback'
                        ? `${result.pesan_anomali} (analisis cadangan)`
                        : result.pesan_anomali;
                    lastAnalyzedSensorId = sensorId;
                } catch (error) {
                    document.getElementById('control-sensor-health-label').textContent = 'Status sensor tidak tersedia';
                    document.getElementById('control-sensor-health-detail').textContent = 'Pemeriksaan akan dicoba kembali.';
                    console.error('Sensor health check failed.', error);
                } finally {
                    isLoadingSensorHealth = false;
                }
            };

            const checkAutoModeStatus = async () => {
                try {
                    const response = await fetch('/api/sensor/latest', {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`Sensor status API returned ${response.status}`);
                    }

                    const status = await response.json();
                    if (typeof status.is_online !== 'boolean' || typeof status.auto_mode !== 'boolean') {
                        throw new Error('Sensor status response is missing online or auto-mode state.');
                    }

                    if (status.lv !== undefined && status.lv !== lastAnalyzedSensorId) {
                        refreshSensorHealth(status.lv);
                    }

                    if (status.is_online !== initialIsOnline || status.auto_mode !== initialAutoMode) {
                        window.location.reload();
                    }
                } catch (error) {
                    console.error('Automatic mode status check failed.', error);
                }
            };

            window.setInterval(checkAutoModeStatus, 2500);
        })();
    </script>
@endpush
