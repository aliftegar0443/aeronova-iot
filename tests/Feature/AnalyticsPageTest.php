<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders temperature, humidity, and MQ-2 charts with six session summaries', function () {
    $this->actingAs(User::factory()->create())
        ->get('/analytics')
        ->assertOk()
        ->assertViewIs('analytics')
        ->assertSee('analytics-temperature-chart', false)
        ->assertSee('analytics-humidity-chart', false)
        ->assertSee('analytics-gas-chart', false)
        ->assertSee('Fluktuasi Polusi Udara / Gas (MQ-2)')
        ->assertSee('Prediksi Polusi 15 &amp; 30 Menit Mendatang (AI Forecasting)', false)
        ->assertSee('margin-bottom: 24px', false)
        ->assertSee('.analytics-grid {', false)
        ->assertSee('gap: 24px', false)
        ->assertSee('analytics-ml-forecast-trend', false)
        ->assertSee('analytics-ml-forecast-warning', false)
        ->assertSee('Proyeksi AI')
        ->assertSee('Riwayat interval telemetri tersimpan · status perangkat diperbarui setiap 2 detik')
        ->assertSee('session-temp-max', false)
        ->assertSee('session-temp-min', false)
        ->assertSee('session-humidity-max', false)
        ->assertSee('session-humidity-min', false)
        ->assertSee('session-gas-max', false)
        ->assertSee('session-gas-min', false)
        ->assertSee('analytics-initial-logs', false)
        ->assertViewHas('initialLogs', fn ($initialLogs) => $initialLogs->isEmpty());
});

it('passes the latest 30 sensor readings to analytics in chronological order', function () {
    $this->travelTo(now()->startOfSecond());
    $user = User::factory()->create();
    $expectedIds = [];

    for ($index = 1; $index <= 32; $index++) {
        $sensorLog = $user->sensorLogs()->create([
            'temperature' => 20 + $index,
            'humidity' => 40 + $index,
            'distance' => 90,
            'gas_level' => 800,
            'relay_status' => false,
        ]);
        $timestamp = now()->subSeconds(33 - $index);
        $sensorLog->forceFill([
            'waktu_mulai' => $timestamp->copy()->subSeconds(5),
            'waktu_selesai' => $timestamp,
            'durasi_detik' => 5,
        ])->save();

        if ($index > 2) {
            $expectedIds[] = $sensorLog->id;
        }
    }

    $response = $this->actingAs($user)
        ->get('/analytics')
        ->assertOk()
        ->assertViewIs('analytics')
        ->assertViewHas(
            'initialLogs',
            fn ($initialLogs): bool => $initialLogs->pluck('id')->all() === $expectedIds,
        );

    $response->assertSee('"id":'.$expectedIds[0], false);
    $response->assertSee('"gas_level":800', false);
    $response->assertSee('"durasi_detik":5', false);
});
