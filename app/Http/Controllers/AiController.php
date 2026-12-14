<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AiController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $latestSensorLog = SensorLog::query()
            ->where('user_id', $user->id)
            ->latestReceived()
            ->first();

        return view('ai-assistant', [
            'telemetry' => $this->buildTelemetry($latestSensorLog),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['sometimes', 'array', 'max:6'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:10000'],
        ]);

        $latestSensorLog = SensorLog::query()
            ->where('user_id', $user->id)
            ->latestReceived()
            ->first();
        $telemetry = $this->buildTelemetry($latestSensorLog);
        $isOnline = $latestSensorLog?->isOnline() ?? false;
        $cachedSchedules = Cache::get($user->deviceCacheKey('esp_live_schedules'), '');
        $activeSchedules = is_string($cachedSchedules)
            ? $this->formatActiveSchedules($cachedSchedules)
            : 'Data jadwal tidak tersedia.';
        $systemPrompt = $this->buildSystemPrompt($telemetry, $isOnline, $activeSchedules);
        $history = array_map(
            static fn (array $message): array => [
                'role' => $message['role'],
                'content' => $message['content'],
            ],
            $validated['history'] ?? [],
        );

        try {
            $baseUrl = rtrim((string) config('services.local_ai.url'), '/');
            $model = (string) config('services.local_ai.model', 'auto');

            if ($model === 'auto') {
                $model = Http::timeout(3)
                    ->get($baseUrl.'/models')
                    ->throw()
                    ->json('data.0.id');

                if (! is_string($model) || $model === '') {
                    throw new \RuntimeException('LM Studio tidak memiliki model aktif.');
                }
            }

            $reply = Http::timeout(45)
                ->post($baseUrl.'/chat/completions', [
                    'model' => $model,
                    'messages' => array_merge(
                        [['role' => 'system', 'content' => $systemPrompt]],
                        $history,
                        [['role' => 'user', 'content' => $validated['message']]],
                    ),
                    'temperature' => 0.7,
                    'max_tokens' => 500,
                ])
                ->throw()
                ->json('choices.0.message.content');

            if (! is_string($reply) || trim($reply) === '') {
                throw new \RuntimeException('LM Studio mengembalikan balasan kosong.');
            }
        } catch (\Exception $exception) {
            Log::warning('Local AI request failed; returning the sensor-based fallback.', [
                'exception' => $exception->getMessage(),
            ]);

            $reply = $this->buildReply($validated['message'], $telemetry)
                ."\n\nCatatan: Balasan ini berasal dari mode cadangan karena server LM Studio belum aktif.";
        }

        return response()->json(['reply' => $reply]);
    }

    /**
     * @return array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string,
     *     last_updated: string
     * }
     */
    private function buildTelemetry(?SensorLog $sensorLog): array
    {
        $updatedAt = $sensorLog?->receivedAt()?->format('d/m/Y H:i:s') ?? 'Belum tersedia';

        return [
            'has_data' => $sensorLog !== null,
            'temperature' => $sensorLog?->temperature,
            'humidity' => $sensorLog?->humidity,
            'gas_level' => $sensorLog?->gas_level,
            'distance' => $sensorLog?->distance,
            'fan_status' => $sensorLog === null ? 'Belum tersedia' : ($sensorLog->relay_status ? 'ON' : 'OFF'),
            'updated_at' => $updatedAt,
            'last_updated' => $updatedAt,
        ];
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string,
     *     last_updated: string
     * } $telemetry
     */
    private function buildSystemPrompt(array $telemetry, bool $isOnline, string $activeSchedules): string
    {
        $fanStatus = match ($telemetry['fan_status']) {
            'ON' => 'menyala',
            'OFF' => 'tidak menyala',
            default => 'belum diketahui',
        };

        return "Kamu adalah AeroNova AI dari AeroNova IoT (Team ZERO), asisten untuk membantu kenyamanan udara di rumah.\n"
            ."Gunakan bahasa Indonesia sehari-hari yang hangat, sopan, jelas, dan mudah dipahami. Hindari istilah teknis kecuali pengguna menanyakannya secara spesifik. Jelaskan angka dengan gambaran kondisi yang mudah dimengerti, jangan sekadar mengulang angka.\n"
            ."Kamu boleh menanggapi sapaan, obrolan ringan, atau pertanyaan umum secara natural. Tetap ringkas, maksimal 2-3 paragraf pendek, jangan melantur, dan kaitkan dengan kenyamanan udara hanya bila relevan.\n"
            ."Untuk pertanyaan tentang ruangan, jadikan data terkini di bawah sebagai acuan utama. Jangan mengarang data. Jika data belum tersedia, sampaikan dengan jujur. Pembacaan polusi hanya panduan umum, bukan diagnosis kesehatan atau sertifikasi kualitas udara.\n\n"
            ."Kondisi ruangan terkini:\n"
            ."- Suhu: {$this->formatSensorValue($telemetry['temperature'])} °C ({$this->describeTemperature($telemetry['temperature'])})\n"
            ."- Kelembaban: {$this->formatSensorValue($telemetry['humidity'])}% ({$this->describeHumidity($telemetry['humidity'])})\n"
            ."- Kualitas udara: {$this->describeAirQuality($telemetry['gas_level'])}\n"
            ."- Status kipas: {$fanStatus}\n"
            .'- Status koneksi alat: '.($isOnline ? 'Online' : 'Offline')."\n"
            ."- Jarak pandang HC-SR04: {$this->formatSensorValue($telemetry['distance'], 0)} cm\n"
            ."- Jadwal kipas aktif: {$activeSchedules}\n"
            ."- Data diperbarui: {$telemetry['updated_at']}";
    }

    private function describeTemperature(mixed $temperature): string
    {
        if (! is_numeric($temperature)) {
            return 'pembacaan belum tersedia';
        }

        if ($temperature < 22) {
            return 'terasa sejuk';
        }

        if ($temperature <= 28) {
            return 'umumnya terasa nyaman';
        }

        return 'ruangan terasa hangat';
    }

    private function describeHumidity(mixed $humidity): string
    {
        if (! is_numeric($humidity)) {
            return 'pembacaan belum tersedia';
        }

        if ($humidity < 40) {
            return 'udara cenderung kering';
        }

        if ($humidity <= 70) {
            return 'umumnya cukup nyaman';
        }

        return 'ruangan terasa agak lembap';
    }

    private function describeAirQuality(mixed $gasLevel): string
    {
        if (! is_numeric($gasLevel)) {
            return 'pembacaan polusi belum tersedia';
        }

        $reading = $this->formatSensorValue($gasLevel, 0);

        if ($gasLevel > 1500) {
            return "pembacaan tinggi ({$reading} ppm), dapat menandakan asap atau polusi; kipas penyaring disarankan menyala";
        }

        if ($gasLevel > 750) {
            return "pembacaan mulai meningkat ({$reading} ppm), jadi jaga sirkulasi udara dan pantau kondisinya";
        }

        return "pembacaan rendah ({$reading} ppm), udara cenderung lebih bersih dan segar";
    }

    private function formatActiveSchedules(string $schedules): string
    {
        if (trim($schedules) === '') {
            return 'Tidak ada jadwal aktif.';
        }

        $activeSchedules = [];

        foreach (explode(';', $schedules) as $schedule) {
            $parts = array_map('trim', explode('|', $schedule));

            if (count($parts) >= 3 && $parts[0] === '1') {
                $activeSchedules[] = "Pukul {$parts[1]}: kipas {$parts[2]}";
            }
        }

        return $activeSchedules === []
            ? 'Tidak ada jadwal aktif.'
            : implode('; ', $activeSchedules);
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildReply(string $message, array $telemetry): string
    {
        $question = strtolower(trim($message));
        $specificationQuestion = $this->containsAnyKeyword($question, [
            'spesifikasi',
            'alat',
            'perangkat',
            'komponen',
            'sensor',
            'aeronova',
            'cara kerja',
            'team',
            'zero',
        ]);

        if (! $telemetry['has_data']) {
            if ($specificationQuestion) {
                return $this->buildSpecificationReply().' Perangkat belum mengirimkan data sensor, jadi pembacaan terkini belum tersedia.';
            }

            return 'Perangkat Air Purifier AeroNova v1 belum mengirimkan data sensor. Pastikan ESP32-S3 terhubung dan mengirim telemetri, lalu coba lagi.';
        }

        if ($this->containsAnyKeyword($question, ['suhu', 'panas', 'dingin', 'temperatur', 'derajat', 'dht'])) {
            return $this->buildTemperatureReply($telemetry);
        }

        if ($this->containsAnyKeyword($question, ['lembab', 'lembap', 'kelembab', 'kelemab', 'humidity', 'kering', 'basah'])) {
            return $this->buildHumidityReply($telemetry);
        }

        if ($this->containsAnyKeyword($question, ['udara', 'sehat', 'kualitas', 'gas', 'asap', 'polusi', 'bahaya', 'aman', 'mq', 'bersih', 'kotor'])) {
            return $this->buildAirQualityReply($telemetry);
        }

        $hasFanTopic = $this->containsAnyKeyword($question, [
            'kipas',
            'relay',
            'nyala',
            'hidup',
            'mati',
            'otomatis',
            'manual',
            'kerja',
            'on',
            'off',
        ]);

        if (str_contains($question, 'cara kerja')
            && ! $this->containsAnyKeyword($question, ['kipas', 'relay', 'otomatis', 'manual'])) {
            $hasFanTopic = false;
        }

        if ($hasFanTopic) {
            return $this->buildFanReply($telemetry);
        }

        if ($this->containsAnyKeyword($question, ['jarak', 'tangan', 'ultrasonik', 'hc-sr04', 'hcsr', 'sensor jarak', 'cm'])) {
            return $this->buildDistanceReply($telemetry);
        }

        if ($specificationQuestion) {
            return $this->buildSpecificationReply().' '.$this->buildTelemetrySnapshot($telemetry);
        }

        return $this->buildTelemetryReport($telemetry);
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildTemperatureReply(array $telemetry): string
    {
        $temperature = $telemetry['temperature'];

        if (! is_numeric($temperature)) {
            return 'Data suhu dari DHT11 belum tersedia. Periksa sensor dan koneksi ESP32-S3.';
        }

        if ($temperature < 22) {
            $comfort = 'Sejuk/Dingin';
            $advice = 'Jika terasa terlalu dingin, atur ventilasi atau sumber pendingin agar ruangan lebih nyaman.';
        } elseif ($temperature <= 28) {
            $comfort = 'Ideal & Nyaman';
            $advice = 'Pertahankan sirkulasi udara yang baik agar kenyamanan ruangan terjaga.';
        } else {
            $comfort = 'Hangat/Panas';
            $advice = 'Coba tambah ventilasi atau pendinginan ruangan; AeroNova membantu menyaring udara, bukan menurunkan suhu.';
        }

        return sprintf(
            'Suhu terbaru %s °C (%s). %s Data diterima %s.',
            $this->formatSensorValue($temperature),
            $comfort,
            $advice,
            $telemetry['updated_at'],
        );
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildHumidityReply(array $telemetry): string
    {
        $humidity = $telemetry['humidity'];

        if (! is_numeric($humidity)) {
            return 'Data kelembaban dari DHT11 belum tersedia. Periksa sensor dan koneksi ESP32-S3.';
        }

        if ($humidity < 40) {
            $status = 'Terlalu Kering';
            $advice = 'Jaga sirkulasi udara dan pertimbangkan menjaga kelembaban ruangan pada tingkat nyaman.';
        } elseif ($humidity <= 70) {
            $status = 'Ideal & Sehat';
            $advice = 'Pertahankan ventilasi ruangan agar kondisinya tetap nyaman.';
        } else {
            $status = 'Lembab/Rawan Jamur';
            $advice = 'Tingkatkan ventilasi dan periksa area yang lembab untuk mencegah pertumbuhan jamur.';
        }

        return sprintf(
            'Kelembaban terbaru %s%% (%s). %s Data diterima %s.',
            $this->formatSensorValue($humidity),
            $status,
            $advice,
            $telemetry['updated_at'],
        );
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildAirQualityReply(array $telemetry): string
    {
        $gasLevel = $telemetry['gas_level'];

        if (! is_numeric($gasLevel)) {
            return 'Data gas/asap MQ-2 belum tersedia. Periksa sensor dan koneksi ESP32-S3.';
        }

        if ($gasLevel > 1500) {
            $status = 'Bahaya Asap';
            $advice = 'Buka ventilasi, jauhi sumber asap/gas, dan periksa sumber polutan.';
        } elseif ($gasLevel > 750) {
            $status = 'Waspada';
            $advice = 'Pantau pembacaan dan jaga sirkulasi udara; nilai ini mendekati ambang bahaya proyek 1500 ppm.';
        } else {
            $status = 'Sangat Sehat';
            $advice = 'Pembacaan MQ-2 masih rendah terhadap ambang proyek, tetapi sensor ini tidak mengukur semua jenis polutan.';
        }

        return sprintf(
            'Gas/asap MQ-2 terbaru %s ppm (ambang bahaya proyek >1500 ppm). Status udara: %s. Kipas saat ini %s. %s Data diterima %s.',
            $this->formatSensorValue($gasLevel, 0),
            $status,
            $telemetry['fan_status'],
            $advice,
            $telemetry['updated_at'],
        );
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildFanReply(array $telemetry): string
    {
        return sprintf(
            'Status kipas saat ini %s. Mode otomatis menyalakan kipas jika HC-SR04 mendeteksi tangan pada jarak <= 2 cm atau MQ-2 membaca gas/asap >1500 ppm. Kipas juga dapat dikendalikan manual melalui menu Kendali Perangkat. Data diterima %s.',
            $telemetry['fan_status'],
            $telemetry['updated_at'],
        );
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildDistanceReply(array $telemetry): string
    {
        $distance = $telemetry['distance'];

        if (! is_numeric($distance)) {
            return 'Data jarak pandang dari HC-SR04 belum tersedia. Periksa sensor dan koneksi ESP32-S3.';
        }

        $gestureStatus = $distance <= 2
            ? 'Jarak pandang ini memenuhi pemicu gesture (<= 2 cm).'
            : 'Jarak pandang ini belum memenuhi pemicu gesture (<= 2 cm).';

        return sprintf(
            'HC-SR04 membaca jarak pandang %s cm. %s Kipas otomatis juga dapat aktif jika MQ-2 melewati 1500 ppm.',
            $this->formatSensorValue($distance, 0),
            $gestureStatus,
        );
    }

    private function buildSpecificationReply(): string
    {
        return 'Air Purifier AeroNova v1 buatan Team ZERO memakai ESP32-S3 dalam Client Mode, sensor DHT11 untuk suhu/kelembaban, MQ-2 untuk gas/asap, HC-SR04 untuk jarak pandang/gesture, Dual Channel Relay untuk kendali beban, OLED SSD1306 128x64, serta backend Laravel dan database MySQL.';
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildTelemetrySnapshot(array $telemetry): string
    {
        return sprintf(
            'Data terbaru: suhu %s °C, kelembaban %s%%, gas MQ-2 %s ppm, jarak pandang %s cm, kipas %s (diperbarui %s).',
            $this->formatSensorValue($telemetry['temperature']),
            $this->formatSensorValue($telemetry['humidity']),
            $this->formatSensorValue($telemetry['gas_level'], 0),
            $this->formatSensorValue($telemetry['distance'], 0),
            $telemetry['fan_status'],
            $telemetry['updated_at'],
        );
    }

    /**
     * @param array{
     *     has_data: bool,
     *     temperature: float|null,
     *     humidity: float|null,
     *     gas_level: int|null,
     *     distance: int|null,
     *     fan_status: string,
     *     updated_at: string
     * } $telemetry
     */
    private function buildTelemetryReport(array $telemetry): string
    {
        return "Laporan Ringkas Kondisi Perangkat AeroNova v1 Saat Ini:\n"
            ."- Suhu: {$this->formatSensorValue($telemetry['temperature'])} °C\n"
            ."- Kelembaban: {$this->formatSensorValue($telemetry['humidity'])}%\n"
            ."- Gas MQ-2: {$this->formatSensorValue($telemetry['gas_level'], 0)} ppm\n"
            ."- Jarak pandang HC-SR04: {$this->formatSensorValue($telemetry['distance'], 0)} cm\n"
            ."- Status kipas: {$telemetry['fan_status']}\n"
            ."- Pembaruan terakhir: {$telemetry['updated_at']}\n\n"
            .'Saya bisa membantu menjelaskan pembacaan sensor, otomatisasi kipas, atau spesifikasi AeroNova v1.';
    }

    private function formatSensorValue(mixed $value, int $precision = 1): string
    {
        if (! is_numeric($value)) {
            return 'Belum tersedia';
        }

        $formatted = number_format((float) $value, $precision, '.', '');

        return $precision === 0 ? $formatted : rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * @param  list<string>  $keywords
     */
    private function containsAnyKeyword(string $message, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($keyword === 'hcsr' && str_contains(str_replace(['-', ' '], '', $message), 'hcsr')) {
                return true;
            }

            if ($keyword === 'gas') {
                $pattern = '/(?<![\pL\pN])gas(?:nya)?(?![\pL\pN])/u';

                if (preg_match($pattern, $message) === 1) {
                    return true;
                }

                continue;
            }

            if ($keyword === 'mq') {
                $pattern = '/(?<![\pL\pN])mq(?:-?2)?(?![\pL\pN])/u';

                if (preg_match($pattern, $message) === 1) {
                    return true;
                }

                continue;
            }

            if (in_array($keyword, ['on', 'off', 'cm'], true)) {
                $pattern = '/(?<![\pL\pN])'.preg_quote($keyword, '/').'(?![\pL\pN])/u';

                if (preg_match($pattern, $message) === 1) {
                    return true;
                }

                continue;
            }

            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
