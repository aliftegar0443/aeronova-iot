<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(LazilyRefreshDatabase::class);

it('generates a private device API key for each new account', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    expect($firstUser->device_api_key)
        ->toStartWith('anv_')
        ->not->toBe($secondUser->device_api_key)
        ->and($firstUser->toArray())->not->toHaveKey('device_api_key');
});

it('isolates sensor ingest and live reads by the device API key', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $payload = [
        't' => 25.5,
        'h' => 61.2,
        'd' => 143,
        'g' => 870,
        'r' => 1,
    ];

    $this->withHeader('X-API-KEY', $firstUser->device_api_key)
        ->postJson('/api/sensor', $payload)
        ->assertOk()
        ->assertJsonPath('data.user_id', $firstUser->id);

    $this->withHeader('X-API-KEY', $secondUser->device_api_key)
        ->getJson('/api/sensor/latest')
        ->assertOk()
        ->assertJsonPath('t', 0)
        ->assertJsonPath('h', 0)
        ->assertJsonPath('d', 0)
        ->assertJsonPath('g', 0)
        ->assertJsonPath('r', 0)
        ->assertJsonPath('is_online', false)
        ->assertJsonPath('latest', null)
        ->assertJsonPath('logs', []);

    $this->assertDatabaseCount('sensor_logs', 1);
    $this->assertDatabaseHas('sensor_logs', [
        'user_id' => $firstUser->id,
        'temperature' => 25.5,
    ]);
});

it('rejects invalid device keys and only permits local fallback when no key is supplied', function () {
    $firstUser = User::factory()->create();
    User::factory()->create();
    $payload = [
        't' => 25,
        'h' => 50,
        'd' => 20,
        'g' => 600,
        'r' => false,
    ];

    $this->withHeader('X-API-KEY', 'invalid-key')
        ->postJson('/api/sensor', $payload)
        ->assertUnauthorized();

    $this->withHeader('X-API-KEY', '')
        ->postJson('/api/sensor', $payload)
        ->assertOk()
        ->assertJsonPath('data.user_id', $firstUser->id);
});

it('isolates schedule commands by device owner', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    Cache::put($firstUser->deviceCacheKey('esp_schedule_command'), '1|07:00|ON', 30);
    Cache::put($secondUser->deviceCacheKey('esp_schedule_command'), '0|22:00|OFF', 30);

    $this->withHeader('X-API-KEY', $firstUser->device_api_key)
        ->getJson('/api/schedule')
        ->assertOk()
        ->assertExactJson([
            'has_command' => true,
            'compact' => '1|07:00|ON',
        ]);

    $this->withHeader('X-API-KEY', $secondUser->device_api_key)
        ->getJson('/api/schedule')
        ->assertOk()
        ->assertExactJson([
            'has_command' => true,
            'compact' => '0|22:00|OFF',
        ]);
});

it('prevents users from editing or deleting another account sensor history', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $sensorLog = $owner->sensorLogs()->create([
        'temperature' => 24,
        'humidity' => 50,
        'distance' => 30,
        'gas_level' => 500,
        'relay_status' => false,
        'waktu_mulai' => '2026-01-01 10:00:00',
        'waktu_selesai' => '2026-01-01 10:01:00',
        'durasi_detik' => 60,
    ]);

    $this->actingAs($otherUser)
        ->put("/monitoring/sensor/{$sensorLog->id}", [
            'waktu_mulai' => '2026-01-01 10:00:00',
            'waktu_selesai' => '2026-01-01 10:01:00',
            'suhu' => 30,
            'kelembapan' => 70,
            'kadar_asap' => 900,
            'jarak_pandang' => 100,
            'status_kipas' => 'ON',
        ])
        ->assertNotFound();

    $this->actingAs($otherUser)
        ->delete("/monitoring/sensor/{$sensorLog->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('sensor_logs', [
        'id' => $sensorLog->id,
        'user_id' => $owner->id,
        'temperature' => 24,
    ]);
});

it('rotates only the authenticated account device key', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $previousKey = $owner->device_api_key;

    $this->actingAs($owner)
        ->get('/profile')
        ->assertOk()
        ->assertSee($owner->device_api_key)
        ->assertSee('Salin Key')
        ->assertSee('Generate Ulang Key')
        ->assertSee('Koneksi Perangkat IoT (Device API Key)');

    $this->actingAs($owner)
        ->post('/profile/device-api-key/regenerate')
        ->assertRedirectToRoute('profile')
        ->assertSessionHas('device_api_key_status');

    expect($owner->fresh()->device_api_key)
        ->not->toBe($previousKey)
        ->and($otherUser->fresh()->device_api_key)->not->toBe($owner->fresh()->device_api_key);
});
