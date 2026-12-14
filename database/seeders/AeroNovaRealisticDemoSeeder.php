<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AeroNovaRealisticDemoSeeder extends Seeder
{
    private const CACHE_KEY_PREFIX = 'aeronova:demo-seeder:sensor-log-ids:';

    public function run(): void
    {
        if (! Schema::hasTable('sensor_logs') || ! Schema::hasColumn('sensor_logs', 'user_id')) {
            throw new RuntimeException('The sensor_logs table must have a user_id column before seeding demo data.');
        }

        $user = User::query()
            ->where('name', 'like', '%Alif Tegar Cahyadi%')
            ->first() ?? User::query()->first();

        if ($user === null) {
            throw new RuntimeException('No user is available to own the demo sensor data.');
        }

        if (! is_string($user->device_api_key) || ! preg_match('/\Aanv_[A-Za-z0-9]{32}\z/', $user->device_api_key)) {
            $user->regenerateDeviceApiKey();
            $user->refresh();
        }

        $cache = Cache::store('database');
        $cacheKey = self::CACHE_KEY_PREFIX.$user->getKey();
        $rows = $this->buildRows(now());

        DB::transaction(function () use ($cache, $cacheKey, $rows, $user): void {
            $previousIds = $cache->get($cacheKey, []);

            if (is_array($previousIds) && $previousIds !== []) {
                $user->sensorLogs()->whereKey($previousIds)->delete();
            }

            $createdIds = [];

            foreach ($rows as $row) {
                $createdIds[] = $user->sensorLogs()->create($row)->getKey();
            }

            $cache->forever($cacheKey, $createdIds);
        });

        $this->command?->info(sprintf(
            'Seeded %d realistic sensor intervals for %s (user #%s).',
            count($rows),
            $user->name,
            $user->getKey(),
        ));
    }

    /**
     * @return list<array<string, bool|int|float|Carbon>>
     */
    private function buildRows(Carbon $now): array
    {
        $today = $now->copy()->startOfDay();
        $rows = [
            ...$this->buildDayRows($today->copy()->subDays(2), 2),
            ...$this->buildDayRows($today->copy()->subDay(), 1, true),
        ];

        $latestTime = $now->copy()->subMinutes(2);
        $trendStart = $latestTime->copy()->subMinutes(135);
        $earlyStart = $today->copy()->setTime(0, 30);
        $earlyEnd = $trendStart->copy()->subMinutes(15);
        $spanSeconds = max(0, $earlyEnd->getTimestamp() - $earlyStart->getTimestamp());

        for ($index = 0; $index < 12; $index++) {
            $fraction = $index / 11;
            $end = $earlyStart->copy()->addSeconds((int) round($spanSeconds * $fraction));
            $hour = (int) $end->format('G');

            $rows[] = $this->makeRow(
                $end,
                300 + ($index % 6) * 300,
                $this->readingForHour($hour, 0),
            );
        }

        $gasTrend = [115, 130, 145, 160, 175, 190, 205, 220, 235, 245];

        foreach ($gasTrend as $index => $gasLevel) {
            $end = $trendStart->copy()->addMinutes($index * 15);
            $rows[] = $this->makeRow($end, 900, [
                'temperature' => round(29.35 + ($index * 0.05), 1),
                'humidity' => 74,
                'distance' => 75,
                'gas_level' => $gasLevel,
                'relay_status' => $gasLevel >= 220,
            ]);
        }

        return $rows;
    }

    /**
     * @return list<array<string, bool|int|float|Carbon>>
     */
    private function buildDayRows(Carbon $date, int $dayOffset, bool $includeAnomalies = false): array
    {
        $rows = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $end = $date->copy()->setTime($hour, 30);
            $reading = $this->readingForHour($hour, $dayOffset);

            if ($includeAnomalies && in_array($hour, [22, 23], true)) {
                $reading = [
                    'temperature' => 0,
                    'humidity' => 0,
                    'distance' => 0,
                    'gas_level' => 15,
                    'relay_status' => false,
                ];
            }

            $rows[] = $this->makeRow($end, 300 + ($hour % 6) * 300, $reading);
        }

        return $rows;
    }

    /**
     * @return array{temperature: float, humidity: int, distance: int, gas_level: int, relay_status: bool}
     */
    private function readingForHour(int $hour, int $dayOffset): array
    {
        if ($hour >= 5 && $hour <= 9) {
            return [
                'temperature' => round(25 + (($hour + $dayOffset * 2) % 6) * 0.45, 1),
                'humidity' => 78 + (($hour + $dayOffset * 2) % 11),
                'distance' => 85 + (($hour * 9 + $dayOffset * 5) % 56),
                'gas_level' => 45 + (($hour * 11 + $dayOffset * 7) % 66),
                'relay_status' => false,
            ];
        }

        if ($hour >= 10 && $hour <= 15) {
            $temperature = round(30.5 + (($hour + $dayOffset * 3) % 10) * 0.4, 1);
            $humidity = 60 + (($hour * 2 + $dayOffset) % 13);

            return [
                'temperature' => $temperature,
                'humidity' => $humidity,
                'distance' => 90 + (($hour * 7 + $dayOffset * 3) % 61),
                'gas_level' => 90 + (($hour * 13 + $dayOffset * 9) % 91),
                'relay_status' => $hour === 14 || ($temperature >= 33 && $humidity >= 68),
            ];
        }

        if ($hour >= 16 && $hour <= 19) {
            $spikes = [
                1 => [17 => 1240, 19 => 1510],
                2 => [18 => 1080],
            ];
            $gasLevel = $spikes[$dayOffset][$hour] ?? (260 + (($hour - 16) * 110) + (($dayOffset * 19) % 70));

            return [
                'temperature' => round(28.5 + (($hour + $dayOffset) % 7) * 0.5, 1),
                'humidity' => 68 + (($hour + $dayOffset * 2) % 12),
                'distance' => 40 + (($hour * 13 + $dayOffset * 11) % 81),
                'gas_level' => $gasLevel,
                'relay_status' => $gasLevel >= 600,
            ];
        }

        return [
            'temperature' => round(26 + (($hour + $dayOffset * 2) % 5) * 0.5, 1),
            'humidity' => 74 + (($hour * 3 + $dayOffset) % 12),
            'distance' => 85 + (($hour * 5 + $dayOffset * 7) % 56),
            'gas_level' => 55 + (($hour * 7 + $dayOffset * 11) % 76),
            'relay_status' => false,
        ];
    }

    /**
     * @param  array{temperature: float|int, humidity: int, distance: int, gas_level: int, relay_status: bool}  $reading
     * @return array<string, bool|int|float|Carbon>
     */
    private function makeRow(Carbon $end, int $durationSeconds, array $reading): array
    {
        return [
            ...$reading,
            'waktu_mulai' => $end->copy()->subSeconds($durationSeconds),
            'waktu_selesai' => $end,
            'durasi_detik' => $durationSeconds,
        ];
    }
}
