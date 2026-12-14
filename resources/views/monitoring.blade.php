@extends('layouts.app')

@section('title', 'Live Monitoring · AeroNova IoT')

@push('styles')
    <style>
        .monitoring-history {
            display: grid;
            gap: 16px;
            margin-top: 20px;
            padding: clamp(18px, 3vw, 25px);
        }

        .monitoring-history-heading,
        .monitoring-history-tools,
        .monitoring-history-filter,
        .monitoring-history-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .monitoring-history-heading {
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .monitoring-history-title {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
        }

        .monitoring-history-subtitle {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .monitoring-history-tools {
            flex-wrap: wrap;
        }

        .monitoring-history-filter {
            flex-wrap: wrap;
        }

        .monitoring-history-date,
        .monitoring-history-input,
        .monitoring-history-select {
            min-height: 39px;
            padding: 0 11px;
            border: 1px solid rgba(148, 163, 184, 0.17);
            border-radius: 9px;
            outline: none;
            background: rgba(8, 15, 28, 0.72);
            color: #e2e8f0;
            color-scheme: dark;
            font: inherit;
            font-size: 10px;
        }

        .monitoring-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            clip-path: inset(50%);
        }

        .monitoring-history-date:focus,
        .monitoring-history-input:focus,
        .monitoring-history-select:focus {
            border-color: rgba(45, 212, 191, 0.58);
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.08);
        }

        .monitoring-history-button {
            display: inline-flex;
            min-height: 37px;
            align-items: center;
            justify-content: center;
            padding: 0 12px;
            border: 1px solid rgba(45, 212, 191, 0.24);
            border-radius: 9px;
            background: rgba(45, 212, 191, 0.08);
            color: #99f6e4;
            font: inherit;
            font-size: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.18s ease, border-color 0.18s ease;
        }

        .monitoring-history-button:hover {
            border-color: rgba(45, 212, 191, 0.42);
            background: rgba(45, 212, 191, 0.14);
        }

        .monitoring-history-button.download {
            gap: 7px;
            border-color: rgba(52, 211, 153, 0.3);
            background: rgba(16, 185, 129, 0.12);
            color: #6ee7b7;
        }

        .monitoring-history-button.download:hover {
            border-color: rgba(52, 211, 153, 0.55);
            background: rgba(16, 185, 129, 0.2);
            color: #a7f3d0;
        }

        .monitoring-history-button.muted {
            border-color: rgba(148, 163, 184, 0.18);
            background: rgba(148, 163, 184, 0.06);
            color: #cbd5e1;
        }

        .monitoring-history-button.danger {
            border-color: rgba(251, 113, 133, 0.24);
            background: rgba(251, 113, 133, 0.07);
            color: #fda4af;
        }

        .monitoring-history-table-wrap {
            overflow-x: auto;
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 12px;
        }

        .monitoring-history-table {
            width: 100%;
            min-width: 930px;
            border-collapse: collapse;
            text-align: left;
        }

        .monitoring-history-table th,
        .monitoring-history-table td {
            padding: 12px 13px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.09);
            font-size: 10px;
            vertical-align: middle;
        }

        .monitoring-history-table th {
            background: rgba(8, 15, 28, 0.44);
            color: #8191a5;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.08em;
            white-space: nowrap;
        }

        .monitoring-history-table td {
            color: #d7e0e9;
            font-variant-numeric: tabular-nums;
        }

        .monitoring-history-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .monitoring-history-time {
            display: grid;
            gap: 3px;
            white-space: nowrap;
        }

        .monitoring-history-time span:last-child {
            color: #8191a5;
            font-size: 9px;
        }

        .monitoring-fan-badge {
            display: inline-flex;
            min-width: 42px;
            justify-content: center;
            padding: 5px 8px;
            border: 1px solid rgba(52, 211, 153, 0.2);
            border-radius: 999px;
            background: rgba(52, 211, 153, 0.08);
            color: #6ee7b7;
            font-size: 9px;
            font-weight: 700;
        }

        .monitoring-fan-badge.is-off {
            border-color: rgba(251, 113, 133, 0.2);
            background: rgba(251, 113, 133, 0.08);
            color: #fda4af;
        }

        .monitoring-history-actions {
            flex-wrap: wrap;
        }

        .monitoring-history-actions form {
            margin: 0;
        }

        .monitoring-history-empty {
            padding: 30px 16px !important;
            color: #94a3b8 !important;
            text-align: center;
        }

        .monitoring-history-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .monitoring-history-pagination-info {
            margin: 0;
            color: #94a3b8;
            font-size: 10px;
        }

        .monitoring-history-pagination-controls {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .monitoring-history-page-link,
        .monitoring-history-page-current,
        .monitoring-history-page-disabled {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            justify-content: center;
            padding: 0 10px;
            border: 1px solid rgba(148, 163, 184, 0.15);
            border-radius: 8px;
            background: rgba(8, 15, 28, 0.72);
            color: #aebdcb;
            font-size: 10px;
            white-space: nowrap;
        }

        .monitoring-history-page-link:hover {
            border-color: rgba(56, 189, 248, 0.38);
            background: rgba(56, 189, 248, 0.1);
            color: #bae6fd;
        }

        .monitoring-history-page-current {
            min-width: 34px;
            border-color: rgba(56, 189, 248, 0.35);
            background: rgba(56, 189, 248, 0.15);
            color: #bae6fd;
            font-weight: 700;
        }

        .monitoring-history-page-disabled {
            color: #64748b;
            opacity: 0.65;
        }

        .monitoring-history-message {
            padding: 11px 13px;
            border: 1px solid rgba(52, 211, 153, 0.2);
            border-radius: 10px;
            background: rgba(52, 211, 153, 0.07);
            color: #a7f3d0;
            font-size: 10px;
        }

        .monitoring-history-message.error {
            border-color: rgba(251, 113, 133, 0.22);
            background: rgba(251, 113, 133, 0.07);
            color: #fda4af;
        }

        .monitoring-history-modal[hidden] {
            display: none !important;
        }

        .monitoring-history-modal {
            position: fixed;
            z-index: 100;
            inset: 0;
            display: grid;
            overflow-y: auto;
            place-items: center;
            padding: 20px;
            background: rgba(2, 6, 23, 0.78);
            backdrop-filter: blur(7px);
        }

        .monitoring-history-modal-card {
            width: min(100%, 620px);
            padding: 22px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 18px;
            background: #111827;
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.42);
        }

        .monitoring-history-modal-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 18px;
        }

        .monitoring-history-modal-heading h3 {
            margin: 0;
            font-size: 15px;
        }

        .monitoring-history-modal-heading p {
            margin: 5px 0 0;
            color: #94a3b8;
            font-size: 10px;
        }

        .monitoring-history-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 13px;
        }

        .monitoring-history-field {
            display: grid;
            align-content: start;
            gap: 6px;
        }

        .monitoring-history-field label {
            color: #cbd5e1;
            font-size: 10px;
        }

        .monitoring-history-field .monitoring-history-input,
        .monitoring-history-field .monitoring-history-select {
            width: 100%;
        }

        .monitoring-history-field-error {
            margin: 0;
            color: #fda4af;
            font-size: 9px;
        }

        .monitoring-history-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            margin-top: 18px;
        }

        @media (max-width: 680px) {
            .monitoring-history {
                padding: 15px;
            }

            .monitoring-history-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .monitoring-history-tools,
            .monitoring-history-filter {
                width: 100%;
            }

            .monitoring-history-date {
                min-width: 0;
                flex: 1;
            }

            .monitoring-history-modal-card {
                padding: 17px;
            }

            .monitoring-history-form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    <header class="page-heading">
        <div>
            <p class="eyebrow">Environmental telemetry</p>
            <h1 class="page-title">Live Monitoring</h1>
            <p class="page-subtitle">Pembacaan sensor udara AeroNova diperbarui otomatis setiap 1,5 detik.</p>
        </div>
        <p class="live-note" id="monitoring-data-status">Menghubungkan ke sensor...</p>
    </header>

    <section class="sensor-grid" aria-label="Pembacaan sensor real-time">
        <article class="sensor-card glass-panel" id="monitor-gas-card">
            <div class="sensor-topline">
                <span class="sensor-icon amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c2 3 6 5.2 6 10a6 6 0 0 1-12 0c0-2.5 1.2-4.5 3-6.2.2 2 1.2 3.2 2.1 3.7C12.8 8.3 12 5.6 12 3z"/><path d="M10 15a2 2 0 0 0 4 0c0-.8-.5-1.5-1.5-2.4-.2 1-.8 1.5-1.4 1.8"/></svg>
                </span>
                <span class="sensor-live sensor-connection-status"><span aria-hidden="true"></span><span class="sensor-live-label">LIVE</span></span>
            </div>
            <p class="sensor-label">Polusi Udara (MQ-2)</p>
            <p class="sensor-value"><span id="monitor-gas-value">--</span> <small>ppm</small></p>
            <span class="sensor-status" id="monitor-gas-status">Menunggu data</span>
        </article>

        <article class="sensor-card glass-panel">
            <div class="sensor-topline">
                <span class="sensor-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 14.8V5a3 3 0 0 0-6 0v9.8a5 5 0 1 0 6 0z"/><path d="M11 12v6"/></svg>
                </span>
                <span class="sensor-live sensor-connection-status"><span aria-hidden="true"></span><span class="sensor-live-label">LIVE</span></span>
            </div>
            <p class="sensor-label">Sensor Suhu</p>
            <p class="sensor-value"><span id="monitor-temperature-value">--</span> <small>°C</small></p>
            <span class="sensor-status" id="monitor-temperature-status">Menunggu data</span>
        </article>

        <article class="sensor-card glass-panel">
            <div class="sensor-topline">
                <span class="sensor-icon teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5S6 10.1 6 14a6 6 0 0 0 12 0c0-3.9-6-10.5-6-10.5z"/><path d="M9.5 15a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                </span>
                <span class="sensor-live sensor-connection-status"><span aria-hidden="true"></span><span class="sensor-live-label">LIVE</span></span>
            </div>
            <p class="sensor-label">Kelembaban</p>
            <p class="sensor-value"><span id="monitor-humidity-value">--</span> <small>%</small></p>
            <span class="sensor-status" id="monitor-humidity-status">Menunggu data</span>
        </article>

        <article class="sensor-card glass-panel">
            <div class="sensor-topline">
                <span class="sensor-icon cyan" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h3m12 0h3"/><path d="M6 8.5a7 7 0 0 1 12 0M6 15.5a7 7 0 0 0 12 0"/><circle cx="12" cy="12" r="2"/></svg>
                </span>
                <span class="sensor-live sensor-connection-status"><span aria-hidden="true"></span><span class="sensor-live-label">LIVE</span></span>
            </div>
            <p class="sensor-label">Jarak Pandang</p>
            <p class="sensor-value"><span id="monitor-distance-value">--</span> <small>cm</small></p>
            <span class="sensor-status" id="monitor-distance-status">Menunggu data</span>
        </article>
    </section>

    <section class="health-grid ml-classification-grid" aria-label="AI Air Quality Classification">
        <article class="health-card glass-panel ml-classification-card">
            <div>
                <h2>AI Air Quality Classification</h2>
                <p class="health-value" id="ml-classification-category">Menunggu pembacaan sensor...</p>
                <div class="ml-classification-badges">
                    <span class="ml-classification-badge" id="ml-classification-score">Skor kesehatan: --/100</span>
                    <span class="ml-classification-badge confidence" id="ml-classification-confidence">Keyakinan: --%</span>
                </div>
                <p class="health-detail" id="ml-classification-reason">Klasifikasi diperbarui setiap pembacaan sensor baru.</p>
            </div>
        </article>
    </section>

    <section class="glass-panel" style="margin-top: 20px; padding: 20px 22px;">
        <p class="panel-kicker">Kualitas udara dipantau melalui sensor MQ-2. Status berubah otomatis mengikuti pembacaan terbaru.</p>
    </section>

    <section class="monitoring-history glass-panel" aria-labelledby="monitoring-history-title">
        <div class="monitoring-history-heading">
            <div>
                <h2 class="monitoring-history-title" id="monitoring-history-title">Riwayat Pemantauan Sistem</h2>
                <p class="monitoring-history-subtitle">Data interval sensor tersimpan beserta status kipas dan durasinya.</p>
            </div>
            <div class="monitoring-history-tools">
                <form class="monitoring-history-filter" method="GET" action="{{ route('monitoring') }}">
                    <label class="monitoring-sr-only" for="monitoring-history-date">Filter berdasarkan tanggal</label>
                    <input
                        class="monitoring-history-date"
                        id="monitoring-history-date"
                        type="date"
                        name="tanggal"
                        value="{{ request('tanggal') }}"
                    >
                    <button class="monitoring-history-button muted" type="submit">Filter</button>
                    @if (request()->filled('tanggal'))
                        <a class="monitoring-history-button muted" href="{{ route('monitoring') }}">Reset</a>
                    @endif
                </form>
                <a
                    class="monitoring-history-button download"
                    id="monitoring-history-export"
                    href="{{ route('monitoring.sensor.export', ['tanggal' => request('tanggal')]) }}"
                >
                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Download CSV
                </a>
                <button class="monitoring-history-button" id="monitoring-history-add" type="button">+ Tambah Manual</button>
            </div>
        </div>

        @if (session('success'))
            <p class="monitoring-history-message" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <div class="monitoring-history-message error" role="alert">
                <p>Data belum tersimpan. Periksa kembali kolom yang ditandai.</p>
            </div>
        @endif

        <div class="monitoring-history-table-wrap">
            <table class="monitoring-history-table">
                <thead>
                    <tr>
                        <th>WAKTU</th>
                        <th>DURASI (DETIK)</th>
                        <th>SUHU (°C)</th>
                        <th>KELEMBAPAN (%)</th>
                        <th>KADAR ASAP (PPM)</th>
                        <th>JARAK (CM)</th>
                        <th>STATUS KIPAS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $intervalStart = $log->waktu_mulai ?? $log->created_at;
                            $intervalEnd = $log->waktu_selesai ?? $log->created_at;
                        @endphp
                        <tr>
                            <td>
                                <span class="monitoring-history-time">
                                    <span>{{ $intervalStart?->format('d/m/Y H:i:s') ?? '—' }}</span>
                                    <span>s/d {{ $intervalEnd?->format('d/m/Y H:i:s') ?? '—' }}</span>
                                </span>
                            </td>
                            <td>{{ $log->durasi_detik }}</td>
                            <td>{{ number_format($log->temperature, 1, ',', '.') }}</td>
                            <td>{{ number_format($log->humidity, 1, ',', '.') }}</td>
                            <td>{{ number_format($log->gas_level, 0, ',', '.') }}</td>
                            <td>{{ $log->distance }}</td>
                            <td>
                                <span class="monitoring-fan-badge {{ $log->relay_status ? '' : 'is-off' }}">
                                    {{ $log->relay_status ? 'ON' : 'OFF' }}
                                </span>
                            </td>
                            <td>
                                <div class="monitoring-history-actions">
                                    <button
                                        class="monitoring-history-button muted"
                                        type="button"
                                        data-edit-sensor
                                        data-id="{{ $log->id }}"
                                        data-temperature="{{ $log->temperature }}"
                                        data-humidity="{{ $log->humidity }}"
                                        data-gas-level="{{ $log->gas_level }}"
                                        data-distance="{{ $log->distance }}"
                                        data-fan-status="{{ $log->relay_status ? 'ON' : 'OFF' }}"
                                        data-start="{{ $intervalStart?->format('Y-m-d\TH:i:s') }}"
                                        data-end="{{ $intervalEnd?->format('Y-m-d\TH:i:s') }}"
                                    >Edit</button>
                                    <form
                                        method="POST"
                                        action="{{ route('monitoring.sensors.destroy', $log) }}"
                                        onsubmit="return confirm('Yakin hapus data ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="monitoring-history-button danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="monitoring-history-empty" colspan="8">Belum ada riwayat pemantauan untuk tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <nav class="monitoring-history-pagination" aria-label="Pagination riwayat sensor">
            <p class="monitoring-history-pagination-info">
                Menampilkan {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} data
            </p>
            <div class="monitoring-history-pagination-controls">
                @if ($logs->previousPageUrl())
                    <a class="monitoring-history-page-link" href="{{ $logs->previousPageUrl() }}">« Sebelumnya</a>
                @else
                    <span class="monitoring-history-page-disabled" aria-disabled="true">« Sebelumnya</span>
                @endif

                <span class="monitoring-history-page-current" aria-current="page">{{ $logs->currentPage() }}</span>

                @if ($logs->nextPageUrl())
                    <a class="monitoring-history-page-link" href="{{ $logs->nextPageUrl() }}">Berikutnya »</a>
                @else
                    <span class="monitoring-history-page-disabled" aria-disabled="true">Berikutnya »</span>
                @endif
            </div>
        </nav>
    </section>

    <div
        class="monitoring-history-modal"
        id="monitoring-history-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="monitoring-history-modal-title"
        hidden
    >
        <div class="monitoring-history-modal-card">
            <div class="monitoring-history-modal-heading">
                <div>
                    <h3 id="monitoring-history-modal-title">Tambah Data Sensor Manual</h3>
                    <p>Masukkan rentang waktu dan pembacaan sensor yang ingin dicatat.</p>
                </div>
                <button class="monitoring-history-button muted" type="button" data-close-history-modal aria-label="Tutup">Tutup</button>
            </div>

            <form
                id="monitoring-history-form"
                method="POST"
                action="{{ route('monitoring.sensors.store') }}"
                data-store-url="{{ route('monitoring.sensors.store') }}"
                data-update-url-template="{{ route('monitoring.sensors.update', ['sensorLog' => '__ID__']) }}"
            >
                @csrf
                <input type="hidden" name="form_mode" id="monitoring-history-form-mode" value="{{ old('form_mode', 'create') }}">
                <input type="hidden" name="sensor_log_id" id="monitoring-history-sensor-id" value="{{ old('sensor_log_id') }}">
                <input
                    type="hidden"
                    id="monitoring-history-method"
                    @if (old('form_mode') === 'edit')
                        name="_method"
                        value="PUT"
                    @endif
                >

                <div class="monitoring-history-form-grid">
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-start">Waktu mulai</label>
                        <input class="monitoring-history-input" id="monitoring-history-start" name="waktu_mulai" type="datetime-local" step="1" value="{{ old('waktu_mulai') }}" required>
                        @error('waktu_mulai')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-end">Waktu selesai</label>
                        <input class="monitoring-history-input" id="monitoring-history-end" name="waktu_selesai" type="datetime-local" step="1" value="{{ old('waktu_selesai') }}" required>
                        @error('waktu_selesai')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-temperature">Suhu (°C)</label>
                        <input class="monitoring-history-input" id="monitoring-history-temperature" name="suhu" type="number" step="0.1" min="-40" max="125" value="{{ old('suhu') }}" required>
                        @error('suhu')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-humidity">Kelembapan (%)</label>
                        <input class="monitoring-history-input" id="monitoring-history-humidity" name="kelembapan" type="number" step="0.1" min="0" max="100" value="{{ old('kelembapan') }}" required>
                        @error('kelembapan')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-smoke">Kadar asap (ppm)</label>
                        <input class="monitoring-history-input" id="monitoring-history-smoke" name="kadar_asap" type="number" step="1" min="0" max="3000" value="{{ old('kadar_asap') }}" required>
                        @error('kadar_asap')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-distance">Jarak (cm)</label>
                        <input class="monitoring-history-input" id="monitoring-history-distance" name="jarak_pandang" type="number" step="1" min="0" max="200" value="{{ old('jarak_pandang') }}" required>
                        @error('jarak_pandang')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="monitoring-history-field">
                        <label for="monitoring-history-fan">Status kipas</label>
                        <select class="monitoring-history-select" id="monitoring-history-fan" name="status_kipas" required>
                            <option value="ON" @selected(old('status_kipas') === 'ON')>ON</option>
                            <option value="OFF" @selected(old('status_kipas') === 'OFF')>OFF</option>
                        </select>
                        @error('status_kipas')<p class="monitoring-history-field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="monitoring-history-modal-actions">
                    <button class="monitoring-history-button muted" type="button" data-close-history-modal>Batal</button>
                    <button class="monitoring-history-button" id="monitoring-history-submit" type="submit">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const dateInput = document.getElementById('monitoring-history-date');
            const exportLink = document.getElementById('monitoring-history-export');
            const modal = document.getElementById('monitoring-history-modal');
            const form = document.getElementById('monitoring-history-form');
            const methodField = document.getElementById('monitoring-history-method');
            const title = document.getElementById('monitoring-history-modal-title');
            const submit = document.getElementById('monitoring-history-submit');
            const formMode = document.getElementById('monitoring-history-form-mode');
            const sensorId = document.getElementById('monitoring-history-sensor-id');
            const fields = {
                start: document.getElementById('monitoring-history-start'),
                end: document.getElementById('monitoring-history-end'),
                temperature: document.getElementById('monitoring-history-temperature'),
                humidity: document.getElementById('monitoring-history-humidity'),
                smoke: document.getElementById('monitoring-history-smoke'),
                distance: document.getElementById('monitoring-history-distance'),
                fan: document.getElementById('monitoring-history-fan'),
            };

            const updateExportLink = () => {
                if (!dateInput || !exportLink) {
                    return;
                }

                const exportUrl = new URL(exportLink.href);

                if (dateInput.value) {
                    exportUrl.searchParams.set('tanggal', dateInput.value);
                } else {
                    exportUrl.searchParams.delete('tanggal');
                }

                exportLink.href = exportUrl.toString();
            };

            dateInput?.addEventListener('input', updateExportLink);
            dateInput?.addEventListener('change', () => {
                updateExportLink();
                dateInput.form?.requestSubmit();
            });

            if (!modal || !form || !methodField) {
                return;
            }

            const showModal = () => {
                modal.hidden = false;
                fields.start.focus();
            };

            const closeModal = () => {
                modal.hidden = true;
            };

            const prepareCreate = (resetForm = true) => {
                if (resetForm) {
                    form.reset();
                }

                form.action = form.dataset.storeUrl;
                methodField.removeAttribute('name');
                methodField.value = '';
                formMode.value = 'create';
                sensorId.value = '';
                title.textContent = 'Tambah Data Sensor Manual';
                submit.textContent = 'Simpan Data';
                showModal();
            };

            const prepareEdit = (button, preserveInput = false) => {
                const id = button.dataset.id;
                form.action = form.dataset.updateUrlTemplate.replace('__ID__', encodeURIComponent(id));
                methodField.name = '_method';
                methodField.value = 'PUT';
                formMode.value = 'edit';
                sensorId.value = id;
                title.textContent = 'Edit Data Sensor';
                submit.textContent = 'Simpan Perubahan';

                if (!preserveInput) {
                    fields.start.value = button.dataset.start || '';
                    fields.end.value = button.dataset.end || '';
                    fields.temperature.value = button.dataset.temperature || '';
                    fields.humidity.value = button.dataset.humidity || '';
                    fields.smoke.value = button.dataset.gasLevel || '';
                    fields.distance.value = button.dataset.distance || '';
                    fields.fan.value = button.dataset.fanStatus || 'OFF';
                }

                showModal();
            };

            document.getElementById('monitoring-history-add')?.addEventListener('click', () => prepareCreate());

            document.querySelectorAll('[data-edit-sensor]').forEach((button) => {
                button.addEventListener('click', () => prepareEdit(button));
            });

            document.querySelectorAll('[data-close-history-modal]').forEach((button) => {
                button.addEventListener('click', closeModal);
            });

            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.hidden) {
                    closeModal();
                }
            });

            const oldFormMode = @json(old('form_mode'));
            const oldSensorId = @json(old('sensor_log_id'));
            const hasValidationErrors = @json($errors->any());

            if (hasValidationErrors && oldFormMode === 'edit' && oldSensorId) {
                const editButton = Array.from(document.querySelectorAll('[data-edit-sensor]'))
                    .find((button) => button.dataset.id === String(oldSensorId));

                if (editButton) {
                    prepareEdit(editButton, true);
                } else {
                    form.action = form.dataset.updateUrlTemplate.replace('__ID__', encodeURIComponent(oldSensorId));
                    methodField.name = '_method';
                    methodField.value = 'PUT';
                    title.textContent = 'Edit Data Sensor';
                    submit.textContent = 'Simpan Perubahan';
                    showModal();
                }
            } else if (hasValidationErrors && oldFormMode === 'create') {
                prepareCreate(false);
            }
        })();
    </script>
@endpush
