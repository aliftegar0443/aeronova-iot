<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(LazilyRefreshDatabase::class);

it('shows the device as offline when no sensor telemetry has been received', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('home')
        ->assertViewHas('isOnline', false)
        ->assertViewHas('deviceName', 'Air Purifier AeroNova v1')
        ->assertSee('ALAT OFFLINE (Terputus)')
        ->assertSee('id="home-device-card-status"', false)
        ->assertSee('OFFLINE')
        ->assertSee('Menunggu koneksi ESP32-S3...')
        ->assertSee('AI Air Quality Classification')
        ->assertSee('id="ml-classification-score"', false)
        ->assertSee('id="ml-classification-confidence"', false);
});

it('shows AI air classification on the live monitoring page', function () {
    $response = $this->actingAs(User::factory()->create())
        ->get('/monitoring');

    $response->assertOk()
        ->assertViewIs('monitoring')
        ->assertSee('AI Air Quality Classification')
        ->assertSee('id="ml-classification-category"', false)
        ->assertSee('id="ml-classification-reason"', false)
        ->assertDontSee('Jarak Pandang')
        ->assertDontSee('monitor-distance-value');

    expect(substr_count($response->getContent(), 'class="sensor-card glass-panel"'))->toBe(3);
});

it('shows the cached device name and online status for an interval ended 10 seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $user = User::factory()->create();
    Cache::put($user->deviceCacheKey('esp_device_name'), 'AeroNova ESP32-S3', 60);
    $lastSeen = now()->subSeconds(10);
    $sensorLog = $user->sensorLogs()->create([
        'temperature' => 25.5,
        'humidity' => 60,
        'distance' => 120,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => $lastSeen,
        'waktu_selesai' => $lastSeen,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewHas('isOnline', true)
        ->assertViewHas('deviceName', 'AeroNova ESP32-S3')
        ->assertSee('ALAT ONLINE (AeroNova ESP32-S3)')
        ->assertSee('id="home-device-card-status"', false)
        ->assertSee('ONLINE')
        ->assertSee('Status diperbarui langsung dari sensor.');
});

it('shows the device as offline when the latest interval ended 11 seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $user = User::factory()->create();
    $sensorLog = $user->sensorLogs()->create([
        'temperature' => 25.5,
        'humidity' => 60,
        'distance' => 120,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now()->subSeconds(11),
        'waktu_selesai' => now()->subSeconds(11),
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewHas('isOnline', false)
        ->assertSee('ALAT OFFLINE (Terputus)')
        ->assertSee('Menunggu koneksi ESP32-S3...');
});
