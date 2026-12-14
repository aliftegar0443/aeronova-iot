<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->withHeader('X-API-KEY', $this->user->device_api_key);
    Cache::forget('aeronova_schedules');
    Cache::forget('aeronova_schedule_dirty');
    Cache::forget($this->user->deviceCacheKey('esp_live_schedules'));
    Cache::forget($this->user->deviceCacheKey('esp_schedule_command'));
});

it('requires authentication for the schedule page and write endpoints', function () {
    $this->get('/schedule')->assertRedirectToRoute('login');
    $this->post('/schedule/add', ['time' => '08:30', 'action' => 'ON'])->assertRedirectToRoute('login');
    $this->post('/schedule/test-id/toggle')->assertRedirectToRoute('login');
    $this->delete('/schedule/test-id')->assertRedirectToRoute('login');
    $this->post('/schedule/clear')->assertRedirectToRoute('login');
});

it('renders an offline state without exposing cached schedule data', function () {
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON', 15);

    $this->actingAs($this->user)
        ->get('/schedule')
        ->assertOk()
        ->assertViewIs('schedule')
        ->assertViewHas('isOnline', false)
        ->assertViewHas('schedules', [])
        ->assertSee('Tambah Jadwal Baru')
        ->assertSee('TAMBAH &amp; SIMPAN KE ESP32', false)
        ->assertSee('disabled', false)
        ->assertSee('Perangkat ESP32-S3 Terputus')
        ->assertSee('Data jadwal berada di dalam memori ESP32 dan tidak disimpan di web.')
        ->assertSee('Smart Schedule Recommendation (AI)')
        ->assertSee('Terapkan Jadwal Ini')
        ->assertSee('smart-schedule-apply', false)
        ->assertSee('schedule-clock')
        ->assertDontSee('name="label"', false);

    expect(Cache::has('aeronova_schedules'))->toBeFalse()
        ->and(Cache::has('aeronova_schedule_dirty'))->toBeFalse();
});

it('renders only the live ESP32 schedule list while the device is online', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON;0|22:00|OFF', 15);

    $this->actingAs($this->user)
        ->get('/schedule')
        ->assertOk()
        ->assertViewHas('isOnline', true)
        ->assertViewHas('schedules', function ($schedules): bool {
            return count($schedules) === 2
                && $schedules[0]['time'] === '07:00'
                && $schedules[0]['action'] === 'ON'
                && $schedules[0]['enabled'] === true
                && $schedules[0]['label'] === 'Memori Flash ESP32'
                && $schedules[1]['time'] === '22:00'
                && $schedules[1]['enabled'] === false;
        })
        ->assertSee('Daftar Jadwal Perangkat')
        ->assertSee('07:00')
        ->assertSee('Memori Flash ESP32')
        ->assertSee('Jadwal disimpan 100% di memori internal flash ESP32-S3');

    expect(Cache::has('aeronova_schedules'))->toBeFalse();
});

it('hides schedules when the latest interval ended more than ten seconds ago', function () {
    $this->travelTo(now()->startOfSecond());
    $lastSeen = now()->subSeconds(16);
    $log = $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
    ]);
    DB::table('sensor_logs')->where('id', $log->id)->update([
        'created_at' => $lastSeen,
        'updated_at' => $lastSeen,
        'waktu_mulai' => $lastSeen,
        'waktu_selesai' => $lastSeen,
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON', 15);

    $this->actingAs($this->user)
        ->get('/schedule')
        ->assertOk()
        ->assertViewHas('isOnline', false)
        ->assertViewHas('schedules', [])
        ->assertSee('Perangkat ESP32-S3 Terputus —');
});

it('queues a sorted compact command when a schedule is added online', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|22:00|OFF', 15);

    $this->actingAs($this->user)
        ->post('/schedule/add', [
            'time' => '09:30',
            'action' => 'ON',
        ])
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('status', 'Jadwal berhasil ditambahkan ke antrean ESP32-S3.');

    expect(Cache::get($this->user->deviceCacheKey('esp_live_schedules')))->toBe('1|09:30|ON;1|22:00|OFF')
        ->and(Cache::get($this->user->deviceCacheKey('esp_schedule_command')))->toBe('1|09:30|ON;1|22:00|OFF')
        ->and(Cache::has('aeronova_schedules'))->toBeFalse()
        ->and(Cache::has('aeronova_schedule_dirty'))->toBeFalse();

    $this->travel(16)->seconds();

    expect(Cache::has($this->user->deviceCacheKey('esp_live_schedules')))->toBeFalse()
        ->and(Cache::has($this->user->deviceCacheKey('esp_schedule_command')))->toBeTrue();

    $this->travel(15)->seconds();

    expect(Cache::has($this->user->deviceCacheKey('esp_schedule_command')))->toBeFalse();
});

it('rejects invalid time or action without queueing a command', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);

    $this->actingAs($this->user)
        ->post('/schedule/add', [
            'time' => '25:70',
            'action' => 'AUTO',
        ])
        ->assertSessionHasErrors(['time', 'action']);

    expect(Cache::has($this->user->deviceCacheKey('esp_schedule_command')))->toBeFalse()
        ->and(Cache::has('aeronova_schedules'))->toBeFalse();
});

it('toggles one duplicate schedule using its stable live identity', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON;1|07:00|ON;1|22:00|OFF', 15);
    $user = $this->user;
    $scheduleId = null;

    $this->actingAs($user)
        ->get('/schedule')
        ->assertOk()
        ->assertViewHas('schedules', function ($schedules) use (&$scheduleId): bool {
            $scheduleId = $schedules[1]['id'];

            return $schedules[0]['id'] !== $schedules[1]['id'];
        });

    $this->actingAs($user)
        ->post("/schedule/{$scheduleId}/toggle")
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('status', 'Jadwal berhasil dinonaktifkan.');

    expect(Cache::get($this->user->deviceCacheKey('esp_live_schedules')))->toBe('1|07:00|ON;0|07:00|ON;1|22:00|OFF')
        ->and(Cache::get($this->user->deviceCacheKey('esp_schedule_command')))->toBe('1|07:00|ON;0|07:00|ON;1|22:00|OFF');
});

it('deletes only the selected live schedule', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON;0|22:00|OFF', 15);
    $user = $this->user;
    $scheduleId = null;

    $this->actingAs($user)
        ->get('/schedule')
        ->assertOk()
        ->assertViewHas('schedules', function ($schedules) use (&$scheduleId): bool {
            $scheduleId = $schedules[0]['id'];

            return true;
        });

    $this->actingAs($user)
        ->delete("/schedule/{$scheduleId}")
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('status', 'Jadwal berhasil dihapus.');

    $this->actingAs($user)
        ->delete("/schedule/{$scheduleId}")
        ->assertNotFound();

    expect(Cache::get($this->user->deviceCacheKey('esp_live_schedules')))->toBe('0|22:00|OFF')
        ->and(Cache::get($this->user->deviceCacheKey('esp_schedule_command')))->toBe('0|22:00|OFF');
});

it('queues an empty command when all live schedules are cleared', function () {
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 55,
        'distance' => 90,
        'gas_level' => 800,
        'relay_status' => false,
        'waktu_mulai' => now(),
        'waktu_selesai' => now(),
    ]);
    Cache::put($this->user->deviceCacheKey('esp_live_schedules'), '1|07:00|ON', 15);

    $this->actingAs($this->user)
        ->post('/schedule/clear')
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('status', 'Semua jadwal berhasil diantrekan untuk dihapus.');

    expect(Cache::get($this->user->deviceCacheKey('esp_live_schedules')))->toBe('')
        ->and(Cache::get($this->user->deviceCacheKey('esp_schedule_command')))->toBe('')
        ->and(Cache::has('aeronova_schedules'))->toBeFalse();

    $this->getJson('/api/schedule')
        ->assertOk()
        ->assertExactJson([
            'has_command' => true,
            'compact' => '',
        ]);
});

it('returns the queued ESP32 command for the keyed device', function () {
    $this->getJson('/api/schedule')
        ->assertOk()
        ->assertExactJson([
            'has_command' => false,
            'compact' => '',
        ]);

    Cache::put($this->user->deviceCacheKey('esp_schedule_command'), '1|07:00|ON;0|22:00|OFF', 30);

    $this->getJson('/api/schedule')
        ->assertOk()
        ->assertExactJson([
            'has_command' => true,
            'compact' => '1|07:00|ON;0|22:00|OFF',
        ]);
});

it('refuses all schedule writes while the ESP32 is offline', function () {
    $user = $this->user;
    $error = 'Gagal: Perangkat ESP32-S3 harus terhubung untuk menulis memori flash.';

    $this->actingAs($user)
        ->post('/schedule/add', ['time' => '07:00', 'action' => 'ON'])
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('error', $error);

    $this->actingAs($user)
        ->post('/schedule/test-id/toggle')
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('error', $error);

    $this->actingAs($user)
        ->delete('/schedule/test-id')
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('error', $error);

    $this->actingAs($user)
        ->post('/schedule/clear')
        ->assertRedirectToRoute('schedule')
        ->assertSessionHas('error', $error);

    expect(Cache::has($this->user->deviceCacheKey('esp_schedule_command')))->toBeFalse()
        ->and(Cache::has('aeronova_schedules'))->toBeFalse();
});
