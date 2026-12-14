<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

it('shows the login form to guests', function () {
    $this->get('/login')
        ->assertOk()
        ->assertViewIs('login')
        ->assertSee('AeroNova Access')
        ->assertSee('Sistem Kontrol Udara IoT - Team ZERO')
        ->assertSee('aeronova-logo__rotor', false)
        ->assertSee('← Kembali ke Halaman Utama')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('aria-label="AeroNova, kembali ke halaman utama"', false)
        ->assertSee('aeronova-favicon.svg')
        ->assertSee('MASUK KE DASHBOARD')
        ->assertSee("sessionStorage.removeItem('aeronova_chat_history')", false);
});

it('allows repeated login form requests and at least six local login submissions per minute', function () {
    for ($request = 0; $request < 6; $request++) {
        $this->get('/login')->assertOk();
    }

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->from('/login')
            ->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);
    }
});

it('shows registration and local password recovery forms to guests', function () {
    $this->get('/register')
        ->assertOk()
        ->assertViewIs('register')
        ->assertSee('DAFTAR AKUN BARU')
        ->assertSee('aeronova-logo__rotor', false)
        ->assertSee('← Kembali ke Halaman Utama')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('aria-label="AeroNova, kembali ke halaman utama"', false)
        ->assertSee('name="password_confirmation"', false);

    $this->get('/forgot-password')
        ->assertOk()
        ->assertViewIs('forgot-password')
        ->assertSee('SIMPAN PASSWORD BARU')
        ->assertSee('aeronova-logo__rotor', false)
        ->assertSee('name="password_confirmation"', false);
});

it('allows more than five registration attempts per minute in the testing environment', function () {
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->from('/register')
            ->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }
});

it('redirects guests attempting to log out to login', function () {
    $this->post('/logout')
        ->assertRedirectToRoute('login');
});

it('redirects guests to login before displaying any IoT workspace page', function () {
    foreach (['/dashboard', '/monitoring', '/control', '/analytics'] as $path) {
        $this->get($path)->assertRedirectToRoute('login');
    }
});

it('renders every IoT workspace page for authenticated users', function () {
    $user = User::factory()->create();

    $pages = [
        '/dashboard' => 'home',
        '/monitoring' => 'monitoring',
        '/control' => 'control',
        '/analytics' => 'analytics',
    ];

    $this->actingAs($user);

    foreach ($pages as $path => $view) {
        $this->get($path)
            ->assertOk()
            ->assertViewIs($view);
    }
});

it('logs in with valid credentials and redirects to the dashboard', function () {
    $user = User::factory()->create([
        'email' => 'admin@aeronova.id',
        'role' => 'admin',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])
        ->assertRedirectToRoute('dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('registers a user, hashes their password, and signs them in', function () {
    $name = 'Aero <script>alert(1)</script>';
    $email = 'aero.captain@example.test';

    $response = $this->post('/register', [
        'name' => $name,
        'email' => $email,
        'password' => 'aeronova123',
        'password_confirmation' => 'aeronova123',
    ]);

    $user = User::query()->where('email', $email)->firstOrFail();

    $response->assertRedirectToRoute('dashboard');
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('users', [
        'name' => $name,
        'email' => $email,
    ]);
    expect(Hash::check('aeronova123', $user->password))->toBeTrue();

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('rejects duplicate registration email addresses', function () {
    User::factory()->create(['email' => 'existing@example.test']);

    $this->from('/register')->post('/register', [
        'name' => 'Second User',
        'email' => 'existing@example.test',
        'password' => 'aeronova123',
        'password_confirmation' => 'aeronova123',
    ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['email']);

    $this->assertDatabaseCount('users', 1);
});

it('rejects registration passwords shorter than eight characters and shows the field error', function () {
    $this->followingRedirects()
        ->from('/register')
        ->post('/register', [
            'name' => 'Short Password',
            'email' => 'short@example.test',
            'password' => 'shorter',
            'password_confirmation' => 'shorter',
        ])
        ->assertOk()
        ->assertViewIs('register')
        ->assertSee('class="field-error"', false)
        ->assertSee('at least 8 characters');

    $this->assertDatabaseCount('users', 0);
});

it('rejects registration passwords that do not match their confirmation', function () {
    $this->from('/register')->post('/register', [
        'name' => 'Mismatched Password',
        'email' => 'mismatch@example.test',
        'password' => 'aeronova123',
        'password_confirmation' => 'different123',
    ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['password']);

    $this->assertDatabaseCount('users', 0);
});

it('updates an existing password and displays a success message on login', function () {
    $user = User::factory()->create([
        'email' => 'recover@example.test',
        'password' => 'old-password',
    ]);

    $this->post('/forgot-password', [
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertRedirectToRoute('login')
        ->assertSessionHas('status', 'Password berhasil diperbarui! Silakan masuk.');

    $user->refresh();
    expect(Hash::check('new-password', $user->password))->toBeTrue();

    $this->get('/login')
        ->assertOk()
        ->assertSee('Password berhasil diperbarui! Silakan masuk.');
});

it('rejects password recovery for an email that is not registered', function () {
    $this->from('/forgot-password')->post('/forgot-password', [
        'email' => 'unknown@example.test',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['email' => 'Email tidak ditemukan.']);

    $this->assertDatabaseCount('users', 0);
});

it('rejects password recovery passwords that do not match their confirmation', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'different-password',
    ])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['password']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

it('rejects password recovery passwords shorter than eight characters', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $user->email,
        'password' => 'shorter',
        'password_confirmation' => 'shorter',
    ])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['password']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

it('keeps local password recovery unavailable outside local and testing environments', function () {
    $user = User::factory()->create(['password' => 'old-password']);
    $csrfToken = 'local-password-reset-token';
    app()->detectEnvironment(static fn (): string => 'production');

    $this->get('/forgot-password')->assertNotFound();
    $this->withSession(['_token' => $csrfToken])
        ->post('/forgot-password', [
            '_token' => $csrfToken,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertNotFound();

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

it('returns a visible error for incorrect credentials', function () {
    $user = User::factory()->create([
        'email' => 'admin@aeronova.com',
        'password' => 'password123',
    ]);

    $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->assertGuest();
});

it('requires an email and password to log in', function () {
    $this->from('/login')->post('/login', [])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

it('logs out and clears the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('data-clear-aeronova-chat', false)
        ->assertSee("sessionStorage.removeItem('aeronova_chat_history')", false);

    $this->actingAs($user)
        ->withSession(['temporary_value' => 'remove-me'])
        ->post('/logout')
        ->assertRedirectToRoute('login')
        ->assertSessionMissing('temporary_value');

    $this->assertGuest();
});

it('seeds the default AeroNova account with a hashed password', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'admin@aeronova.id')->firstOrFail();

    $this->assertDatabaseCount('users', 1);
    expect($user->name)->toBe('Kapten AeroNova')
        ->and($user->role)->toBe('admin')
        ->and(Hash::check('password123', $user->password))->toBeTrue();

    $this->post('/login', [
        'email' => 'admin@aeronova.id',
        'password' => 'password123',
    ])->assertRedirectToRoute('dashboard');

    $this->assertAuthenticatedAs($user);
});
