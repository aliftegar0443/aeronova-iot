<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

describe('monitoring history', function () {
    it('requires authentication to view or change sensor history', function () {
        $this->get('/monitoring')->assertRedirectToRoute('login');
        $this->get('/monitoring/sensor/export')->assertRedirectToRoute('login');
        $this->post('/monitoring/sensor')->assertRedirectToRoute('login');
        $this->put('/monitoring/sensor/1')->assertRedirectToRoute('login');
        $this->delete('/monitoring/sensor/1')->assertRedirectToRoute('login');
    });

    it('downloads only the authenticated user sensor intervals for the selected date', function () {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->sensorLogs()->create([
            'temperature' => 26.5,
            'humidity' => 61.2,
            'distance' => 143,
            'gas_level' => 870,
            'relay_status' => false,
            'waktu_mulai' => '2026-12-01 10:00:00',
            'waktu_selesai' => '2026-12-01 10:10:00',
            'durasi_detik' => 600,
        ]);
        $user->sensorLogs()->create([
            'temperature' => 27,
            'humidity' => 62,
            'distance' => 140,
            'gas_level' => 900,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-02 10:00:00',
            'waktu_selesai' => '2026-12-02 10:10:00',
            'durasi_detik' => 600,
        ]);
        $otherUser->sensorLogs()->create([
            'temperature' => 29,
            'humidity' => 70,
            'distance' => 100,
            'gas_level' => 1500,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-01 11:00:00',
            'waktu_selesai' => '2026-12-01 11:10:00',
            'durasi_detik' => 600,
        ]);

        $response = $this->actingAs($user)
            ->get('/monitoring/sensor/export?tanggal=2026-12-01');

        $response
            ->assertStreamed()
            ->assertDownload('Riwayat_Sensor_AeroNova_2026-12-01.csv')
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader(
                'content-disposition',
                'attachment; filename="Riwayat_Sensor_AeroNova_2026-12-01.csv"',
            )
            ->assertStreamedContent("\xEF\xBB\xBF".implode('', [
                "No,\"Waktu Mulai\",\"Waktu Selesai\",\"Durasi (Detik)\",\"Suhu (C)\",\"Kelembapan (%)\",\"Kadar Asap (PPM)\",\"Jarak Pandang (CM)\",\"Status Kipas\"\r\n",
                "1,\"2026-12-01 10:00:00\",\"2026-12-01 10:10:00\",600,26.5,61.2,870,143,OFF\r\n",
            ]));

        $this->actingAs($user)
            ->get('/monitoring?tanggal=2026-12-01')
            ->assertSee(
                'href="'.route('monitoring.sensor.export', ['tanggal' => '2026-12-01']).'"',
                false,
            )
            ->assertSee('Download CSV');
    });

    it('downloads all of the authenticated user sensor intervals in newest-first order when no date is selected', function () {
        $user = User::factory()->create();

        $user->sensorLogs()->create([
            'temperature' => 26.5,
            'humidity' => 61.2,
            'distance' => 143,
            'gas_level' => 870,
            'relay_status' => false,
            'waktu_mulai' => '2026-12-01 10:00:00',
            'waktu_selesai' => '2026-12-01 10:10:00',
            'durasi_detik' => 600,
        ]);
        $user->sensorLogs()->create([
            'temperature' => 27,
            'humidity' => 62,
            'distance' => 140,
            'gas_level' => 900,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-02 10:00:00',
            'waktu_selesai' => '2026-12-02 10:10:00',
            'durasi_detik' => 600,
        ]);

        $this->actingAs($user)
            ->get('/monitoring/sensor/export')
            ->assertStreamed()
            ->assertDownload('Riwayat_Sensor_AeroNova_Semua.csv')
            ->assertStreamedContent("\xEF\xBB\xBF".implode('', [
                "No,\"Waktu Mulai\",\"Waktu Selesai\",\"Durasi (Detik)\",\"Suhu (C)\",\"Kelembapan (%)\",\"Kadar Asap (PPM)\",\"Jarak Pandang (CM)\",\"Status Kipas\"\r\n",
                "1,\"2026-12-02 10:00:00\",\"2026-12-02 10:10:00\",600,27,62,900,140,ON\r\n",
                "2,\"2026-12-01 10:00:00\",\"2026-12-01 10:10:00\",600,26.5,61.2,870,143,OFF\r\n",
            ]));
    });

    it('renders the sensor history with newest intervals first and ten rows per page', function () {
        $user = User::factory()->create();

        for ($index = 1; $index <= 12; $index++) {
            $user->sensorLogs()->create([
                'temperature' => 20 + $index,
                'humidity' => 40 + $index,
                'distance' => 80 + $index,
                'gas_level' => 500 + $index,
                'relay_status' => $index % 2 === 0,
                'waktu_mulai' => now()->subMinutes($index),
                'waktu_selesai' => now()->subMinutes($index)->addSeconds(30),
                'durasi_detik' => 30,
            ]);
        }

        $this->actingAs($user)
            ->get('/monitoring')
            ->assertOk()
            ->assertViewIs('monitoring')
            ->assertViewHas('logs', function ($logs): bool {
                return $logs->count() === 10
                    && $logs->first()->gas_level === 501
                    && $logs->last()->gas_level === 510;
            })
            ->assertSee('Menampilkan 1 - 10 dari 12 data')
            ->assertSee('« Sebelumnya')
            ->assertSee('Berikutnya »')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Riwayat Pemantauan Sistem')
            ->assertSee('name="tanggal"', false)
            ->assertSee('Tambah Manual')
            ->assertSee('DURASI (DETIK)')
            ->assertSee('<td>30</td>', false)
            ->assertSee('STATUS KIPAS')
            ->assertSee('AKSI')
            ->assertSee('monitoring-fan-badge')
            ->assertSee('ON')
            ->assertSee('OFF')
            ->assertSee('Yakin hapus data ini?');

        $this->get('/monitoring?page=2')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 2);
    });

    it('shows intervals from all dates when the date filter is empty', function () {
        $user = User::factory()->create();
        $olderLog = $user->sensorLogs()->create([
            'temperature' => 25,
            'humidity' => 55,
            'distance' => 90,
            'gas_level' => 800,
            'relay_status' => false,
            'waktu_mulai' => '2026-12-08 23:50:00',
            'waktu_selesai' => '2026-12-08 23:55:00',
            'durasi_detik' => 300,
        ]);
        $newerLog = $user->sensorLogs()->create([
            'temperature' => 26,
            'humidity' => 60,
            'distance' => 100,
            'gas_level' => 850,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-09 00:05:00',
            'waktu_selesai' => '2026-12-09 00:10:00',
            'durasi_detik' => 300,
        ]);

        $this->actingAs($user)
            ->get('/monitoring')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 2
                && $logs->first()->is($newerLog)
                && $logs->last()->is($olderLog))
            ->assertSee('name="tanggal"', false)
            ->assertSee('value=""', false);
    });

    it('filters sensor history by interval start date and preserves the filter in pagination', function () {
        $user = User::factory()->create();
        $matchingLog = $user->sensorLogs()->create([
            'temperature' => 25,
            'humidity' => 55,
            'distance' => 90,
            'gas_level' => 800,
            'relay_status' => false,
            'waktu_mulai' => '2026-12-01 10:00:00',
            'waktu_selesai' => '2026-12-01 10:10:00',
            'durasi_detik' => 600,
        ]);

        for ($index = 1; $index <= 10; $index++) {
            $user->sensorLogs()->create([
                'temperature' => 25 + $index,
                'humidity' => 55,
                'distance' => 90,
                'gas_level' => 800 + $index,
                'relay_status' => false,
                'waktu_mulai' => '2026-12-01 09:'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).':00',
                'waktu_selesai' => '2026-12-01 09:'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).':30',
                'durasi_detik' => 30,
            ]);
        }

        $user->sensorLogs()->create([
            'temperature' => 27,
            'humidity' => 60,
            'distance' => 100,
            'gas_level' => 900,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-02 10:00:00',
            'waktu_selesai' => '2026-12-02 10:10:00',
            'durasi_detik' => 600,
        ]);

        $this->actingAs($user)
            ->get('/monitoring?tanggal=2026-12-01')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 10
                && $logs->first()->is($matchingLog))
            ->assertSee('tanggal=2026-12-01', false)
            ->assertSee('value="2026-12-01"', false);

        $this->get('/monitoring?tanggal=2026-12-01&page=2')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 1);
    });

    it('rejects malformed dates in the monitoring history filter', function () {
        $this->actingAs(User::factory()->create())
            ->from('/monitoring')
            ->get('/monitoring?tanggal=07-12-2026')
            ->assertRedirect('/monitoring')
            ->assertSessionHasErrors(['tanggal']);
    });
});

describe('manual sensor history', function () {
    it('creates a sensor interval and calculates its duration', function () {
        $this->travelTo('2026-12-07 13:00:00');
        $user = User::factory()->create();
        $input = [
            'waktu_mulai' => '2026-12-07T12:55:00',
            'waktu_selesai' => '2026-12-07T12:57:30',
            'suhu' => 26.5,
            'kelembapan' => 61.2,
            'kadar_asap' => 870,
            'jarak_pandang' => 143,
            'status_kipas' => 'ON',
        ];

        $this->actingAs($user)
            ->from('/monitoring')
            ->post('/monitoring/sensor', $input)
            ->assertRedirect('/monitoring')
            ->assertSessionHas('success', 'Data sensor manual berhasil ditambahkan.');

        $this->assertDatabaseHas('sensor_logs', [
            'temperature' => 26.5,
            'humidity' => 61.2,
            'distance' => 143,
            'gas_level' => 870,
            'relay_status' => true,
            'waktu_mulai' => '2026-12-07 12:55:00',
            'waktu_selesai' => '2026-12-07 12:57:30',
            'durasi_detik' => 150,
        ]);
    });

    it('updates a sensor interval and recalculates its duration', function () {
        $user = User::factory()->create();
        $sensorLog = $user->sensorLogs()->create([
            'temperature' => 25,
            'humidity' => 50,
            'distance' => 100,
            'gas_level' => 500,
            'relay_status' => false,
            'waktu_mulai' => '2026-12-07 12:00:00',
            'waktu_selesai' => '2026-12-07 12:00:30',
            'durasi_detik' => 30,
        ]);

        $this->actingAs($user)
            ->from('/monitoring')
            ->put("/monitoring/sensor/{$sensorLog->id}", [
                'waktu_mulai' => '2026-12-07T12:00:00',
                'waktu_selesai' => '2026-12-07T12:02:00',
                'suhu' => 27,
                'kelembapan' => 62,
                'kadar_asap' => 920,
                'jarak_pandang' => 140,
                'status_kipas' => 'OFF',
            ])
            ->assertRedirect('/monitoring')
            ->assertSessionHas('success', 'Data sensor berhasil diperbarui.');

        $this->assertDatabaseHas('sensor_logs', [
            'id' => $sensorLog->id,
            'temperature' => 27,
            'humidity' => 62,
            'distance' => 140,
            'gas_level' => 920,
            'relay_status' => false,
            'durasi_detik' => 120,
        ]);
    });

    it('deletes the selected sensor interval and flashes success', function () {
        $user = User::factory()->create();
        $sensorLog = $user->sensorLogs()->create([
            'temperature' => 25,
            'humidity' => 50,
            'distance' => 100,
            'gas_level' => 500,
            'relay_status' => false,
            'waktu_mulai' => now()->subMinute(),
            'waktu_selesai' => now(),
            'durasi_detik' => 60,
        ]);

        $this->actingAs($user)
            ->from('/monitoring')
            ->delete("/monitoring/sensor/{$sensorLog->id}")
            ->assertRedirect('/monitoring')
            ->assertSessionHas('success', 'Data sensor berhasil dihapus.');

        $this->assertDatabaseMissing('sensor_logs', ['id' => $sensorLog->id]);
    });

    it('rejects invalid sensor intervals without creating a row', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/monitoring')
            ->post('/monitoring/sensor', [
                'waktu_mulai' => '2026-12-07T12:05:00',
                'waktu_selesai' => '2026-12-07T12:00:00',
                'suhu' => 26,
                'kelembapan' => 50,
                'kadar_asap' => 500,
                'jarak_pandang' => 100,
                'status_kipas' => 'ON',
            ])
            ->assertRedirect('/monitoring')
            ->assertSessionHasErrors([
                'waktu_selesai' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
            ]);

        $this->assertDatabaseCount('sensor_logs', 0);
    });
});
