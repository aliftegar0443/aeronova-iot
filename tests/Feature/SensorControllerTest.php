<?php

use App\Models\ControlLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->deviceUser = User::factory()->create();
    $this->withHeader('X-API-KEY', $this->deviceUser->device_api_key);
    Cache::forget('aeronova_schedules');
    Cache::forget('aeronova_schedule_dirty');
    Cache::forget($this->deviceUser->deviceCacheKey('esp_live_schedules'));
    Cache::forget($this->deviceUser->deviceCacheKey('esp_schedule_command'));
    Cache::forget($this->deviceUser->deviceCacheKey('esp_live_auto_mode'));
    Cache::forget($this->deviceUser->deviceCacheKey('esp_auto_mode_command'));
});

it('provides an unauthenticated API health check', function () {
    $this->getJson('/api/ping')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('message', 'AeroNova API siap menerima data ESP32')
        ->assertJsonStructure(['time']);
});

it('returns JSON for invalid device keys and logs incoming data without exposing the key', function () {
    Log::spy();

    $this->withHeader('X-API-KEY', 'invalid-secret')
        ->postJson('/api/sensor-data', [
            'api_key' => 'body-secret',
            'suhu' => 27.5,
        ])
        ->assertUnauthorized()
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('message', 'Invalid Device API Key');

    Log::shouldHaveReceived('info')
        ->once()
        ->with('ESP32 Payload:', Mockery::on(fn (array $context): bool => $context['payload'] === [
            'api_key' => '[REDACTED]',
            'suhu' => 27.5,
        ] && $context['api_key'] === 'inva...cret' && $context['ip'] === '127.0.0.1'));
});

it('stores sensor readings sent with the device payload keys', function () {
    Cache::forget($this->deviceUser->deviceCacheKey('esp_device_name'));

    $response = $this->postJson('/api/sensors', [
        't' => 25.5,
        'h' => 61.2,
        'g' => 870,
        'r' => 1,
        'device' => 'AeroNova ESP32-S3',
        'hardware' => 'ESP32-S3 Dev Module Rev B',
        'sensors' => 'DHT11 and MQ-2',
    ]);

    $response->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('status_kipas', false)
        ->assertJsonPath('data.temperature', 25.5)
        ->assertJsonPath('data.humidity', 61.2)
        ->assertJsonPath('data.suhu', 25.5)
        ->assertJsonPath('data.kelembapan', 61.2)
        ->assertJsonPath('data.kadar_asap', 870)
        ->assertJsonPath('data.gas_level', 870)
        ->assertJsonPath('data.relay_status', true);

    expect($response->json('data'))->not->toHaveKey('distance');
    $this->assertDatabaseHas('sensor_logs', [
        'temperature' => 25.5,
        'humidity' => 61.2,
        'distance' => 0,
        'gas_level' => 870,
        'relay_status' => true,
    ]);
    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_device_name')))->toBe('AeroNova ESP32-S3');
    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_hardware')))->toBe('ESP32-S3 Dev Module Rev B')
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_sensors')))->toBe('DHT11 and MQ-2');
    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeTrue();

    $this->getJson('/api/sensor/latest')
        ->assertOk()
        ->assertJsonPath('device_name', 'AeroNova ESP32-S3')
        ->assertJsonPath('hardware_spec', 'ESP32-S3 Dev Module Rev B')
        ->assertJsonPath('active_sensors', 'DHT11 and MQ-2');
});

it('stores sensor readings through the singular device endpoint', function () {
    Cache::forget($this->deviceUser->deviceCacheKey('esp_device_name'));

    $this->postJson('/api/sensor', [
        't' => 24.5,
        'h' => 50,
        'g' => 600,
        'r' => false,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false)
        ->assertJsonPath('data.temperature', 24.5)
        ->assertJsonPath('data.relay_status', false);

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_device_name')))->toBe('Air Purifier AeroNova v1');
    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_hardware')))->toBe('ESP32-S3 Dev Module (Client Mode)')
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_sensors')))->toBe('DHT11 (Suhu & Kelembaban), MQ-2 (Gas/Asap), Dual Relay, OLED SSD1306');

    $this->assertDatabaseHas('sensor_logs', [
        'temperature' => 24.5,
        'humidity' => 50,
        'distance' => 0,
        'gas_level' => 600,
        'relay_status' => false,
    ]);
});

it('accepts verbose ESP32-S3 payloads on both sensor upload aliases', function () {
    $payload = [
        'api_key' => ' '.$this->deviceUser->device_api_key.' ',
        'suhu' => 28.4,
        'kelembapan' => 71.2,
        'jarak_pandang' => 3.6,
        'kadar_asap' => 1400.5,
        'status_kipas' => 0,
    ];

    $this->withHeader('X-API-KEY', '')
        ->postJson('/api/sensor-data', $payload)
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('status_kipas', false)
        ->assertJsonPath('data.user_id', $this->deviceUser->id);

    $this->withHeader('X-API-KEY', $this->deviceUser->device_api_key)
        ->postJson('/api/data-udara', [
            ...$payload,
            'jarak_pandang' => 2.4,
            'kadar_asap' => 1502,
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('status_kipas', true)
        ->assertJsonPath('data.user_id', $this->deviceUser->id);

    $this->assertDatabaseHas('sensor_logs', [
        'user_id' => $this->deviceUser->id,
        'temperature' => 28.4,
        'humidity' => 71.2,
        'distance' => 0,
        'gas_level' => 1502,
        'relay_status' => false,
    ]);
});

it('accepts sensor uploads without distance and filters obsolete module metadata', function () {
    $response = $this->postJson('/api/sensor-data', [
        't' => 25,
        'h' => 50,
        'g' => 500,
        'r' => false,
        'sensors' => 'DHT11, HC-SR04 (Jarak), MQ-2',
    ])->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('status_kipas', false)
        ->assertJsonPath('data.kadar_asap', 500)
        ->assertJsonPath('data.suhu', 25)
        ->assertJsonPath('data.kelembapan', 50);

    expect($response->json('data'))->not->toHaveKey('distance');

    $this->assertDatabaseHas('sensor_logs', [
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 0,
        'gas_level' => 500,
    ]);

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_sensors')))
        ->toBe('DHT11, MQ-2');
});

it('prioritizes automatic sensor safety over schedules and otherwise follows the active schedule', function () {
    $this->travelTo('2026-12-08 10:00:00');
    Cache::put($this->deviceUser->deviceCacheKey('esp_live_auto_mode'), true, 15);

    $this->postJson('/api/sensor-data', [
        't' => 28,
        'h' => 70,
        'g' => 1600,
        'r' => false,
        'schedules' => '1|09:00|OFF;1|11:00|ON',
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);

    $this->postJson('/api/sensor-data', [
        't' => 28,
        'h' => 70,
        'g' => 500,
        'r' => false,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->postJson('/api/sensor-data', [
        't' => 28,
        'h' => 70,
        'g' => 500,
        'r' => false,
        'schedules' => '1|09:00|ON;1|11:00|OFF',
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);
});

it('uses temperature, humidity, and smoke thresholds for automatic fan safety', function () {
    foreach ([
        ['t' => 32, 'h' => 50, 'g' => 500],
        ['t' => 25, 'h' => 75, 'g' => 500],
        ['t' => 25, 'h' => 50, 'g' => 1501],
    ] as $reading) {
        $this->postJson('/api/sensor-data', [
            ...$reading,
            'r' => false,
        ])->assertOk()
            ->assertJsonPath('status_kipas', true);
    }
});

it('records automatic fan transitions once when the reported state changes', function () {
    $this->travelTo('2026-12-14 09:00:00');

    $this->postJson('/api/sensor-data', [
        't' => 28,
        'h' => 70,
        'g' => 500,
        'r' => false,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->assertDatabaseCount('control_logs', 0);
    $this->travel(2)->seconds();

    $this->postJson('/api/sensor-data', [
        't' => 32,
        'h' => 70,
        'g' => 500,
        'r' => true,
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);

    $this->assertDatabaseCount('control_logs', 1);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'AUTO_ON',
        'sumber_perintah' => 'otomatis_sensor',
    ]);

    $this->travel(2)->seconds();
    $this->postJson('/api/sensor-data', [
        't' => 32,
        'h' => 70,
        'g' => 500,
        'r' => true,
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);

    $this->assertDatabaseCount('control_logs', 1);
    $this->travel(2)->seconds();

    $this->postJson('/api/sensor-data', [
        't' => 28,
        'h' => 70,
        'g' => 500,
        'r' => false,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->assertDatabaseCount('control_logs', 2);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'AUTO_OFF',
        'sumber_perintah' => 'otomatis_sensor',
    ]);
});

it('records scheduled fan transitions only when the reported state changes', function () {
    $this->travelTo('2026-12-14 10:00:00');
    Cache::put($this->deviceUser->deviceCacheKey('esp_live_auto_mode'), false, 60);

    $payload = [
        't' => 28,
        'h' => 70,
        'g' => 500,
        'r' => false,
    ];

    $this->postJson('/api/sensor-data', $payload)
        ->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->travel(2)->seconds();
    $this->postJson('/api/sensor-data', [
        ...$payload,
        'r' => true,
        'schedules' => '1|09:00|ON',
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);

    $this->assertDatabaseCount('control_logs', 1);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'AUTO_ON',
        'sumber_perintah' => 'jadwal',
    ]);

    $this->travel(2)->seconds();
    $this->postJson('/api/sensor-data', [
        ...$payload,
        'r' => true,
    ])->assertOk()
        ->assertJsonPath('status_kipas', true);

    $this->assertDatabaseCount('control_logs', 1);
});

it('merges readings within the sensor deadbands into the active interval', function () {
    $this->travelTo(now()->startOfSecond());
    $startedAt = now();
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];

    $firstResponse = $this->postJson('/api/sensors', $payload)->assertOk();
    $this->travelTo($startedAt->copy()->addSeconds(3));

    $this->postJson('/api/sensors', [
        ...$payload,
        't' => 25.8,
        'h' => 61,
        'g' => 802,
    ])->assertOk()
        ->assertJsonPath('compressed', true)
        ->assertJsonPath('data.id', $firstResponse->json('data.id'))
        ->assertJsonPath('data.durasi_detik', 3);

    $this->assertDatabaseCount('sensor_logs', 1);
    $this->assertDatabaseHas('sensor_logs', [
        'id' => $firstResponse->json('data.id'),
        'temperature' => 25.5,
        'humidity' => 60,
        'distance' => 0,
        'gas_level' => 800,
        'waktu_mulai' => $startedAt->toDateTimeString(),
        'waktu_selesai' => now()->toDateTimeString(),
        'durasi_detik' => 3,
    ]);

    $this->getJson('/api/sensors/latest')
        ->assertOk()
        ->assertJsonPath('waktu_selesai', $startedAt->copy()->addSeconds(3)->toIso8601String())
        ->assertJsonPath('durasi_detik', 3)
        ->assertJsonPath('latest.created_at', $startedAt->copy()->addSeconds(3)->toIso8601String());
});

it('starts a new interval when a reading exceeds its deadband', function () {
    $this->travelTo(now()->startOfSecond());
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];
    $firstResponse = $this->postJson('/api/sensors', $payload)->assertOk();

    $this->travel(3)->seconds();
    $secondResponse = $this->postJson('/api/sensors', [
        ...$payload,
        'g' => 803,
    ])->assertOk();

    expect($secondResponse->json('data.id'))->not->toBe($firstResponse->json('data.id'));
    $this->assertDatabaseCount('sensor_logs', 2);
});

it('starts a new interval when any sensor exceeds its deadband', function () {
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];

    $this->postJson('/api/sensors', $payload)->assertOk();

    foreach ([
        ['t' => 25.81],
        ['h' => 61.01],
        ['g' => 803],
    ] as $change) {
        $payload = [...$payload, ...$change];

        $this->postJson('/api/sensors', $payload)->assertOk();
    }

    $this->assertDatabaseCount('sensor_logs', 4);
});

it('starts a new interval after the device has been silent for more than 60 seconds', function () {
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];
    $firstResponse = $this->postJson('/api/sensors', $payload)->assertOk();

    $this->travel(61)->seconds();
    $secondResponse = $this->postJson('/api/sensors', $payload)->assertOk();

    expect($secondResponse->json('data.id'))->not->toBe($firstResponse->json('data.id'));
    $this->assertDatabaseCount('sensor_logs', 2);
});

it('merges readings when the latest interval ended exactly 60 seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];
    $firstResponse = $this->postJson('/api/sensors', $payload)->assertOk();

    $this->travel(60)->seconds();
    $this->postJson('/api/sensors', $payload)
        ->assertOk()
        ->assertJsonPath('compressed', true)
        ->assertJsonPath('data.id', $firstResponse->json('data.id'))
        ->assertJsonPath('data.durasi_detik', 60);

    $this->assertDatabaseCount('sensor_logs', 1);
});

it('starts a new interval when the relay changes even if the sensor values remain stable', function () {
    $payload = [
        't' => 25.5,
        'h' => 60,
        'g' => 800,
        'r' => false,
    ];
    $firstResponse = $this->postJson('/api/sensors', $payload)->assertOk();
    $secondResponse = $this->postJson('/api/sensors', [
        ...$payload,
        'r' => true,
    ])->assertOk();

    expect($secondResponse->json('data.id'))->not->toBe($firstResponse->json('data.id'));
    $this->assertDatabaseCount('sensor_logs', 2);
});

it('keeps the latest 500 sensor readings after reaching the storage limit', function () {
    $oldestLog = null;
    $secondOldestLog = null;

    for ($record = 0; $record < 499; $record++) {
        $log = $this->deviceUser->sensorLogs()->create([
            'temperature' => 25.5,
            'humidity' => 60,
            'distance' => 120,
            'gas_level' => 800,
            'relay_status' => false,
        ]);

        if ($record === 0) {
            $oldestLog = $log;
        } elseif ($record === 1) {
            $secondOldestLog = $log;
        }
    }

    $payload = [
        't' => 26,
        'h' => 55,
        'g' => 900,
        'r' => true,
    ];

    $this->postJson('/api/sensors', $payload)->assertOk();

    $this->assertDatabaseCount('sensor_logs', 500);
    $this->assertModelExists($oldestLog);

    $latestResponse = $this->postJson('/api/sensors', [
        ...$payload,
        'g' => 910,
    ])->assertOk();

    $this->assertDatabaseCount('sensor_logs', 500);
    $this->assertDatabaseMissing('sensor_logs', ['id' => $oldestLog->id]);
    $this->assertModelExists($secondOldestLog);
    $this->assertDatabaseHas('sensor_logs', [
        'id' => $latestResponse->json('data.id'),
        'temperature' => 26,
        'gas_level' => 910,
    ]);
});

it('rejects invalid sensor readings with a 422 response', function () {
    $response = $this->postJson('/api/sensors', [
        't' => 'hot',
        'h' => 101,
        'g' => 'unknown',
        'r' => 'yes',
        'device' => ['invalid'],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['t', 'h', 'g', 'r', 'device']);

    $this->assertDatabaseCount('sensor_logs', 0);
});

it('rejects malformed ESP32 schedules without storing sensor data', function () {
    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 55,
        'g' => 800,
        'r' => false,
        'schedules' => 'enabled|07:00|ON',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['schedules'])
        ->assertJsonPath(
            'errors.schedules.0',
            'The schedules field must use the ESP32 compact schedule format.',
        );

    $this->assertDatabaseCount('sensor_logs', 0);
    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBeFalse();
});

it('caches the ESP32 schedule list temporarily and clears an acknowledged command', function () {
    Cache::put($this->deviceUser->deviceCacheKey('esp_schedule_command'), '0|22:00|OFF', 30);

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 55,
        'g' => 800,
        'r' => false,
        'schedules' => '1|07:00|ON;0|22:00|OFF',
        'sched_ack' => 1,
    ])->assertOk();

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBe('1|07:00|ON;0|22:00|OFF')
        ->and(Cache::has($this->deviceUser->deviceCacheKey('esp_schedule_command')))->toBeFalse()
        ->and(Cache::has('aeronova_schedules'))->toBeFalse()
        ->and(Cache::has('aeronova_schedule_dirty'))->toBeFalse();

    $this->travel(16)->seconds();

    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBeFalse();
});

it('keeps a queued command until the ESP32 acknowledges it', function () {
    Cache::put($this->deviceUser->deviceCacheKey('esp_schedule_command'), '1|09:00|ON', 30);

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 55,
        'g' => 800,
        'r' => false,
        'schedules' => '1|07:00|ON',
        'sched_ack' => 0,
    ])->assertOk();

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBe('1|07:00|ON')
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_schedule_command')))->toBe('1|09:00|ON');
});

it('keeps an empty ESP32 flash schedule list as a live value', function () {
    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 55,
        'g' => 800,
        'r' => false,
        'schedules' => '',
    ])->assertOk();

    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBeTrue()
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_live_schedules')))->toBe('');
});

it('returns the latest sensor reading and the five most recent relay changes', function () {
    $latest = null;

    foreach ([false, true, true, false, false, true, false, true, false, true, false, true] as $relayStatus) {
        $latest = $this->deviceUser->sensorLogs()->create([
            'temperature' => 25.5,
            'humidity' => 60,
            'distance' => 120,
            'gas_level' => 800,
            'relay_status' => $relayStatus,
        ]);
    }

    $response = $this->getJson('/api/sensors/latest');

    $response->assertOk()
        ->assertJsonPath('t', 25.5)
        ->assertJsonPath('h', 60)
        ->assertJsonPath('suhu', 25.5)
        ->assertJsonPath('kelembapan', 60)
        ->assertJsonPath('g', 800)
        ->assertJsonPath('gas_level', 800)
        ->assertJsonPath('kadar_asap', 800)
        ->assertJsonPath('r', 1)
        ->assertJsonPath('lv', $latest->id)
        ->assertJsonPath('latest.id', $latest->id)
        ->assertJsonPath('latest.relay_status', true)
        ->assertJsonPath('logs.0.gas_level', 800)
        ->assertJsonCount(5, 'logs')
        ->assertJsonPath('logs.0.id', $latest->id)
        ->assertJsonPath('logs.0.s', 1)
        ->assertJsonPath('logs.0.tm', $latest->created_at->format('H:i:s'))
        ->assertJsonPath('logs.1.id', $latest->id - 1)
        ->assertJsonPath('logs.4.id', $latest->id - 4);

    expect($response->json())->not->toHaveKey('d')
        ->and($response->json('latest'))->not->toHaveKey('distance')
        ->and($response->json('logs.0'))->not->toHaveKey('d');
});

it('serves the dashboard sensor response from the singular compatibility endpoint', function () {
    $log = $this->deviceUser->sensorLogs()->create([
        'temperature' => 26,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 900,
        'relay_status' => true,
    ]);

    $response = $this->getJson('/api/sensor/latest');

    $response
        ->assertOk()
        ->assertJsonPath('t', 26)
        ->assertJsonPath('h', 55)
        ->assertJsonPath('suhu', 26)
        ->assertJsonPath('kelembapan', 55)
        ->assertJsonPath('g', 900)
        ->assertJsonPath('kadar_asap', 900)
        ->assertJsonPath('r', 1)
        ->assertJsonPath('lv', $log->id);

    expect($response->json())->not->toHaveKey('d')
        ->and($response->json('latest'))->not->toHaveKey('distance');
});

it('marks sensor telemetry online when the latest interval ended exactly 10 seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $lastSeen = now()->subSeconds(10);

    $log = $this->deviceUser->sensorLogs()->create([
        'temperature' => 26,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 900,
        'relay_status' => true,
        'waktu_mulai' => $lastSeen,
        'waktu_selesai' => $lastSeen,
    ]);

    $this->getJson('/api/sensor/latest')
        ->assertOk()
        ->assertJsonPath('is_online', true)
        ->assertJsonPath('last_seen', $lastSeen->format('d/m/Y H:i:s'));
});

it('marks sensor telemetry offline when the latest interval ended 11 seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $lastSeen = now()->subSeconds(11);

    $log = $this->deviceUser->sensorLogs()->create([
        'temperature' => 26,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 900,
        'relay_status' => true,
        'waktu_mulai' => $lastSeen,
        'waktu_selesai' => $lastSeen,
    ]);

    $this->getJson('/api/sensor/latest')
        ->assertOk()
        ->assertJsonPath('is_online', false)
        ->assertJsonPath('last_seen', $lastSeen->format('d/m/Y H:i:s'));
});

it('marks sensor telemetry offline when no readings have been received', function () {
    Cache::put($this->deviceUser->deviceCacheKey('esp_hardware'), 'Stale ESP Hardware', 60);
    Cache::put($this->deviceUser->deviceCacheKey('esp_sensors'), 'Stale ESP Sensors', 60);

    $this->getJson('/api/sensor/latest')
        ->assertOk()
        ->assertJsonPath('is_online', false)
        ->assertJsonPath('last_seen', null)
        ->assertJsonPath('hardware_spec', 'Tidak terbaca (Menunggu perangkat terhubung)')
        ->assertJsonPath('active_sensors', 'Tidak terbaca (Menunggu perangkat terhubung)');
});

it('stores a requested relay target and returns it to the device', function () {
    $this->travelTo('2026-12-14 08:00:00');

    $response = $this->postJson('/api/relay', [
        'relay_status' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('command', 'ON');

    $this->get('/api/relay/command')
        ->assertOk()
        ->assertHeader('content-type', 'text/plain; charset=UTF-8')
        ->assertContent('ON');

    expect(Cache::get($this->deviceUser->deviceCacheKey('relay_command')))->toBe('ON');
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'ON',
        'sumber_perintah' => 'manual_web',
    ]);
    expect(ControlLog::query()->firstOrFail()->waktu_perintah->toDateTimeString())
        ->toBe('2026-12-14 08:00:00');
});

it('returns automatic mode until a web command is set and validates relay commands', function () {
    $this->get('/api/relay/command')
        ->assertOk()
        ->assertHeader('content-type', 'text/plain; charset=UTF-8')
        ->assertContent('AUTO');

    $this->postJson('/api/relay', ['relay_status' => 'enabled'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['relay_status']);
});

it('returns the requested off command to the ESP32 as plain text', function () {
    $this->travelTo('2026-12-14 08:00:00');

    $this->postJson('/api/relay', ['relay_status' => false])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('command', 'OFF');

    $this->get('/api/relay/command')
        ->assertOk()
        ->assertHeader('content-type', 'text/plain; charset=UTF-8')
        ->assertContent('OFF');

    expect(Cache::get($this->deviceUser->deviceCacheKey('relay_command')))->toBe('OFF');
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'OFF',
        'sumber_perintah' => 'manual_web',
    ]);
});

it('accepts the dashboard relay toggle request payload', function () {
    $this->postJson('/api/relay/toggle', ['state' => true])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('command', 'ON');

    expect(Cache::get($this->deviceUser->deviceCacheKey('relay_command')))->toBe('ON');
});

it('returns the queued automatic-mode command as JSON and defaults to enabled', function () {
    $this->getJson('/api/auto-mode')
        ->assertOk()
        ->assertJsonPath('has_command', false)
        ->assertJsonPath('value', '1');

    Cache::put($this->deviceUser->deviceCacheKey('esp_auto_mode_command'), '0', 30);

    $this->getJson('/api/auto-mode')
        ->assertOk()
        ->assertJsonPath('has_command', true)
        ->assertJsonPath('value', '0');
});

it('captures automatic mode reports and clears an acknowledged command', function () {
    Cache::put($this->deviceUser->deviceCacheKey('esp_auto_mode_command'), '1', 30);

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 500,
        'r' => 0,
        'auto_mode' => 0,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeFalse()
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_auto_mode_command')))->toBe('1');

    $this->travel(10)->seconds();

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 2000,
        'r' => 0,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeFalse();

    $this->travel(6)->seconds();

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 2000,
        'r' => 0,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 2000,
        'r' => 0,
        'auto_mode' => 1,
        'auto_ack' => 1,
    ])->assertOk()
        ->assertJsonPath('compressed', true)
        ->assertJsonPath('status_kipas', true);

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeTrue()
        ->and(Cache::has($this->deviceUser->deviceCacheKey('esp_auto_mode_command')))->toBeFalse();
});

it('rejects invalid automatic-mode values before caching telemetry', function () {
    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 500,
        'r' => 0,
        'auto_mode' => 'enabled',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['auto_mode']);

    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeFalse();
});

it('rejects automatic-mode changes while the ESP32 is offline', function () {
    $user = $this->deviceUser;
    Cache::put($user->deviceCacheKey('esp_live_auto_mode'), false, 15);

    $this->actingAs($user)
        ->post('/control/auto-mode')
        ->assertRedirect(route('control'))
        ->assertSessionHas('error', 'Gagal: Perangkat ESP32-S3 harus terhubung untuk mengubah pengaturan di memori perangkat.');

    expect(Cache::get($user->deviceCacheKey('esp_live_auto_mode')))->toBeFalse()
        ->and(Cache::has($user->deviceCacheKey('esp_auto_mode_command')))->toBeFalse();
});

it('rejects automatic-mode changes when the last sensor report is stale', function () {
    $this->deviceUser->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 10,
        'gas_level' => 500,
        'relay_status' => false,
    ])->forceFill([
        'created_at' => now()->subSeconds(16),
    ])->save();

    $this->actingAs($this->deviceUser)
        ->post('/control/auto-mode')
        ->assertRedirect(route('control'))
        ->assertSessionHas('error', 'Gagal: Perangkat ESP32-S3 harus terhubung untuk mengubah pengaturan di memori perangkat.');

    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_auto_mode_command')))->toBeFalse();
});

it('queues automatic-mode changes for an online ESP32', function () {
    $this->postJson('/api/sensor', [
        't' => 25,
        'h' => 50,
        'g' => 500,
        'r' => 0,
        'auto_mode' => 0,
    ])->assertOk()
        ->assertJsonPath('status_kipas', false);

    $this->actingAs($this->deviceUser)
        ->get('/control')
        ->assertOk()
        ->assertSee('NONAKTIF (OFF)')
        ->assertSee('aria-label="Aktifkan mode otomatis"', false);

    $this->post('/control/auto-mode')
        ->assertRedirect(route('control'))
        ->assertSessionHas('status', 'Mode otomatis sensor diaktifkan.');

    expect(Cache::get($this->deviceUser->deviceCacheKey('esp_live_auto_mode')))->toBeTrue()
        ->and(Cache::get($this->deviceUser->deviceCacheKey('esp_auto_mode_command')))->toBe('1');

    $this->getJson('/api/auto-mode')
        ->assertOk()
        ->assertJsonPath('has_command', true)
        ->assertJsonPath('value', '1');
});

it('requires authentication to toggle automatic mode', function () {
    $this->post('/control/auto-mode')
        ->assertRedirect(route('login'));

    expect(Cache::has($this->deviceUser->deviceCacheKey('esp_auto_mode_command')))->toBeFalse();
});

it('renders the offline automatic-mode switch and sensor thresholds', function () {
    Cache::put($this->deviceUser->deviceCacheKey('esp_live_auto_mode'), false, 15);

    $this->actingAs($this->deviceUser)
        ->get('/control')
        ->assertOk()
        ->assertSee('OFFLINE')
        ->assertSee('disabled', false)
        ->assertSee('Perangkat ESP32-S3 terputus — Status mode otomatis tersimpan di chip ESP32 dan akan menyesuaikan otomatis saat terhubung.')
        ->assertSee('Ambang suhu')
        ->assertSee('32.0 °C')
        ->assertSee('Ambang kelembaban')
        ->assertSee('75 %')
        ->assertSee('Ambang polusi')
        ->assertSee('&ge; 1.500 ppm', false)
        ->assertDontSee('Jarak pandang')
        ->assertSee('Perintah')
        ->assertSee('Relay ESP32')
        ->assertSee('control-sensor-health-label', false)
        ->assertSee('Anomali Terdeteksi');
});

it('renders only the ten newest control log entries for the signed-in user', function () {
    $oldestLog = ControlLog::create([
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'OFF',
        'sumber_perintah' => 'old-entry',
        'waktu_perintah' => now()->subMinutes(11),
    ]);

    $newestLog = ControlLog::create([
        'user_id' => $this->deviceUser->id,
        'aksi_kipas' => 'ON',
        'sumber_perintah' => 'manual_web',
        'waktu_perintah' => now(),
    ]);

    for ($minutesAgo = 1; $minutesAgo < 10; $minutesAgo++) {
        ControlLog::create([
            'user_id' => $this->deviceUser->id,
            'aksi_kipas' => $minutesAgo % 2 === 0 ? 'ON' : 'AUTO_OFF',
            'sumber_perintah' => 'manual_web',
            'waktu_perintah' => now()->subMinutes($minutesAgo),
        ]);
    }

    $otherUser = User::factory()->create();
    ControlLog::create([
        'user_id' => $otherUser->id,
        'aksi_kipas' => 'ON',
        'sumber_perintah' => 'other-user-entry',
        'waktu_perintah' => now()->addMinute(),
    ]);

    $this->actingAs($this->deviceUser)
        ->get('/control')
        ->assertOk()
        ->assertSee('Riwayat Aktivitas Kendali Kipas Terbaru')
        ->assertSee('Waktu Perintah')
        ->assertSee('Sumber Pemicu')
        ->assertSee('manual_web')
        ->assertSee('Ambang suhu')
        ->assertSee('Ambang kelembaban')
        ->assertSee('Ambang polusi')
        ->assertDontSee('Jarak pandang')
        ->assertDontSee('other-user-entry')
        ->assertViewHas('controlLogs', fn ($logs): bool => $logs->count() === 10
            && $logs->first()->is($newestLog)
            && ! $logs->contains('id', $oldestLog->id));

    $this->actingAs($this->deviceUser)
        ->get('/kendali')
        ->assertOk()
        ->assertViewIs('control')
        ->assertSee('Riwayat Aktivitas Kendali Kipas Terbaru');
});

it('allows dashboard and device polling traffic without throttling the relay command', function () {
    for ($request = 0; $request < 121; $request++) {
        $this->get('/api/relay/command')->assertOk();
    }

    $this->postJson('/api/relay/toggle', ['state' => true])
        ->assertOk()
        ->assertJsonPath('command', 'ON');
});

it('renders the AeroNova dashboard view', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertOk()
        ->assertViewIs('home')
        ->assertSee('System Health Status')
        ->assertSee('Overview / Welcome')
        ->assertSee('aeronova-logo__rotor', false)
        ->assertSee('aeronova-favicon.svg');
});
