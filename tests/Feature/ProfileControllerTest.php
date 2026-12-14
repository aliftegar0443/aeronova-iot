<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

describe('profile page', function () {
    it('redirects guests to login', function () {
        $this->get('/profile')->assertRedirectToRoute('login');
    });

    it('requires authentication for profile changes', function () {
        $this->post('/profile/info')->assertRedirectToRoute('login');
        $this->post('/profile/password')->assertRedirectToRoute('login');
    });

    it('shows account and hardware information for the authenticated user', function () {
        $user = User::factory()->create();
        Cache::put($user->deviceCacheKey('esp_device_name'), 'Stale ESP Device', 60);
        Cache::put($user->deviceCacheKey('esp_hardware'), 'Stale ESP Hardware', 60);
        Cache::put($user->deviceCacheKey('esp_sensors'), 'Stale ESP Sensors', 60);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertViewIs('profile')
            ->assertSee($user->name)
            ->assertSee('Profil Akun')
            ->assertViewHas('isOnline', false)
            ->assertSee('data-api-key="'.$user->device_api_key.'"', false)
            ->assertSee("'X-API-KEY': hardwareCard.dataset.apiKey", false)
            ->assertSee('Belum Terdeteksi (Offline)')
            ->assertSee('Tidak terbaca (Menunggu perangkat terhubung)')
            ->assertDontSee('Stale ESP Device')
            ->assertDontSee('Stale ESP Hardware')
            ->assertDontSee('Stale ESP Sensors')
            ->assertSee('color: #64748b;', false)
            ->assertSee('TERPUTUS')
            ->assertSee('name="current_password"', false)
            ->assertDontSee('name="device_name"', false);
    });

    it('reports the device online when its latest interval ended within ten seconds', function () {
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->create();
        $receivedAt = now()->subSeconds(10);
        Cache::put($user->deviceCacheKey('esp_device_name'), 'AeroNova ESP32-S3', 60);
        Cache::put($user->deviceCacheKey('esp_hardware'), 'ESP32-S3 Dev Module Rev B', 60);
        Cache::put($user->deviceCacheKey('esp_sensors'), 'DHT11 and MQ-2', 60);

        $latestLog = $user->sensorLogs()->create([
            'temperature' => 25.5,
            'humidity' => 60,
            'distance' => 120,
            'gas_level' => 800,
            'relay_status' => false,
            'waktu_mulai' => $receivedAt,
            'waktu_selesai' => $receivedAt,
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertViewHas('latestSensorLog', $latestLog)
            ->assertViewHas('isOnline', true)
            ->assertViewHas('device_name', 'AeroNova ESP32-S3')
            ->assertViewHas('hardware_spec', 'ESP32-S3 Dev Module Rev B')
            ->assertViewHas('active_sensors', 'DHT11 and MQ-2')
            ->assertSee('TERHUBUNG')
            ->assertSee('AeroNova ESP32-S3')
            ->assertSee('ESP32-S3 Dev Module Rev B')
            ->assertSee('DHT11 and MQ-2')
            ->assertSee('color: #f8fafc;', false)
            ->assertSee($receivedAt->format('d/m/Y H:i:s'));
    });

    it('reports the device offline when its latest interval ended more than ten seconds ago', function () {
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->create();
        $receivedAt = now()->subSeconds(16);

        $latestLog = $user->sensorLogs()->create([
            'temperature' => 25.5,
            'humidity' => 60,
            'distance' => 120,
            'gas_level' => 800,
            'relay_status' => false,
            'waktu_mulai' => $receivedAt,
            'waktu_selesai' => $receivedAt,
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertViewHas('isOnline', false)
            ->assertSee('Tidak terbaca (Menunggu perangkat terhubung)')
            ->assertSee('TERPUTUS');
    });

    it('does not treat a recent row without waktu_selesai as an online device', function () {
        $user = User::factory()->create();
        $log = $user->sensorLogs()->create([
            'temperature' => 25.5,
            'humidity' => 60,
            'distance' => 120,
            'gas_level' => 800,
            'relay_status' => false,
            'waktu_mulai' => now(),
            'waktu_selesai' => null,
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertViewHas('latestSensorLog', $log)
            ->assertViewHas('isOnline', false)
            ->assertSee('data-is-online="false"', false)
            ->assertSee('TERPUTUS');
    });
});

describe('profile updates', function () {
    it('rejects missing profile details and malformed email addresses', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/info', [
                'name' => '',
                'email' => 'not-an-email',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('profile', ['name', 'email']);
    });

    it('updates profile details while keeping the user’s existing email', function () {
        $user = User::factory()->create([
            'email' => 'captain@example.test',
        ]);

        $this->actingAs($user)
            ->post('/profile/info', [
                'name' => 'Kapten AeroNova Baru',
                'email' => 'captain@example.test',
                'device_name' => 'User-defined device name must be ignored',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('profile_status', 'Profil berhasil diperbarui.');

        expect($user->refresh()->name)->toBe('Kapten AeroNova Baru')
            ->and($user->email)->toBe('captain@example.test');
    });

    it('rejects a profile email already owned by another user', function () {
        User::factory()->create(['email' => 'taken@example.test']);
        $user = User::factory()->create(['email' => 'captain@example.test']);

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/info', [
                'name' => 'Kapten AeroNova',
                'email' => 'taken@example.test',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('profile', ['email']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => 'captain@example.test',
        ]);
    });

    it('updates the password only after checking the current password', function () {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->post('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('password_status', 'Password berhasil diperbarui.');

        expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
        $this->assertAuthenticatedAs($user);
        $this->get('/profile')->assertOk();
    });

    it('keeps the existing password when the current password is incorrect', function () {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/password', [
                'current_password' => 'incorrect-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('password', ['current_password']);

        expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
    });

    it('rejects a new password shorter than eight characters', function () {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'shorter',
                'password_confirmation' => 'shorter',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('password', ['password']);

        expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
    });

    it('rejects a new password that does not match its confirmation', function () {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('password', ['password']);

        expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
    });
});
