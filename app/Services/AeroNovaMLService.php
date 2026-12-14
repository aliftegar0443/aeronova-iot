<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class AeroNovaMLService
{
    private const AIR_CATEGORIES = [
        'Aman',
        'Pengap / Lembap',
        'Waspada Asap',
        'Berbahaya',
    ];

    /**
     * @param  array<string, mixed>  $sensorData
     * @return array<string, mixed>
     */
    public function getAirClassification(array $sensorData): array
    {
        $reading = $this->normalizeReading($sensorData);

        if ($reading === null) {
            return $this->fallbackClassification(null);
        }

        try {
            $result = $this->post('/predict/classification', $reading);

            if (
                ! in_array($result['status_kategori'] ?? null, self::AIR_CATEGORIES, true)
                || ! is_numeric($result['skor_kesehatan'] ?? null)
                || ! is_numeric($result['confidence'] ?? null)
                || ! is_string($result['alasan_singkat'] ?? null)
            ) {
                throw new UnexpectedValueException('Invalid classification response.');
            }

            return [
                'status_kategori' => $result['status_kategori'],
                'skor_kesehatan' => max(0, min(100, (float) $result['skor_kesehatan'])),
                'confidence' => max(0, min(1, (float) $result['confidence'])),
                'alasan_singkat' => $result['alasan_singkat'],
                'source' => 'ml',
            ];
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            $this->logFallback('/predict/classification', $exception);

            return $this->fallbackClassification($reading);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $sensorHistory
     * @return array<string, mixed>
     */
    public function getPollutionForecast(array $sensorHistory): array
    {
        $history = $this->normalizeHistory($sensorHistory);

        if ($history === []) {
            return $this->fallbackForecast([]);
        }

        try {
            $result = $this->post('/predict/forecast', ['history' => $history]);

            if (
                ! is_numeric($result['prediksi_15_menit'] ?? null)
                || ! is_numeric($result['prediksi_30_menit'] ?? null)
                || ! in_array($result['tren'] ?? null, ['Naik', 'Stabil', 'Turun'], true)
                || ! is_string($result['rekomendasi_dini'] ?? null)
            ) {
                throw new UnexpectedValueException('Invalid forecast response.');
            }

            return [
                'prediksi_15_menit' => max(0, min(3000, (float) $result['prediksi_15_menit'])),
                'prediksi_30_menit' => max(0, min(3000, (float) $result['prediksi_30_menit'])),
                'tren' => $result['tren'],
                'rekomendasi_dini' => $result['rekomendasi_dini'],
                'source' => 'ml',
            ];
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            $this->logFallback('/predict/forecast', $exception);

            return $this->fallbackForecast($history);
        }
    }

    /**
     * @param  array<string, mixed>  $currentSensor
     * @param  array<int, array<string, mixed>>  $recentLogs
     * @return array<string, mixed>
     */
    public function getAnomalyAndSchedule(array $currentSensor, array $recentLogs): array
    {
        $current = $this->normalizeReading($currentSensor);
        $logs = $this->normalizeLogs($recentLogs);

        if ($current === null) {
            return $this->fallbackAnomalyAndSchedule(null, $logs);
        }

        try {
            $result = $this->post('/predict/anomaly-schedule', [
                'current' => $current,
                'logs' => $logs,
            ]);
            $schedule = $result['rekomendasi_jadwal'] ?? null;

            if (
                ! is_bool($result['is_anomaly'] ?? null)
                || ! is_string($result['pesan_anomali'] ?? null)
                || ! is_array($schedule)
                || ! is_numeric($schedule['jam_mulai'] ?? null)
                || ! is_numeric($schedule['jam_selesai'] ?? null)
            ) {
                throw new UnexpectedValueException('Invalid anomaly response.');
            }

            return [
                'is_anomaly' => $result['is_anomaly'],
                'pesan_anomali' => $result['pesan_anomali'],
                'rekomendasi_jadwal' => [
                    'jam_mulai' => (((int) $schedule['jam_mulai'] % 24) + 24) % 24,
                    'jam_selesai' => (((int) $schedule['jam_selesai'] % 24) + 24) % 24,
                    'alasan' => is_string($schedule['alasan'] ?? null)
                        ? $schedule['alasan']
                        : 'Jadwal disusun berdasarkan pola kadar asap tertinggi.',
                ],
                'source' => 'ml',
            ];
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            $this->logFallback('/predict/anomaly-schedule', $exception);

            return $this->fallbackAnomalyAndSchedule($current, $logs);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $endpoint, array $payload): array
    {
        $timeout = max(1, (int) config('services.ml_service.timeout', 3));
        $url = rtrim((string) config('services.ml_service.url', 'http://127.0.0.1:5001'), '/');
        $result = Http::connectTimeout(1)
            ->timeout($timeout)
            ->post($url.$endpoint, $payload)
            ->throw()
            ->json();

        if (! is_array($result)) {
            throw new UnexpectedValueException('ML service returned a non-JSON response.');
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $reading
     * @return array<string, float>|null
     */
    private function normalizeReading(array $reading): ?array
    {
        $smoke = $this->number($reading, 'kadar_asap', 'gas_level', 'g');
        $temperature = $this->number($reading, 'suhu', 'temperature', 't');
        $humidity = $this->number($reading, 'kelembapan', 'humidity', 'h');
        $distance = $this->number($reading, 'jarak_pandang', 'distance', 'd');

        if ($smoke === null || $temperature === null || $humidity === null || $distance === null) {
            return null;
        }

        return [
            'kadar_asap' => $smoke,
            'suhu' => $temperature,
            'kelembapan' => $humidity,
            'jarak_pandang' => $distance,
        ];
    }

    /**
     * @param  array<string, mixed>  $reading
     */
    private function number(array $reading, string ...$keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($reading[$key]) && is_numeric($reading[$key])) {
                return (float) $reading[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $history
     * @return array<int, array{kadar_asap: float, suhu: float, kelembapan: float, waktu: string, waktu_mulai: string, waktu_selesai: string, durasi_detik: int}>
     */
    private function normalizeHistory(array $history): array
    {
        return array_values(array_filter(array_map(function (array $reading): ?array {
            $smoke = $this->number($reading, 'kadar_asap', 'gas_level', 'g');

            if ($smoke === null) {
                return null;
            }

            $endTime = (string) ($reading['waktu_selesai'] ?? $reading['waktu'] ?? $reading['created_at'] ?? '');

            return [
                'kadar_asap' => $smoke,
                'suhu' => $this->number($reading, 'suhu', 'temperature', 't') ?? 0,
                'kelembapan' => $this->number($reading, 'kelembapan', 'humidity', 'h') ?? 0,
                'waktu' => $endTime,
                'waktu_mulai' => (string) ($reading['waktu_mulai'] ?? ''),
                'waktu_selesai' => $endTime,
                'durasi_detik' => max(0, (int) ($this->number($reading, 'durasi_detik') ?? 0)),
            ];
        }, $history)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $logs
     * @return array<int, array{jam: int, kadar_asap: float, aksi_kipas: string}>
     */
    private function normalizeLogs(array $logs): array
    {
        return array_values(array_filter(array_map(function (array $log): ?array {
            $smoke = $this->number($log, 'kadar_asap', 'gas_level', 'g');

            if ($smoke === null) {
                return null;
            }

            $hour = $log['jam'] ?? null;
            if (! is_numeric($hour) && is_string($log['created_at'] ?? null) && $log['created_at'] !== '') {
                $timestamp = strtotime($log['created_at']);
                if ($timestamp === false) {
                    return null;
                }

                $hour = date('G', $timestamp);
            }
            if (! is_numeric($hour) || (int) $hour < 0 || (int) $hour > 23) {
                return null;
            }

            return [
                'jam' => ((int) $hour) % 24,
                'kadar_asap' => $smoke,
                'aksi_kipas' => (string) ($log['aksi_kipas'] ?? (
                    ! empty($log['relay_status']) ? 'ON' : 'OFF'
                )),
            ];
        }, $logs)));
    }

    /**
     * @param  array<string, float>|null  $reading
     * @return array<string, mixed>
     */
    private function fallbackClassification(?array $reading): array
    {
        if ($reading === null) {
            return [
                'status_kategori' => 'Belum ada data',
                'skor_kesehatan' => 0,
                'confidence' => 0,
                'alasan_singkat' => 'Belum ada pembacaan sensor untuk menganalisis kualitas udara.',
                'source' => 'fallback',
            ];
        }

        $smoke = $reading['kadar_asap'];
        $temperature = $reading['suhu'];
        $humidity = $reading['kelembapan'];
        $distance = $reading['jarak_pandang'];
        $smokeRisk = $smoke / 3000 * 75;
        $temperatureRisk = max(0, ($temperature - 32) * 3);
        $humidityRisk = max(0, $humidity - 75);
        $healthScore = max(0, min(100, 100 - max($smokeRisk, $temperatureRisk, $humidityRisk)));

        if ($smoke >= 1500 || ($smoke >= 1000 && $distance <= 30)) {
            $category = 'Berbahaya';
            $reason = 'Kadar asap tinggi; aktifkan kipas dan kurangi paparan udara.';
        } elseif ($smoke >= 600 || $distance <= 10) {
            $category = 'Waspada Asap';
            $reason = 'Kadar asap meningkat; tingkatkan ventilasi dan pantau sensor.';
        } elseif ($temperature >= 32 || $humidity >= 75) {
            $category = 'Pengap / Lembap';
            $reason = 'Suhu atau kelembapan tinggi dapat membuat ruangan terasa pengap.';
        } else {
            $category = 'Aman';
            $reason = 'Kadar asap dan kondisi sensor menunjukkan udara relatif aman.';
        }

        return [
            'status_kategori' => $category,
            'skor_kesehatan' => round($healthScore, 1),
            'confidence' => 0.65,
            'alasan_singkat' => $reason,
            'source' => 'fallback',
        ];
    }

    /**
     * @param  array<int, array{kadar_asap: float, suhu: float, kelembapan: float, waktu: string, waktu_mulai: string, waktu_selesai: string, durasi_detik: int}>  $history
     * @return array<string, mixed>
     */
    private function fallbackForecast(array $history): array
    {
        $readings = $this->resampleHistory($history);

        if ($readings === []) {
            return [
                'prediksi_15_menit' => 0,
                'prediksi_30_menit' => 0,
                'tren' => 'Stabil',
                'rekomendasi_dini' => 'Belum ada riwayat sensor untuk membuat prediksi.',
                'source' => 'fallback',
            ];
        }

        $latest = (float) end($readings);
        $slope = 0.0;
        $count = count($readings);

        if ($count > 1) {
            $meanPosition = ($count - 1) / 2;
            $meanReading = array_sum($readings) / $count;
            $numerator = 0.0;
            $denominator = 0.0;

            foreach ($readings as $index => $value) {
                $positionDelta = $index - $meanPosition;
                $numerator += $positionDelta * ((float) $value - $meanReading);
                $denominator += $positionDelta ** 2;
            }

            $slope = $denominator === 0.0 ? 0.0 : $numerator / $denominator;
        }

        $prediction15 = max(0, min(3000, $latest + ($slope * 3)));
        $prediction30 = max(0, min(3000, $latest + ($slope * 6)));
        $difference = $prediction30 - $latest;
        $margin = max(25, $latest * 0.03);

        if ($difference > $margin) {
            $trend = 'Naik';
            $recommendation = 'Polusi diperkirakan meningkat; aktifkan kipas dan pantau kadar asap.';
        } elseif ($difference < -$margin) {
            $trend = 'Turun';
            $recommendation = 'Polusi diperkirakan menurun; lanjutkan pemantauan sensor.';
        } else {
            $trend = 'Stabil';
            $recommendation = 'Polusi diperkirakan stabil; pertahankan ventilasi saat ini.';
        }

        if ($prediction15 >= 1500) {
            $recommendation = 'Kadar polusi diperkirakan tinggi; aktifkan kipas dan batasi paparan.';
        }

        return [
            'prediksi_15_menit' => round($prediction15, 1),
            'prediksi_30_menit' => round($prediction30, 1),
            'tren' => $trend,
            'rekomendasi_dini' => $recommendation,
            'source' => 'fallback',
        ];
    }

    /**
     * @param  array<int, array{kadar_asap: float, durasi_detik?: int, waktu_mulai?: string, waktu_selesai?: string}>  $history
     * @return list<float>
     */
    private function resampleHistory(array $history): array
    {
        $durations = array_map(static function (array $reading): float {
            $duration = max(0, (float) ($reading['durasi_detik'] ?? 0));

            if ($duration === 0.0 && ($reading['waktu_mulai'] ?? '') !== '' && ($reading['waktu_selesai'] ?? '') !== '') {
                $start = strtotime($reading['waktu_mulai']);
                $end = strtotime($reading['waktu_selesai']);

                if ($start !== false && $end !== false) {
                    $duration = max(0, (float) ($end - $start));
                }
            }

            return max(1.5, $duration);
        }, $history);
        $totalDuration = array_sum($durations);
        $windowStart = max(0, $totalDuration - 15);
        $windowDuration = $totalDuration - $windowStart;
        $samples = [];

        for ($sampleIndex = 0; $sampleIndex < 10; $sampleIndex++) {
            $position = $windowStart + (($sampleIndex + 0.5) / 10) * $windowDuration;
            $elapsed = 0.0;

            foreach ($history as $index => $reading) {
                $elapsed += $durations[$index];

                if ($position <= $elapsed) {
                    $samples[] = (float) $reading['kadar_asap'];
                    break;
                }
            }
        }

        return $samples;
    }

    /**
     * @param  array<string, float>|null  $current
     * @param  array<int, array{jam: int, kadar_asap: float, aksi_kipas: string}>  $logs
     * @return array<string, mixed>
     */
    private function fallbackAnomalyAndSchedule(?array $current, array $logs): array
    {
        $reasons = [];

        if ($current === null) {
            $message = 'Belum ada data sensor untuk memeriksa anomali.';
        } else {
            if ($current['suhu'] === 0.0 && $current['kelembapan'] === 0.0) {
                $reasons[] = 'Suhu 0°C dan kelembapan 0% mengindikasikan kemungkinan error sensor.';
            }
            if ($current['kadar_asap'] < 0 || $current['kadar_asap'] > 3000) {
                $reasons[] = 'Kadar asap berada di luar rentang sensor.';
            }
            if ($current['suhu'] < 15 || $current['suhu'] > 45) {
                $reasons[] = 'Suhu berada di luar rentang sensor.';
            }
            if ($current['kelembapan'] < 20 || $current['kelembapan'] > 95) {
                $reasons[] = 'Kelembapan berada di luar rentang sensor.';
            }
            if ($current['jarak_pandang'] < 2 || $current['jarak_pandang'] > 200) {
                $reasons[] = 'Jarak berada di luar rentang sensor.';
            }

            $previousReadings = array_column($logs, 'kadar_asap');
            if ($previousReadings !== []) {
                sort($previousReadings);
                $middle = intdiv(count($previousReadings), 2);
                $baseline = count($previousReadings) % 2 === 0
                    ? ((float) $previousReadings[$middle - 1] + (float) $previousReadings[$middle]) / 2
                    : (float) $previousReadings[$middle];

                if (abs($current['kadar_asap'] - $baseline) > max(1000, $baseline * 3)) {
                    $reasons[] = 'Lonjakan kadar asap tidak wajar dibandingkan riwayat sensor.';
                }
            }

            $message = $reasons === []
                ? 'Pembacaan sensor masih dalam pola normal.'
                : implode(' ', $reasons);
        }

        return [
            'is_anomaly' => $reasons !== [],
            'pesan_anomali' => $message,
            'rekomendasi_jadwal' => $this->fallbackSchedule($logs),
            'source' => 'fallback',
        ];
    }

    /**
     * @param  array<int, array{jam: int, kadar_asap: float, aksi_kipas: string}>  $logs
     * @return array{jam_mulai: int, jam_selesai: int, alasan: string}
     */
    private function fallbackSchedule(array $logs): array
    {
        if ($logs === []) {
            return [
                'jam_mulai' => 8,
                'jam_selesai' => 10,
                'alasan' => 'Belum ada log; gunakan jadwal awal sambil mengumpulkan data.',
            ];
        }

        $hourlyReadings = [];
        foreach ($logs as $log) {
            $hourlyReadings[$log['jam']][] = $log['kadar_asap'];
        }

        $hourlyAverages = array_map(
            static fn (array $readings): float => array_sum($readings) / count($readings),
            $hourlyReadings,
        );
        $peakHour = (int) array_search(max($hourlyAverages), $hourlyAverages, true);

        return [
            'jam_mulai' => ($peakHour + 23) % 24,
            'jam_selesai' => ($peakHour + 2) % 24,
            'alasan' => sprintf(
                'Jadwal mencakup periode sekitar jam %02d, saat rata-rata kadar asap tertinggi pada log.',
                $peakHour,
            ),
        ];
    }

    private function logFallback(string $endpoint, ConnectionException|RequestException|UnexpectedValueException $exception): void
    {
        Log::warning('AeroNova ML service unavailable; using rule-based analysis.', [
            'endpoint' => $endpoint,
            'exception' => $exception::class,
        ]);
    }
}
