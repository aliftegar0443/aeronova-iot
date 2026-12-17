<?php

use App\Models\User;
use Database\Seeders\PalembangRealisticSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('seeds Palembang intervals and control events idempotently for the main user', function () {
    $this->travelTo('2026-12-15 21:00:00');

    $firstUser = User::factory()->create(['name' => 'Kapten AeroNova']);
    $user = User::factory()->create(['name' => 'Alif Tegar Cahyadi']);
    $otherUser = User::factory()->create();

    $existingSensorLog = $user->sensorLogs()->create([
        'temperature' => 24.0,
        'humidity' => 80,
        'distance' => 0,
        'gas_level' => 60,
        'relay_status' => false,
        'waktu_mulai' => '2026-12-15 05:30:00',
        'waktu_selesai' => '2026-12-15 06:00:00',
        'durasi_detik' => 1800,
    ]);

    $existingControlLog = $otherUser->controlLogs()->create([
        'aksi_kipas' => 'OFF',
        'sumber_perintah' => 'manual_web',
        'waktu_perintah' => '2026-12-15 05:00:00',
    ]);

    $this->seed(PalembangRealisticSeeder::class);
    $this->seed(PalembangRealisticSeeder::class);

    $seededSensorLogs = $user->sensorLogs()
        ->where('waktu_mulai', '>=', '2026-12-15 06:00:00')
        ->where('waktu_selesai', '<=', '2026-12-15 21:00:00')
        ->orderBy('waktu_selesai')
        ->get();

    expect($seededSensorLogs)->toHaveCount(120)
        ->and($user->controlLogs()->count())->toBe(4)
        ->and($firstUser->sensorLogs()->count())->toBe(0);

    expect($seededSensorLogs->first()->waktu_mulai->format('Y-m-d H:i:s'))->toBe('2026-12-15 06:00:00')
        ->and($seededSensorLogs->last()->waktu_selesai->format('Y-m-d H:i:s'))->toBe('2026-12-15 21:00:00')
        ->and($seededSensorLogs->pluck('durasi_detik')->unique()->all())->toBe([450]);

    $this->assertModelExists($existingSensorLog);
    $this->assertModelExists($existingControlLog);
    $this->assertDatabaseHas('sensor_logs', [
        'user_id' => $user->getKey(),
        'temperature' => 34.8,
        'humidity' => 57,
        'distance' => 0,
        'gas_level' => 1680,
        'relay_status' => true,
        'waktu_mulai' => '2026-12-15 13:52:30',
        'waktu_selesai' => '2026-12-15 14:00:00',
        'durasi_detik' => 450,
    ]);
    $this->assertDatabaseHas('sensor_logs', [
        'user_id' => $user->getKey(),
        'gas_level' => 1530,
        'relay_status' => true,
        'waktu_selesai' => '2026-12-15 13:30:00',
    ]);
    $this->assertDatabaseHas('sensor_logs', [
        'user_id' => $user->getKey(),
        'temperature' => 31.5,
        'humidity' => 63,
        'gas_level' => 420,
        'relay_status' => false,
        'waktu_selesai' => '2026-12-15 15:30:00',
        'durasi_detik' => 450,
    ]);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $user->getKey(),
        'aksi_kipas' => 'AUTO_ON',
        'sumber_perintah' => 'otomatis_sensor',
        'waktu_perintah' => '2026-12-15 13:30:00',
    ]);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $user->getKey(),
        'aksi_kipas' => 'AUTO_OFF',
        'sumber_perintah' => 'otomatis_sensor',
        'waktu_perintah' => '2026-12-15 15:15:00',
    ]);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $user->getKey(),
        'aksi_kipas' => 'ON',
        'sumber_perintah' => 'manual_web',
        'waktu_perintah' => '2026-12-15 08:08:00',
    ]);
    $this->assertDatabaseHas('control_logs', [
        'user_id' => $user->getKey(),
        'aksi_kipas' => 'OFF',
        'sumber_perintah' => 'manual_web',
        'waktu_perintah' => '2026-12-15 08:14:00',
    ]);
});
