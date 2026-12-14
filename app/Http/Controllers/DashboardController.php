<?php

namespace App\Http\Controllers;

use App\Models\NewsEvent;
use App\Models\SensorLog;
use App\Models\User;
use App\Services\AeroNovaMLService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $latestSensorLog = SensorLog::query()
            ->where('user_id', $user->id)
            ->latestReceived()
            ->first();
        $isOnline = $latestSensorLog?->isOnline() ?? false;

        return view('home', [
            'isOnline' => $isOnline,
            'deviceName' => Cache::get(
                $user->deviceCacheKey('esp_device_name'),
                'Air Purifier AeroNova v1',
            ),
            'newsEvents' => NewsEvent::query()->with('author')->latest()->limit(3)->get(),
        ]);
    }

    public function mlClassification(AeroNovaMLService $mlService): JsonResponse
    {
        $sensorLog = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->first();

        return response()->json($mlService->getAirClassification(
            $sensorLog === null ? [] : [
                'temperature' => $sensorLog->temperature,
                'humidity' => $sensorLog->humidity,
                'distance' => $sensorLog->distance,
                'gas_level' => $sensorLog->gas_level,
            ],
        ));
    }

    public function mlForecast(AeroNovaMLService $mlService): JsonResponse
    {
        $sensorHistory = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->limit(10)
            ->get([
                'temperature',
                'humidity',
                'gas_level',
                'created_at',
                'waktu_mulai',
                'waktu_selesai',
                'durasi_detik',
            ])
            ->reverse()
            ->values()
            ->map(static function (SensorLog $sensorLog): array {
                return [
                    'temperature' => $sensorLog->temperature,
                    'humidity' => $sensorLog->humidity,
                    'gas_level' => $sensorLog->gas_level,
                    'waktu' => $sensorLog->receivedAt()?->toIso8601String() ?? '',
                    'waktu_mulai' => $sensorLog->waktu_mulai?->toIso8601String() ?? '',
                    'waktu_selesai' => $sensorLog->receivedAt()?->toIso8601String() ?? '',
                    'durasi_detik' => $sensorLog->durasi_detik,
                ];
            })
            ->all();

        return response()->json($mlService->getPollutionForecast($sensorHistory));
    }
}
