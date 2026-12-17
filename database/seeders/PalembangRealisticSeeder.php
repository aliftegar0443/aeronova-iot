<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PalembangRealisticSeeder extends Seeder
{
    private const SENSOR_CACHE_KEY_PREFIX = 'aeronova:palembang-seeder:sensor-log-ids:';

    private const CONTROL_CACHE_KEY_PREFIX = 'aeronova:palembang-seeder:control-log-ids:';

    public function run(): void
    {
        if (! Schema::hasTable('sensor_logs')
            || ! Schema::hasColumn('sensor_logs', 'user_id')
            || ! Schema::hasTable('control_logs')
            || ! Schema::hasColumn('control_logs', 'user_id')) {
            throw new RuntimeException('The sensor_logs and control_logs tables must include a user_id column.');
        }

        $user = User::query()
            ->where('name', 'Alif Tegar Cahyadi')
            ->first() ?? User::query()->orderBy('id')->first();

        if ($user === null) {
            throw new RuntimeException('No user is available to own the Palembang sensor data.');
        }

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $sensorRows = $this->buildSensorRows($today, Schema::hasColumn('sensor_logs', 'distance'));
        $controlRows = $this->buildControlRows($today);
        $cache = Cache::store('database');
        $sensorCacheKey = self::SENSOR_CACHE_KEY_PREFIX.$user->getKey();
        $controlCacheKey = self::CONTROL_CACHE_KEY_PREFIX.$user->getKey();

        DB::transaction(function () use ($cache, $controlCacheKey, $controlRows, $sensorCacheKey, $sensorRows, $user): void {
            $previousSensorIds = $cache->get($sensorCacheKey, []);
            $previousControlIds = $cache->get($controlCacheKey, []);

            if (is_array($previousSensorIds) && $previousSensorIds !== []) {
                $user->sensorLogs()->whereKey($previousSensorIds)->delete();
            }

            if (is_array($previousControlIds) && $previousControlIds !== []) {
                $user->controlLogs()->whereKey($previousControlIds)->delete();
            }

            $sensorIds = [];

            foreach ($sensorRows as $row) {
                $sensorIds[] = $user->sensorLogs()->create($row)->getKey();
            }

            $controlIds = [];

            foreach ($controlRows as $row) {
                $controlIds[] = $user->controlLogs()->create($row)->getKey();
            }

            $cache->forever($sensorCacheKey, $sensorIds);
            $cache->forever($controlCacheKey, $controlIds);
        });

        $this->command?->info(sprintf(
            'Seeded %d Palembang sensor intervals and %d fan control logs for %s (user #%s).',
            count($sensorRows),
            count($controlRows),
            $user->name,
            $user->getKey(),
        ));
    }

    /**
     * @return list<array<string, bool|int|float|Carbon>>
     */
    private function buildSensorRows(Carbon $today, bool $hasDistanceColumn): array
    {
        $anchors = $this->readingAnchors($today);
        $startsAt = $this->dateTimeAt($today, '06:00:00');
        $fanStartedAt = $this->dateTimeAt($today, '13:30:00');
        $fanStoppedAt = $this->dateTimeAt($today, '15:15:00');
        $rows = [];

        for ($elapsedSeconds = 450; $elapsedSeconds <= 54_000; $elapsedSeconds += 450) {
            $endsAt = $startsAt->copy()->addSeconds($elapsedSeconds);
            $reading = $this->readingAt($endsAt, $anchors);

            $row = [
                'temperature' => $reading['temperature'],
                'humidity' => $reading['humidity'],
                'gas_level' => $reading['gas_level'],
                'relay_status' => $endsAt->greaterThanOrEqualTo($fanStartedAt)
                    && $endsAt->lessThan($fanStoppedAt),
                'waktu_mulai' => $endsAt->copy()->subSeconds(450),
                'waktu_selesai' => $endsAt,
                'durasi_detik' => 450,
            ];

            if ($hasDistanceColumn) {
                $row['distance'] = 0;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return list<array{at: Carbon, temperature: float, humidity: int, gas_level: int}>
     */
    private function readingAnchors(Carbon $today): array
    {
        return [
            ['at' => $this->dateTimeAt($today, '06:00:00'), 'temperature' => 24.5, 'humidity' => 88, 'gas_level' => 65],
            ['at' => $this->dateTimeAt($today, '08:30:00'), 'temperature' => 27.5, 'humidity' => 78, 'gas_level' => 145],
            ['at' => $this->dateTimeAt($today, '08:37:30'), 'temperature' => 27.6, 'humidity' => 77, 'gas_level' => 150],
            ['at' => $this->dateTimeAt($today, '11:52:30'), 'temperature' => 32.2, 'humidity' => 64, 'gas_level' => 550],
            ['at' => $this->dateTimeAt($today, '12:00:00'), 'temperature' => 32.5, 'humidity' => 63, 'gas_level' => 650],
            ['at' => $this->dateTimeAt($today, '13:30:00'), 'temperature' => 34.2, 'humidity' => 59, 'gas_level' => 1530],
            ['at' => $this->dateTimeAt($today, '14:00:00'), 'temperature' => 34.8, 'humidity' => 57, 'gas_level' => 1680],
            ['at' => $this->dateTimeAt($today, '14:30:00'), 'temperature' => 34.6, 'humidity' => 55, 'gas_level' => 1600],
            ['at' => $this->dateTimeAt($today, '15:07:30'), 'temperature' => 33.2, 'humidity' => 61, 'gas_level' => 850],
            ['at' => $this->dateTimeAt($today, '15:15:00'), 'temperature' => 32.8, 'humidity' => 62, 'gas_level' => 650],
            ['at' => $this->dateTimeAt($today, '15:30:00'), 'temperature' => 31.5, 'humidity' => 63, 'gas_level' => 420],
            ['at' => $this->dateTimeAt($today, '15:37:30'), 'temperature' => 31.4, 'humidity' => 65, 'gas_level' => 280],
            ['at' => $this->dateTimeAt($today, '21:00:00'), 'temperature' => 26.8, 'humidity' => 83, 'gas_level' => 80],
        ];
    }

    /**
     * @param  list<array{at: Carbon, temperature: float, humidity: int, gas_level: int}>  $anchors
     * @return array{temperature: float, humidity: int, gas_level: int}
     */
    private function readingAt(Carbon $sampleAt, array $anchors): array
    {
        $left = $anchors[0];

        foreach (array_slice($anchors, 1) as $right) {
            if ($sampleAt->lessThanOrEqualTo($right['at'])) {
                $totalSeconds = $right['at']->getTimestamp() - $left['at']->getTimestamp();
                $elapsedSeconds = $sampleAt->getTimestamp() - $left['at']->getTimestamp();
                $fraction = $elapsedSeconds / $totalSeconds;

                return [
                    'temperature' => round(
                        $left['temperature'] + (($right['temperature'] - $left['temperature']) * $fraction),
                        1,
                    ),
                    'humidity' => (int) round(
                        $left['humidity'] + (($right['humidity'] - $left['humidity']) * $fraction),
                    ),
                    'gas_level' => (int) round(
                        $left['gas_level'] + (($right['gas_level'] - $left['gas_level']) * $fraction),
                    ),
                ];
            }

            $left = $right;
        }

        return [
            'temperature' => $left['temperature'],
            'humidity' => $left['humidity'],
            'gas_level' => $left['gas_level'],
        ];
    }

    private function dateTimeAt(Carbon $date, string $time): Carbon
    {
        [$hour, $minute, $second] = array_map('intval', explode(':', $time));

        return $date->copy()->setTime($hour, $minute, $second);
    }

    /**
     * @return list<array{aksi_kipas: string, sumber_perintah: string, waktu_perintah: Carbon}>
     */
    private function buildControlRows(Carbon $today): array
    {
        return [
            [
                'aksi_kipas' => 'ON',
                'sumber_perintah' => 'manual_web',
                'waktu_perintah' => $today->copy()->setTime(8, 8),
            ],
            [
                'aksi_kipas' => 'OFF',
                'sumber_perintah' => 'manual_web',
                'waktu_perintah' => $today->copy()->setTime(8, 14),
            ],
            [
                'aksi_kipas' => 'AUTO_ON',
                'sumber_perintah' => 'otomatis_sensor',
                'waktu_perintah' => $today->copy()->setTime(13, 30),
            ],
            [
                'aksi_kipas' => 'AUTO_OFF',
                'sumber_perintah' => 'otomatis_sensor',
                'waktu_perintah' => $today->copy()->setTime(15, 15),
            ],
        ];
    }
}
