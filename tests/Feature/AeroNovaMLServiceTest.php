<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('sends only active sensor readings to the three ML prediction endpoints', function () {
    config(['services.ml_service.url' => 'http://127.0.0.1:5001']);
    Http::preventStrayRequests();
    Http::fake([
        'http://127.0.0.1:5001/predict/classification' => Http::response([
            'status_kategori' => 'Waspada Asap',
            'skor_kesehatan' => 58,
            'confidence' => 0.82,
            'alasan_singkat' => 'Kadar asap meningkat.',
        ]),
        'http://127.0.0.1:5001/predict/forecast' => Http::response([
            'prediksi_15_menit' => 920,
            'prediksi_30_menit' => 940,
            'tren' => 'Naik',
            'rekomendasi_dini' => 'Tingkatkan ventilasi.',
        ]),
        'http://127.0.0.1:5001/predict/anomaly-schedule' => Http::response([
            'is_anomaly' => false,
            'pesan_anomali' => 'Normal.',
            'rekomendasi_jadwal' => [
                'jam_mulai' => 8,
                'jam_selesai' => 10,
                'alasan' => 'Kadar asap tertinggi sekitar pukul 09.',
            ],
        ]),
    ]);

    $this->user->sensorLogs()->create([
        'temperature' => 26.5,
        'humidity' => 61.2,
        'distance' => 143,
        'gas_level' => 870,
        'relay_status' => true,
        'waktu_mulai' => now()->subSeconds(9),
        'waktu_selesai' => now(),
        'durasi_detik' => 9,
    ]);

    $this->actingAs($this->user);

    $this->getJson('/ml/classification')
        ->assertOk()
        ->assertJsonPath('status_kategori', 'Waspada Asap')
        ->assertJsonPath('source', 'ml');
    $this->getJson('/ml/forecast')
        ->assertOk()
        ->assertJsonPath('prediksi_15_menit', 920)
        ->assertJsonPath('source', 'ml');
    $this->getJson('/ml/anomaly-schedule')
        ->assertOk()
        ->assertJsonPath('rekomendasi_jadwal.jam_mulai', 8)
        ->assertJsonPath('source', 'ml');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:5001/predict/classification'
        && $request->data() === [
            'kadar_asap' => 870.0,
            'suhu' => 26.5,
            'kelembapan' => 61.2,
        ]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:5001/predict/forecast'
        && ($request->data()['history'][0]['kadar_asap'] ?? null) === 870.0
        && ($request->data()['history'][0]['suhu'] ?? null) === 26.5
        && ($request->data()['history'][0]['kelembapan'] ?? null) === 61.2
        && ($request->data()['history'][0]['waktu_mulai'] ?? null) !== ''
        && ($request->data()['history'][0]['waktu_selesai'] ?? null) !== ''
        && ($request->data()['history'][0]['durasi_detik'] ?? null) === 9);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:5001/predict/anomaly-schedule'
        && ($request->data()['current']['kadar_asap'] ?? null) === 870.0
        && ($request->data()['logs'][0]['kadar_asap'] ?? null) === 870.0
        && ($request->data()['logs'][0]['aksi_kipas'] ?? null) === 'ON');
});

it('returns rule-based results from all prediction endpoints when the ML service is unavailable', function () {
    config(['services.ml_service.url' => 'http://127.0.0.1:5001']);
    Http::preventStrayRequests();
    Http::fake([
        'http://127.0.0.1:5001/*' => Http::failedConnection(),
    ]);
    $this->travelTo(now()->startOfDay()->addHours(9));

    $this->user->sensorLogs()->create([
        'temperature' => 0,
        'humidity' => 0,
        'distance' => 0,
        'gas_level' => 2900,
        'relay_status' => true,
    ]);

    $this->actingAs($this->user);

    $this->getJson('/ml/classification')
        ->assertOk()
        ->assertJsonPath('status_kategori', 'Berbahaya')
        ->assertJsonPath('source', 'fallback');
    $this->getJson('/ml/forecast')
        ->assertOk()
        ->assertJsonPath('source', 'fallback')
        ->assertJsonPath('prediksi_15_menit', 2900);
    $this->getJson('/ml/anomaly-schedule')
        ->assertOk()
        ->assertJsonPath('is_anomaly', true)
        ->assertJsonPath('source', 'fallback')
        ->assertJsonPath('rekomendasi_jadwal.jam_mulai', 8);
});

it('classifies air without using legacy distance values', function () {
    config(['services.ml_service.url' => 'http://127.0.0.1:5001']);
    Http::preventStrayRequests();
    Http::fake([
        'http://127.0.0.1:5001/*' => Http::failedConnection(),
    ]);

    $this->actingAs($this->user)
        ->getJson('/ml/classification')
        ->assertOk()
        ->assertJsonPath('status_kategori', 'Belum ada data');

    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 2,
        'gas_level' => 100,
        'relay_status' => false,
    ]);

    $this->getJson('/ml/classification')
        ->assertOk()
        ->assertJsonPath('status_kategori', 'Aman')
        ->assertJsonPath('source', 'fallback');
});

it('requires authentication before returning internal ML predictions', function () {
    $this->get('/ml/classification')->assertRedirect(route('login'));
    $this->get('/ml/forecast')->assertRedirect(route('login'));
    $this->get('/ml/anomaly-schedule')->assertRedirect(route('login'));
});

it('weights compressed intervals by duration in the rule-based forecast', function () {
    config(['services.ml_service.url' => 'http://127.0.0.1:5001']);
    Http::preventStrayRequests();
    Http::fake([
        'http://127.0.0.1:5001/*' => Http::failedConnection(),
    ]);

    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 100,
        'gas_level' => 100,
        'relay_status' => false,
        'waktu_mulai' => now()->subSeconds(61),
        'waktu_selesai' => now()->subSeconds(60),
        'durasi_detik' => 1,
    ]);
    $this->user->sensorLogs()->create([
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 100,
        'gas_level' => 900,
        'relay_status' => false,
        'waktu_mulai' => now()->subSeconds(60),
        'waktu_selesai' => now(),
        'durasi_detik' => 60,
    ]);

    $this->actingAs($this->user)
        ->getJson('/ml/forecast')
        ->assertOk()
        ->assertJsonPath('source', 'fallback')
        ->assertJsonPath('prediksi_15_menit', 900)
        ->assertJsonPath('prediksi_30_menit', 900);
});
