<?php

use App\Models\NewsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('shows a public landing page with the latest news and event links', function () {
    $author = User::factory()->create();
    $newsEvent = NewsEvent::query()->create([
        'title' => 'AeroNova Air Lab',
        'category' => 'Event',
        'event_date' => '2026-12-01',
        'content' => 'Kegiatan pengenalan alat dan pemantauan udara.',
        'author_id' => $author->id,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertViewIs('welcome')
        ->assertSee('IoT Air Intelligence')
        ->assertSee('Mode Trial')
        ->assertSee('Berita & Event AeroNova')
        ->assertSee('AeroNova Air Lab')
        ->assertSee(route('news.show', $newsEvent));
});

it('renders direct public upload URLs across news surfaces', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    $imagePath = 'uploads/news/aeronova-update.png';
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Pembaruan AeroNova',
        'category' => 'Berita',
        'image_path' => $imagePath,
        'content' => 'Informasi terbaru.',
        'author_id' => $author->id,
    ]);

    $imageUrl = 'src="'.asset($imagePath).'"';

    $this->get('/')
        ->assertOk()
        ->assertSee($imageUrl, false);

    $this->get('/trial')
        ->assertOk()
        ->assertSee($imageUrl, false);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee($imageUrl, false);

    $this->get(route('news.show', $newsEvent))
        ->assertOk()
        ->assertSee($imageUrl, false);
});

it('keeps trial telemetry scoped to an authenticated account', function () {
    $author = User::factory()->create();
    NewsEvent::query()->create([
        'title' => 'Pengumuman AeroNova',
        'category' => 'Berita',
        'content' => 'Informasi pengembangan terbaru.',
        'author_id' => $author->id,
    ]);
    $author->sensorLogs()->create([
        'temperature' => 27.5,
        'humidity' => 61,
        'distance' => 120,
        'gas_level' => 720,
        'relay_status' => false,
    ]);

    $this->get('/trial')
        ->assertOk()
        ->assertViewIs('trial')
        ->assertSee('Anda sedang berada di Mode Trial (Pratinjau).')
        ->assertSee('PERANGKAT OFFLINE')
        ->assertSee('trialDeviceApiKey', false)
        ->assertDontSee('Jarak Pandang')
        ->assertDontSee('jarak pandang')
        ->assertDontSee('27.5')
        ->assertDontSee('720<small>ADC</small>', false)
        ->assertSee('Pengumuman AeroNova')
        ->assertDontSee('Nyalakan kipas')
        ->assertDontSee('name="relay_status"', false);
});

it('renders safe rich text and removes unsafe markup from public news details', function () {
    $author = User::factory()->create();
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Berita <AeroNova>',
        'category' => 'Berita',
        'content' => '<h2 class="ql-align-center" onclick="alert(1)">Berita aman</h2><p><strong>Konten</strong> <a href="javascript:alert(1)">berbahaya</a></p><script>alert(1)</script>',
        'author_id' => $author->id,
    ]);

    $this->get(route('news.show', $newsEvent))
        ->assertOk()
        ->assertViewIs('news.show')
        ->assertSee('<h2 class="ql-align-center">Berita aman</h2>', false)
        ->assertSee('<strong>Konten</strong>', false)
        ->assertDontSee('onclick')
        ->assertDontSee('javascript:')
        ->assertDontSee('<script>')
        ->assertDontSee('alert(1)');
});
