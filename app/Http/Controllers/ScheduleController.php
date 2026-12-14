<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\User;
use App\Services\ScheduleCompactCodec;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use UnexpectedValueException;

class ScheduleController extends Controller
{
    private const OFFLINE_WRITE_ERROR = 'Gagal: Perangkat ESP32-S3 harus terhubung untuk menulis memori flash.';

    public function __construct(private ScheduleCompactCodec $scheduleCodec) {}

    public function index(): View
    {
        $user = $this->authenticatedUser();
        $isOnline = $this->isDeviceOnline($user);
        $schedules = $isOnline ? $this->getLiveSchedules($user) : [];

        return view('schedule', [
            'schedules' => $schedules,
            'isOnline' => $isOnline,
            'activeScheduleCount' => count(array_filter(
                $schedules,
                static fn (array $schedule): bool => $schedule['enabled'],
            )),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser();
        $offlineResponse = $this->offlineResponse($user);
        if ($offlineResponse !== null) {
            return $offlineResponse;
        }

        $validated = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'action' => ['required', 'in:ON,OFF'],
        ]);

        $schedules = $this->getLiveSchedules($user);
        $schedules[] = [
            'time' => $validated['time'],
            'action' => $validated['action'],
            'enabled' => true,
        ];

        $this->queueSchedules($user, $schedules);

        return redirect()->route('schedule')
            ->with('status', 'Jadwal berhasil ditambahkan ke antrean ESP32-S3.');
    }

    public function toggle(string $id): RedirectResponse
    {
        $user = $this->authenticatedUser();
        $offlineResponse = $this->offlineResponse($user);
        if ($offlineResponse !== null) {
            return $offlineResponse;
        }

        $schedules = $this->getLiveSchedules($user);
        $scheduleIndex = array_search($id, array_column($schedules, 'id'), true);

        abort_if($scheduleIndex === false, 404);

        $schedules[$scheduleIndex]['enabled'] = ! $schedules[$scheduleIndex]['enabled'];
        $this->queueSchedules($user, $schedules);

        $status = $schedules[$scheduleIndex]['enabled']
            ? 'Jadwal berhasil diaktifkan.'
            : 'Jadwal berhasil dinonaktifkan.';

        return redirect()->route('schedule')->with('status', $status);
    }

    public function destroy(string $id): RedirectResponse
    {
        $user = $this->authenticatedUser();
        $offlineResponse = $this->offlineResponse($user);
        if ($offlineResponse !== null) {
            return $offlineResponse;
        }

        $schedules = $this->getLiveSchedules($user);
        $remainingSchedules = array_values(array_filter(
            $schedules,
            static fn (array $schedule): bool => $schedule['id'] !== $id,
        ));

        abort_if(count($remainingSchedules) === count($schedules), 404);

        $this->queueSchedules($user, $remainingSchedules);

        return redirect()->route('schedule')->with('status', 'Jadwal berhasil dihapus.');
    }

    public function clearAll(): RedirectResponse
    {
        $user = $this->authenticatedUser();
        $offlineResponse = $this->offlineResponse($user);
        if ($offlineResponse !== null) {
            return $offlineResponse;
        }

        $this->queueSchedules($user, []);

        return redirect()->route('schedule')->with('status', 'Semua jadwal berhasil diantrekan untuk dihapus.');
    }

    public function apiSchedule(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $commandCacheKey = $user->deviceCacheKey('esp_schedule_command');

        return response()->json([
            'has_command' => Cache::has($commandCacheKey),
            'compact' => Cache::get($commandCacheKey, ''),
        ]);
    }

    /**
     * @return list<array{id: string, time: string, action: 'ON'|'OFF', label: string, enabled: bool}>
     */
    private function getLiveSchedules(User $user): array
    {
        $compact = Cache::get($user->deviceCacheKey('esp_live_schedules'), '');

        if (! is_string($compact)) {
            throw new UnexpectedValueException('Cached ESP32 schedule data must be a compact string.');
        }

        return $this->scheduleCodec->parse($compact);
    }

    /**
     * @param  list<array{time: string, action: 'ON'|'OFF', enabled: bool, id?: string, label?: string}>  $schedules
     */
    private function sortSchedules(array $schedules): array
    {
        usort(
            $schedules,
            static fn (array $first, array $second): int => strcmp($first['time'], $second['time']),
        );

        return $schedules;
    }

    /**
     * @param  list<array{time: string, action: 'ON'|'OFF', enabled: bool, id?: string, label?: string}>  $schedules
     */
    private function queueSchedules(User $user, array $schedules): void
    {
        $compact = $this->scheduleCodec->encode($this->sortSchedules($schedules));

        Cache::put($user->deviceCacheKey('esp_schedule_command'), $compact, 30);
        Cache::put($user->deviceCacheKey('esp_live_schedules'), $compact, 15);
    }

    private function isDeviceOnline(User $user): bool
    {
        return SensorLog::query()
            ->where('user_id', $user->id)
            ->latestReceived()
            ->first()
            ?->isOnline() ?? false;
    }

    private function offlineResponse(User $user): ?RedirectResponse
    {
        if ($this->isDeviceOnline($user)) {
            return null;
        }

        return redirect()->route('schedule')->with('error', self::OFFLINE_WRITE_ERROR);
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
