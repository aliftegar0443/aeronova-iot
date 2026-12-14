@extends('layouts.app')

@section('title', 'Overview · AeroNova IoT')

@push('styles')
    <style>
        .dashboard-news{margin-top:36px}.dashboard-news .news-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.dashboard-news .news-card{overflow:hidden;border:1px solid rgba(148,163,184,.13);border-radius:15px;background:rgba(17,24,39,.8)}.dashboard-news .news-card-image{display:block;width:100%;height:145px;object-fit:cover;background:#142332}.dashboard-news .news-card-placeholder{display:grid;place-items:center;background:radial-gradient(circle,rgba(45,212,191,.16),transparent 62%),#142332}.dashboard-news .news-card-placeholder svg{width:58px;height:58px}.dashboard-news .news-card-body{padding:14px}.dashboard-news .news-card-meta{display:flex;justify-content:space-between;gap:8px;color:#94a3b8;font-size:9px}.dashboard-news .news-badge{padding:4px 8px;border:1px solid rgba(45,212,191,.22);border-radius:99px;background:rgba(45,212,191,.08);color:#89eee1;font-weight:700}.dashboard-news .news-card h3{margin-top:12px;font-size:12px}.dashboard-news .news-card-body>p{margin-top:8px;color:#94a3b8;font-size:10px;line-height:1.7}.dashboard-news .news-card-link{display:block;margin-top:12px;color:#74e0d3;font-size:10px}.dashboard-news .news-empty{grid-column:1/-1;padding:20px;border:1px dashed #29384b;border-radius:12px;color:#94a3b8;font-size:11px;text-align:center}.ml-health-grid{grid-template-columns:repeat(3,minmax(0,1fr))}@media(max-width:900px){.ml-health-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:620px){.ml-health-grid{grid-template-columns:1fr}}@media(max-width:760px){.dashboard-news .news-grid{grid-template-columns:1fr 1fr}}@media(max-width:500px){.dashboard-news .news-grid{grid-template-columns:1fr}}
    </style>
@endpush

@section('content')
    <section class="hero-banner">
        <div class="hero-copy">
            <p class="eyebrow"><span class="online-dot"></span> AeroNova Command Center</p>
            <h1 class="hero-title"><span id="greeting-prefix">Selamat datang,</span><br>{{ auth()->user()->name }}</h1>
            <p>Selamat datang di pusat kendali kualitas udara dan perangkat IoT AeroNova. Pantau kondisi sistem dan akses fitur utama Anda.</p>
        </div>
        <div class="hero-status-stack">
            <div class="hero-clock-card">
                <p class="hero-clock-label">Waktu saat ini</p>
                <time class="hero-clock" id="hero-clock" aria-live="off">--:--:--</time>
            </div>
            <p
                class="device-connection-badge hero-device-status {{ $isOnline ? 'is-online' : 'is-offline' }}"
                id="hero-device-status"
                role="status"
                aria-live="polite"
            >
                <span class="device-connection-dot" aria-hidden="true"></span>
                <span id="hero-device-status-text">{{ $isOnline ? 'ALAT ONLINE ('.$deviceName.')' : 'ALAT OFFLINE (Terputus)' }}</span>
            </p>
        </div>
    </section>

    <section class="health-grid" aria-label="Ringkasan kondisi sistem">
        <article class="health-card glass-panel" id="home-air-health">
            <span class="health-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v5.3c0 4.6 3.2 7.8 7.5 9.7 4.3-1.9 7.5-5.1 7.5-9.7V6L12 3z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/></svg>
            </span>
            <div>
                <h2>System Health Status</h2>
                <p class="health-value" id="home-air-status">Menunggu data</p>
                <p class="health-detail" id="home-air-detail">Menghubungkan ke sensor udara...</p>
            </div>
        </article>

        <article class="health-card glass-panel device-status-card">
            <span class="health-icon cyan" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-3-2.5-5-7-1-9 4 2 2 6.5 1 9z"/><path d="M12 12c2.5-3 7-5 9-1-2 4-6.5 2-9 1z"/><path d="M12 12c3 2.5 5 7 1 9-4-2-2-6.5-1-9z"/><path d="M12 12c-2.5 3-7 5-9 1 2-4 6.5-2 9-1z"/><circle cx="12" cy="12" r="2"/></svg>
            </span>
            <span
                class="device-connection-badge device-status-badge {{ $isOnline ? 'is-online' : 'is-offline' }}"
                id="home-device-card-status"
                role="status"
                aria-live="polite"
            >
                <span class="device-connection-dot" aria-hidden="true"></span>
                <span id="home-device-card-status-text">{{ $isOnline ? 'ONLINE' : 'OFFLINE' }}</span>
            </span>
            <div>
                <h2>Status Perangkat</h2>
                <p class="health-value" id="home-fan-status">Memuat kipas...</p>
                <p class="health-detail" id="home-device-detail">{{ $isOnline ? 'Status diperbarui langsung dari sensor.' : 'Menunggu koneksi ESP32-S3...' }}</p>
            </div>
        </article>
    </section>

    <section class="health-grid ml-health-grid" aria-label="Analisis kualitas udara berbasis machine learning">
        <article class="health-card glass-panel">
            <div>
                <h2>AI Air Quality Classification</h2>
                <p class="health-value" id="ml-classification-category">Memuat analisis...</p>
                <div class="ml-classification-badges">
                    <span class="ml-classification-badge" id="ml-classification-score">Skor kesehatan: --/100</span>
                    <span class="ml-classification-badge confidence" id="ml-classification-confidence">Keyakinan: --%</span>
                </div>
                <p class="health-detail" id="ml-classification-reason">Menunggu analisis sensor.</p>
            </div>
        </article>

        <article class="health-card glass-panel">
            <div>
                <h2>Prediksi Polusi</h2>
                <p class="health-value" id="ml-forecast-trend">Memuat prediksi...</p>
                <p class="health-detail" id="ml-forecast-detail">15 menit: -- ppm · 30 menit: -- ppm</p>
            </div>
        </article>

        <article class="health-card glass-panel">
            <div>
                <h2>Anomali &amp; Jadwal Kipas</h2>
                <p class="health-value" id="ml-anomaly-status">Memuat analisis...</p>
                <p class="health-detail" id="ml-anomaly-detail">Jadwal rekomendasi: --</p>
            </div>
        </article>
    </section>

    <section class="section-heading">
        <div>
            <h2>Jelajahi AeroNova</h2>
            <p>Akses cepat ke fitur pemantauan dan kendali.</p>
        </div>
        <p class="live-note" id="home-data-status">Menunggu data sensor...</p>
    </section>

    <section class="shortcut-grid" aria-label="Navigasi fitur utama">
        <a class="shortcut-card" href="{{ route('monitoring') }}">
            <span class="shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
            </span>
            <h3>Live Monitoring</h3>
            <p>Pantau kualitas udara dan pembacaan sensor secara real-time.</p>
            <span class="shortcut-arrow" aria-hidden="true">↗</span>
        </a>

        <a class="shortcut-card" href="{{ route('control') }}">
            <span class="shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.9.3l-.1.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.6-1l-.2.1-2.9-1.7.1-.2a1.7 1.7 0 0 0-.3-1.9l-.1-.1v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.6l-.1-.2 1.7-2.9.2.1a1.7 1.7 0 0 0 1.9-.3l.1-.1h3.4l.1.2a1.7 1.7 0 0 0 1.6 1l.2-.1 2.9 1.7-.1.2a1.7 1.7 0 0 0 .3 1.9l.1.1z"/></svg>
            </span>
            <h3>Kendali Perangkat</h3>
            <p>Kirim perintah kipas dan lihat riwayat aktivitas terbaru.</p>
            <span class="shortcut-arrow" aria-hidden="true">↗</span>
        </a>

        <a class="shortcut-card" href="{{ route('analytics') }}">
            <span class="shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/></svg>
            </span>
            <h3>Grafik &amp; Analitik</h3>
            <p>Lihat pola suhu dan kelembaban selama sesi berlangsung.</p>
            <span class="shortcut-arrow" aria-hidden="true">↗</span>
        </a>
    </section>

    <section class="dashboard-news">
        <div class="section-heading">
            <div>
                <h2>Berita &amp; Event Terkini</h2>
                <p>Informasi dan agenda terbaru dari Admin AeroNova.</p>
            </div>
        </div>
        @include('news.cards', ['newsEvents' => $newsEvents])
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const endpoints = [
                @json(route('ml.forecast')),
                @json(route('ml.anomaly-schedule')),
            ];
            const formatNumber = (value) => Number(value).toLocaleString('id-ID', {
                maximumFractionDigits: 1,
            });
            const setText = (id, value) => {
                const element = document.getElementById(id);
                if (element) {
                    element.textContent = value;
                }
            };

            const refreshPredictions = async () => {
                try {
                    const responses = await Promise.all(endpoints.map((url) => fetch(url, {
                        headers: { Accept: 'application/json' },
                    })));
                    if (responses.some((response) => !response.ok)) {
                        throw new Error('Analisis ML tidak dapat dimuat.');
                    }

                    const [forecast, anomaly] = await Promise.all(
                        responses.map((response) => response.json()),
                    );
                    const forecastSource = forecast.source === 'fallback'
                        ? ' (analisis cadangan)'
                        : '';
                    const anomalySource = anomaly.source === 'fallback'
                        ? ' (analisis cadangan)'
                        : '';
                    const schedule = anomaly.rekomendasi_jadwal;

                    setText('ml-forecast-trend', `Tren ${forecast.tren}${forecastSource}`);
                    setText(
                        'ml-forecast-detail',
                        `15 menit: ${formatNumber(forecast.prediksi_15_menit)} ppm · 30 menit: ${formatNumber(forecast.prediksi_30_menit)} ppm · ${forecast.rekomendasi_dini}`,
                    );
                    setText(
                        'ml-anomaly-status',
                        `${anomaly.is_anomaly ? 'Anomali terdeteksi' : 'Tidak ada anomali'}${anomalySource} · ${anomaly.pesan_anomali}`,
                    );
                    setText(
                        'ml-anomaly-detail',
                        `Jadwal kipas: ${String(schedule.jam_mulai).padStart(2, '0')}:00–${String(schedule.jam_selesai).padStart(2, '0')}:00 · ${schedule.alasan}`,
                    );
                } catch (error) {
                    setText('ml-forecast-trend', 'Prediksi sementara tidak tersedia');
                    setText('ml-forecast-detail', 'Prediksi akan diperbarui otomatis saat layanan kembali.');
                    setText('ml-anomaly-status', 'Analisis sementara tidak tersedia');
                    setText('ml-anomaly-detail', 'Jadwal akan diperbarui otomatis saat layanan kembali.');
                    console.error('Pembaruan analisis ML gagal.', error);
                }
            };

            refreshPredictions();
            window.setInterval(refreshPredictions, 10000);
        })();
    </script>
@endpush
