@extends('layouts.app')

@section('title', 'Grafik & Analitik · AeroNova IoT')

@push('styles')
    <style>
        .analytics-ml-forecast {
            display: grid;
            grid-template-columns: minmax(0, 1fr) repeat(2, minmax(145px, 0.42fr));
            align-items: center;
            gap: 14px;
            margin-top: 20px;
            margin-bottom: 24px;
            padding: 20px 22px;
            border-color: rgba(56, 189, 248, 0.2);
            background:
                radial-gradient(circle at 90% 15%, rgba(56, 189, 248, 0.11), transparent 34%),
                linear-gradient(145deg, rgba(17, 24, 39, 0.94), rgba(15, 23, 42, 0.78));
        }

        .analytics-ml-forecast h2 {
            margin: 0;
            font-size: 13px;
        }

        .analytics-ml-forecast p {
            margin: 6px 0 0;
            color: #94a3b8;
            font-size: 10px;
            line-height: 1.7;
        }

        .analytics-ml-forecast .forecast-trend {
            color: #99f6e4;
            font-size: 12px;
            font-weight: 600;
        }

        .analytics-ml-forecast .forecast-value {
            padding: 10px 12px;
            border: 1px solid rgba(56, 189, 248, 0.15);
            border-radius: 12px;
            background: rgba(8, 15, 28, 0.5);
            color: #e0f2fe;
            font-size: 11px;
            font-variant-numeric: tabular-nums;
        }

        .analytics-ml-forecast .forecast-value span {
            display: block;
            margin-bottom: 4px;
            color: #7dd3fc;
            font-size: 9px;
        }

        .analytics-ml-forecast .forecast-warning {
            grid-column: 1 / -1;
            margin-top: 0;
            color: #fde68a;
        }

        .projection-legend-line {
            display: inline-block;
            width: 20px;
            border-top: 2px dashed #38bdf8;
            vertical-align: middle;
        }

        .analytics-grid {
            gap: 24px;
        }

        @media (max-width: 760px) {
            .analytics-ml-forecast {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .analytics-ml-forecast > div:first-child,
            .analytics-ml-forecast .forecast-warning {
                grid-column: 1 / -1;
            }
        }
    </style>
@endpush

@section('content')
    <header class="page-heading">
        <div>
            <p class="eyebrow">Session insights</p>
            <h1 class="page-title">Grafik &amp; Analitik</h1>
            <p class="page-subtitle">Riwayat interval telemetri tersimpan · status perangkat diperbarui setiap 2 detik</p>
        </div>
        <p class="live-note" id="analytics-data-status">Titik grafik mewakili interval telemetri; durasi sesi tersedia pada tooltip.</p>
    </header>

    <section class="analytics-ml-forecast glass-panel" aria-label="AI pollution forecasting" aria-live="polite">
        <div>
            <p class="eyebrow">AI forecasting</p>
            <h2>Prediksi Polusi 15 &amp; 30 Menit Mendatang (AI Forecasting)</h2>
            <p class="forecast-trend" id="analytics-ml-forecast-trend">Memuat tren...</p>
        </div>
        <p class="forecast-value">
            <span>Prediksi kadar asap</span>
            <strong id="analytics-ml-forecast-values">+15 menit: -- ppm · +30 menit: -- ppm</strong>
        </p>
        <p class="forecast-value">
            <span>Indikator proyeksi grafik</span>
            Garis putus-putus menunjukkan +15 dan +30 menit.
        </p>
        <p class="forecast-warning" id="analytics-ml-forecast-warning">Memuat peringatan dini...</p>
    </section>

    <section class="analytics-grid">
        <article class="chart-panel glass-panel">
            <div class="chart-heading">
                <div>
                    <h2>Fluktuasi Suhu Ruangan (°C)</h2>
                    <p>Tren suhu sesi ini · setiap titik mewakili satu interval tersimpan</p>
                </div>
                <div class="chart-legend" aria-label="Legenda grafik">
                    <span><i class="legend-dot"></i> Suhu ruangan</span>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="analytics-temperature-chart" aria-label="Grafik fluktuasi suhu ruangan dalam derajat Celsius" role="img"></canvas>
            </div>
        </article>

        <article class="chart-panel glass-panel">
            <div class="chart-heading">
                <div>
                    <h2>Fluktuasi Kelembaban Udara (%)</h2>
                    <p>Tren kelembaban sesi ini · durasi interval tersedia pada tooltip · skala 0–100%</p>
                </div>
                <div class="chart-legend" aria-label="Legenda grafik">
                    <span><i class="legend-dot cyan"></i> Kelembaban udara</span>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="analytics-humidity-chart" aria-label="Grafik fluktuasi kelembaban udara dalam persen" role="img"></canvas>
            </div>
        </article>

        <article class="chart-panel glass-panel">
            <div class="chart-heading">
                <div>
                    <h2>Fluktuasi Polusi Udara / Gas (MQ-2)</h2>
                    <p>Tren pembacaan polusi udara sesi ini · durasi interval tersedia pada tooltip</p>
                </div>
                <div class="chart-legend" aria-label="Legenda grafik">
                    <span><i class="legend-dot amber"></i> Polusi udara</span>
                    <span><i class="projection-legend-line"></i> Proyeksi AI</span>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="analytics-gas-chart" aria-label="Grafik fluktuasi polusi udara dalam ppm" role="img"></canvas>
            </div>
        </article>

        <div class="analytics-stats">
            <article class="analytic-stat glass-panel">
                <span>Suhu tertinggi sesi ini</span>
                <strong><span id="session-temp-max">--</span> <small>°C</small></strong>
            </article>
            <article class="analytic-stat glass-panel">
                <span>Suhu terendah sesi ini</span>
                <strong><span id="session-temp-min">--</span> <small>°C</small></strong>
            </article>
            <article class="analytic-stat glass-panel">
                <span>Kelembaban tertinggi</span>
                <strong><span id="session-humidity-max">--</span> <small>%</small></strong>
            </article>
            <article class="analytic-stat glass-panel">
                <span>Kelembaban terendah</span>
                <strong><span id="session-humidity-min">--</span> <small>%</small></strong>
            </article>
            <article class="analytic-stat glass-panel">
                <span>Polusi tertinggi (MQ-2)</span>
                <strong><span id="session-gas-max">--</span> <small>ppm</small></strong>
            </article>
            <article class="analytic-stat glass-panel">
                <span>Polusi terendah (MQ-2)</span>
                <strong><span id="session-gas-min">--</span> <small>ppm</small></strong>
            </article>
        </div>

        <script id="analytics-initial-logs" type="application/json">@json($initialLogs)</script>
    </section>
@endsection
