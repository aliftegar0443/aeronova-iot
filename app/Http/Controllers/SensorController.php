<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\User;
use App\Services\AeroNovaMLService;
use App\Services\ScheduleCompactCodec;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use UnexpectedValueException;

class SensorController extends Controller
{
    public function showControl(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);
        $isOnline = $this->isDeviceOnline($user->id);

        return view('control', [
            'isOnline' => $isOnline,
            'autoMode' => (bool) Cache::get($user->deviceCacheKey('esp_live_auto_mode'), true),
        ]);
    }

    public function store(Request $request, ScheduleCompactCodec $scheduleCodec): JsonResponse
    {
        $deviceUser = $this->deviceUser($request);
        $validated = $request->validate([
            't' => ['required_without:suhu', 'numeric', 'between:-40,125'],
            'suhu' => ['required_without:t', 'numeric', 'between:-40,125'],
            'h' => ['required_without:kelembapan', 'numeric', 'between:0,100'],
            'kelembapan' => ['required_without:h', 'numeric', 'between:0,100'],
            'd' => ['required_without:jarak_pandang', 'numeric', 'min:0'],
            'jarak_pandang' => ['required_without:d', 'numeric', 'min:0'],
            'g' => ['required_without:kadar_asap', 'numeric', 'min:0'],
            'kadar_asap' => ['required_without:g', 'numeric', 'min:0'],
            'r' => ['required_without:status_kipas', 'boolean'],
            'status_kipas' => ['required_without:r', 'boolean'],
            'device' => ['sometimes', 'string', 'max:255'],
            'hardware' => ['sometimes', 'string', 'max:255'],
            'sensors' => ['sometimes', 'string', 'max:1000'],
            'sched_ack' => ['sometimes', 'boolean'],
            'auto_mode' => ['sometimes', 'boolean'],
            'auto_ack' => ['sometimes', 'boolean'],
            'schedules' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000',
                function (string $attribute, mixed $value, Closure $fail) use ($scheduleCodec): void {
                    if ($value !== null && is_string($value) && ! $scheduleCodec->isValid($value)) {
                        $fail('The schedules field must use the ESP32 compact schedule format.');
                    }
                },
            ],
        ]);
        $reading = $this->normalizeSensorReading($validated);

        $now = now()->startOfSecond();
        [$sensorLog, $isNewInterval] = DB::transaction(function () use ($deviceUser, $reading, $now): array {
            $latest = SensorLog::query()
                ->where('user_id', $deviceUser->id)
                ->latestReceived()
                ->lockForUpdate()
                ->first();
            $lastSeen = $latest?->waktu_selesai;
            $canExtendInterval = $latest !== null
                && $lastSeen !== null
                && $lastSeen->greaterThanOrEqualTo($now->copy()->subSeconds(60))
                && $lastSeen->lessThanOrEqualTo($now)
                && $this->matchesDeadband($latest, $reading);

            if ($canExtendInterval) {
                $startTime = $latest->waktu_mulai ?? $latest->created_at ?? $now;
                $latest->forceFill([
                    'waktu_selesai' => $now,
                    'durasi_detik' => max(0, (int) $startTime->diffInSeconds($now)),
                ])->save();

                return [$latest, false];
            }

            return [$deviceUser->sensorLogs()->create([
                'temperature' => $reading['t'],
                'humidity' => $reading['h'],
                'distance' => $reading['d'],
                'gas_level' => $reading['g'],
                'relay_status' => $reading['r'],
                'waktu_mulai' => $now,
                'waktu_selesai' => $now,
                'durasi_detik' => 0,
            ]), true];
        });

        $cacheKey = fn (string $key): string => $deviceUser->deviceCacheKey($key);

        if (array_key_exists('schedules', $validated)) {
            Cache::put($cacheKey('esp_live_schedules'), $validated['schedules'] ?? '', 15);
        }

        if ((int) ($validated['sched_ack'] ?? 0) === 1) {
            Cache::forget($cacheKey('esp_schedule_command'));
        }

        $autoModeCacheKey = $cacheKey('esp_live_auto_mode');
        Cache::put(
            $autoModeCacheKey,
            (bool) ($validated['auto_mode'] ?? Cache::get($autoModeCacheKey, true)),
            15,
        );

        if ((int) ($validated['auto_ack'] ?? 0) === 1) {
            Cache::forget($cacheKey('esp_auto_mode_command'));
        }

        Cache::put($cacheKey('esp_device_name'), $request->input('device', 'Air Purifier AeroNova v1'), 60);
        Cache::put($cacheKey('esp_hardware'), $request->input('hardware', 'ESP32-S3 Dev Module (Client Mode)'), 60);
        Cache::put($cacheKey('esp_sensors'), $request->input('sensors', 'DHT11 (Suhu & Kelembaban), HC-SR04 (Jarak), MQ-2 (Gas/Asap), Dual Relay, OLED SSD1306'), 60);

        // Batasi maksimal 500 data terbaru di database
        $maxRecords = 500;
        $totalRecords = SensorLog::query()->where('user_id', $deviceUser->id)->count();

        if ($totalRecords > $maxRecords) {
            $excess = $totalRecords - $maxRecords;
            $oldestIds = SensorLog::query()
                ->where('user_id', $deviceUser->id)
                ->orderBy('id')
                ->limit($excess)
                ->pluck('id');

            SensorLog::query()
                ->where('user_id', $deviceUser->id)
                ->whereIn('id', $oldestIds)
                ->delete();
        }

        $fanStatus = $this->desiredFanStatus($deviceUser, $reading, $scheduleCodec);

        return response()->json([
            'status' => 'ok',
            'status_kipas' => $fanStatus,
            'message' => $isNewInterval
                ? 'Sensor reading saved.'
                : 'Sensor reading merged into the active interval.',
            'compressed' => ! $isNewInterval,
            'data' => $sensorLog,
        ]);
    }

    public function getLatest(Request $request): JsonResponse
    {
        $deviceUser = $this->deviceUser($request);
        $cacheKey = fn (string $key): string => $deviceUser->deviceCacheKey($key);
        $latest = SensorLog::query()
            ->where('user_id', $deviceUser->id)
            ->latestReceived()
            ->first();
        $lastSeen = $latest?->receivedAt();
        $isOnline = $latest?->isOnline() ?? false;
        $latestData = $latest?->toArray();

        if ($latestData !== null) {
            $latestData['created_at'] = $lastSeen?->toIso8601String();
            $latestData['waktu_mulai'] = $latest->waktu_mulai?->toIso8601String();
            $latestData['waktu_selesai'] = $lastSeen?->toIso8601String();
            $latestData['durasi_detik'] = $latest->durasi_detik;
        }

        $logs = SensorLog::query()
            ->where('user_id', $deviceUser->id)
            ->whereRaw(
                'relay_status <> (SELECT previous.relay_status FROM sensor_logs AS previous WHERE previous.user_id = sensor_logs.user_id AND previous.id = (SELECT MAX(earlier.id) FROM sensor_logs AS earlier WHERE earlier.user_id = sensor_logs.user_id AND earlier.id < sensor_logs.id))'
            )
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(static function (SensorLog $log): array {
                $receivedAt = $log->receivedAt();

                return [
                    ...$log->toArray(),
                    'created_at' => $receivedAt?->toIso8601String(),
                    'waktu_mulai' => $log->waktu_mulai?->toIso8601String(),
                    'waktu_selesai' => $receivedAt?->toIso8601String(),
                    'durasi_detik' => $log->durasi_detik,
                    't' => $log->temperature,
                    'h' => $log->humidity,
                    'd' => $log->distance,
                    'g' => $log->gas_level,
                    'r' => (int) $log->relay_status,
                    's' => (int) $log->relay_status,
                    'tm' => $receivedAt?->format('H:i:s'),
                ];
            })
            ->values();

        return response()->json([
            't' => $latest?->temperature ?? 0,
            'h' => $latest?->humidity ?? 0,
            'd' => $latest?->distance ?? 0,
            'g' => $latest?->gas_level ?? 0,
            'gas_level' => $latest?->gas_level ?? 0,
            'r' => (int) ($latest?->relay_status ?? false),
            'auto_mode' => (bool) Cache::get($cacheKey('esp_live_auto_mode'), true),
            'lv' => $latest?->id ?? 0,
            'waktu_mulai' => $latest?->waktu_mulai?->toIso8601String(),
            'waktu_selesai' => $lastSeen?->toIso8601String(),
            'durasi_detik' => $latest?->durasi_detik ?? 0,
            'is_online' => $isOnline,
            'last_seen' => $lastSeen?->format('d/m/Y H:i:s'),
            'device_name' => Cache::get($cacheKey('esp_device_name'), 'Air Purifier AeroNova v1'),
            'hardware_spec' => $isOnline
                ? Cache::get($cacheKey('esp_hardware'), 'ESP32-S3 Dev Module (Client Mode)')
                : 'Tidak terbaca (Menunggu perangkat terhubung)',
            'active_sensors' => $isOnline
                ? Cache::get($cacheKey('esp_sensors'), 'DHT11 (Suhu & Kelembaban), HC-SR04 (Jarak), MQ-2 (Gas/Asap), Dual Relay, OLED SSD1306')
                : 'Tidak terbaca (Menunggu perangkat terhubung)',
            'latest' => $latestData,
            'logs' => $logs,
        ]);
    }

    public function mlAnomalySchedule(AeroNovaMLService $mlService): JsonResponse
    {
        $latest = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->first();
        $recentLogs = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->limit(24)
            ->get(['gas_level', 'relay_status', 'created_at', 'waktu_mulai', 'waktu_selesai', 'durasi_detik'])
            ->map(static function (SensorLog $log): array {
                return [
                    'gas_level' => $log->gas_level,
                    'relay_status' => $log->relay_status,
                    'created_at' => $log->receivedAt()?->toIso8601String() ?? '',
                    'durasi_detik' => $log->durasi_detik,
                ];
            })
            ->all();

        return response()->json($mlService->getAnomalyAndSchedule(
            $latest === null ? [] : [
                'temperature' => $latest->temperature,
                'humidity' => $latest->humidity,
                'distance' => $latest->distance,
                'gas_level' => $latest->gas_level,
            ],
            $recentLogs,
        ));
    }

    public function toggleRelay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'state' => ['required_without:relay_status', 'boolean'],
            'relay_status' => ['required_without:state', 'boolean'],
        ]);

        $relayStatus = (bool) ($validated['state'] ?? $validated['relay_status']);
        $command = $relayStatus ? 'ON' : 'OFF';
        $deviceUser = $this->deviceUser($request);

        Cache::put($deviceUser->deviceCacheKey('relay_command'), $command, 300);

        return response()->json([
            'success' => true,
            'command' => $command,
        ]);
    }

    public function getCommand(Request $request): Response
    {
        $deviceUser = $this->deviceUser($request);
        $command = Cache::get($deviceUser->deviceCacheKey('relay_command'), 'AUTO');

        return response($command, 200)
            ->header('Content-Type', 'text/plain');
    }

    public function getAutoMode(Request $request): JsonResponse
    {
        $deviceUser = $this->deviceUser($request);
        $cacheKey = $deviceUser->deviceCacheKey('esp_auto_mode_command');

        return response()->json([
            'has_command' => Cache::has($cacheKey),
            'value' => Cache::get($cacheKey, '1'),
        ]);
    }

    public function toggleAutoMode(): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        if (! $this->isDeviceOnline($user->id)) {
            return redirect()
                ->route('control')
                ->with('error', 'Gagal: Perangkat ESP32-S3 harus terhubung untuk mengubah pengaturan di memori perangkat.');
        }

        $autoModeCacheKey = $user->deviceCacheKey('esp_live_auto_mode');
        $commandCacheKey = $user->deviceCacheKey('esp_auto_mode_command');
        $autoModeEnabled = ! (bool) Cache::get($autoModeCacheKey, true);

        Cache::put($commandCacheKey, $autoModeEnabled ? '1' : '0', 30);
        Cache::put($autoModeCacheKey, $autoModeEnabled, 15);

        return redirect()
            ->route('control')
            ->with('status', $autoModeEnabled
                ? 'Mode otomatis sensor diaktifkan.'
                : 'Mode otomatis sensor dinonaktifkan.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{t: float, h: float, d: int, g: int, r: bool}
     */
    private function normalizeSensorReading(array $validated): array
    {
        return [
            't' => (float) ($validated['t'] ?? $validated['suhu']),
            'h' => (float) ($validated['h'] ?? $validated['kelembapan']),
            'd' => (int) round((float) ($validated['d'] ?? $validated['jarak_pandang'])),
            'g' => (int) round((float) ($validated['g'] ?? $validated['kadar_asap'])),
            'r' => (bool) ($validated['r'] ?? $validated['status_kipas']),
        ];
    }

    /**
     * @param  array{t: float, h: float, d: int, g: int, r: bool}  $reading
     */
    private function desiredFanStatus(User $user, array $reading, ScheduleCompactCodec $scheduleCodec): bool
    {
        $relayCommand = Cache::get($user->deviceCacheKey('relay_command'), 'AUTO');

        if ($relayCommand === 'ON') {
            return true;
        }

        if ($relayCommand === 'OFF') {
            return false;
        }

        $automaticMode = (bool) Cache::get($user->deviceCacheKey('esp_live_auto_mode'), true);
        $automaticSafetyStatus = $reading['d'] <= 2 || $reading['g'] > 1500;

        if ($automaticMode && $automaticSafetyStatus) {
            return true;
        }

        $scheduledStatus = $this->scheduledFanStatus($user, $scheduleCodec);

        if ($scheduledStatus !== null) {
            return $scheduledStatus;
        }

        return $automaticMode ? $automaticSafetyStatus : $reading['r'];
    }

    private function scheduledFanStatus(User $user, ScheduleCompactCodec $scheduleCodec): ?bool
    {
        $compact = Cache::get($user->deviceCacheKey('esp_live_schedules'), '');

        if (! is_string($compact)) {
            throw new UnexpectedValueException('Cached ESP32 schedule data must be a compact string.');
        }

        $enabledSchedules = array_values(array_filter(
            $scheduleCodec->parse($compact),
            static fn (array $schedule): bool => $schedule['enabled'],
        ));

        if ($enabledSchedules === []) {
            return null;
        }

        $currentTime = now()->format('H:i');
        $activeSchedule = $enabledSchedules[array_key_last($enabledSchedules)];

        foreach ($enabledSchedules as $schedule) {
            if ($schedule['time'] > $currentTime) {
                break;
            }

            $activeSchedule = $schedule;
        }

        return $activeSchedule['action'] === 'ON';
    }

    /**
     * @param  array{t: int|float, h: int|float, d: int, g: int, r: bool|int|string}  $reading
     */
    private function matchesDeadband(SensorLog $previous, array $reading): bool
    {
        return abs($previous->gas_level - (int) $reading['g']) <= 2
            && round(abs($previous->temperature - (float) $reading['t']), 6) <= 0.3
            && round(abs($previous->humidity - (float) $reading['h']), 6) <= 1
            && abs($previous->distance - (int) $reading['d']) <= 2
            && $previous->relay_status === (bool) $reading['r'];
    }

    private function deviceUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function isDeviceOnline(int $userId): bool
    {
        return SensorLog::query()
            ->where('user_id', $userId)
            ->latestReceived()
            ->first()
            ?->isOnline() ?? false;
    }
}
