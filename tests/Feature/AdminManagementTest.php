<?php

use App\Models\NewsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('restricts admin pages to authenticated administrators', function () {
    $author = User::factory()->create();
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Berita admin',
        'category' => 'Berita',
        'content' => 'Konten.',
        'author_id' => $author->id,
    ]);

    $this->get('/admin/news')->assertRedirectToRoute('login');
    $this->get('/admin/users')->assertRedirectToRoute('login');
    $this->get(route('admin.news.edit', $newsEvent))->assertRedirectToRoute('login');
    $this->put(route('admin.news.update', $newsEvent), [
        'title' => 'Tidak berwenang',
        'category' => 'Berita',
        'content' => 'Konten.',
    ])->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create())
        ->get('/admin/news')
        ->assertForbidden();
    $this->get(route('admin.news.edit', $newsEvent))->assertForbidden();
    $this->put(route('admin.news.update', $newsEvent), [
        'title' => 'Tidak berwenang',
        'category' => 'Berita',
        'content' => 'Konten.',
    ])->assertForbidden();

    $this->get('/admin/users')->assertForbidden();
    $this->assertDatabaseHas('news_events', [
        'id' => $newsEvent->id,
        'title' => 'Berita admin',
    ]);
});

it('shows admin navigation and account monitoring statistics', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'admin']);
    User::factory()->create([
        'name' => 'Pengguna AeroNova',
        'email' => 'user@example.test',
        'last_login_at' => now()->subDay(),
    ]);

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('ADMIN PANEL')
        ->assertSee('Kelola Berita & Event')
        ->assertSee('Pantau Pengguna');

    $this->get('/admin/users')
        ->assertOk()
        ->assertViewIs('admin.users.index')
        ->assertViewHas('totalUsers', 3)
        ->assertViewHas('totalAdmins', 2)
        ->assertViewHas('totalRegularUsers', 1)
        ->assertSee('Total Pengguna Terdaftar')
        ->assertSee('Jumlah Admin')
        ->assertSee('Pengguna Reguler')
        ->assertSee('Pengguna AeroNova')
        ->assertSee('Belum pernah login', false);
});

it('lets an administrator publish a news event with a public image and delete both', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/news')
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('id="imageInput"', false)
        ->assertDontSee('name="image"', false)
        ->assertSee('name="image_base64"', false)
        ->assertSee('id="imagePreview"', false);

    $image = UploadedFile::fake()->image('open-day.png');
    $this->post('/admin/news', [
        'title' => 'AeroNova Open Day',
        'category' => 'Event',
        'event_date' => '2026-12-01',
        'image_base64' => 'data:image/png;base64,'.base64_encode(file_get_contents($image->getPathname())),
        'content' => '<p><strong>Temui tim AeroNova pada acara Open Day.</strong><script>alert(1)</script></p>',
    ])
        ->assertRedirectToRoute('admin.news.index')
        ->assertSessionHas('status');

    $newsEvent = NewsEvent::query()->where('title', 'AeroNova Open Day')->firstOrFail();
    expect($newsEvent->author_id)->toBe($admin->id)
        ->and($newsEvent->category)->toBe('Event')
        ->and($newsEvent->event_date?->format('Y-m-d'))->toBe('2026-12-01')
        ->and(str_starts_with($newsEvent->image_path, 'uploads/news/'))->toBeTrue();
    expect($newsEvent->content)->toContain('<strong>Temui tim AeroNova pada acara Open Day.</strong>')
        ->and($newsEvent->content)->not->toContain('<script>');
    expect(File::exists(public_path($newsEvent->image_path)))->toBeTrue();

    $this->get('/admin/news')
        ->assertOk()
        ->assertSee(asset($newsEvent->image_path), false);

    $this->delete(route('admin.news.destroy', $newsEvent))
        ->assertRedirectToRoute('admin.news.index');

    $this->assertDatabaseMissing('news_events', ['id' => $newsEvent->id]);
    expect(File::exists(public_path($newsEvent->image_path)))->toBeFalse();
});

it('lets an administrator edit rich text and keeps the existing cover when no replacement is uploaded', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $image = UploadedFile::fake()->image('existing-cover.png');
    File::ensureDirectoryExists(public_path('uploads/news'));
    $imagePath = 'uploads/news/existing-cover.png';
    File::put(public_path($imagePath), file_get_contents($image->getPathname()));
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Judul awal',
        'category' => 'Berita',
        'event_date' => '2026-12-01',
        'image_path' => $imagePath,
        'content' => '<p>Konten awal</p>',
        'author_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.news.edit', $newsEvent))
        ->assertOk()
        ->assertSee('Judul awal')
        ->assertSee('data-initial-content="&lt;p&gt;Konten awal&lt;/p&gt;"', false)
        ->assertSee('Simpan Perubahan');

    $this->put(route('admin.news.update', $newsEvent), [
        'title' => 'Judul diperbarui',
        'category' => 'Event',
        'event_date' => '2026-12-15',
        'content' => '<h2 class="ql-align-center" onclick="alert(1)">Agenda</h2><p><strong>AeroNova</strong> <a href="javascript:alert(1)" onclick="alert(2)">IoT</a></p><script>alert(3)</script><iframe src="https://invalid.example"></iframe>',
    ])
        ->assertRedirectToRoute('admin.news.index')
        ->assertSessionHas('status', 'Berita atau event berhasil diperbarui.');

    $newsEvent->refresh();
    expect($newsEvent->title)->toBe('Judul diperbarui')
        ->and($newsEvent->category)->toBe('Event')
        ->and($newsEvent->event_date?->format('Y-m-d'))->toBe('2026-12-15')
        ->and($newsEvent->image_path)->toBe($imagePath)
        ->and($newsEvent->content)->toContain('<h2 class="ql-align-center">Agenda</h2>')
        ->and($newsEvent->content)->toContain('<strong>AeroNova</strong>')
        ->and($newsEvent->content)->not->toContain('onclick')
        ->and($newsEvent->content)->not->toContain('javascript:')
        ->and($newsEvent->content)->not->toContain('<script>')
        ->and($newsEvent->content)->not->toContain('<iframe');
    expect(File::exists(public_path($imagePath)))->toBeTrue();
});

it('replaces and removes the previous cover when an administrator uploads a new one', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $existingImage = UploadedFile::fake()->image('old-cover.png');
    $replacementImage = UploadedFile::fake()->image('new-cover.png');
    File::ensureDirectoryExists(public_path('uploads/news'));
    $existingImagePath = 'uploads/news/old-cover.png';
    File::put(public_path($existingImagePath), file_get_contents($existingImage->getPathname()));
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Berita dengan sampul',
        'category' => 'Berita',
        'image_path' => $existingImagePath,
        'content' => '<p>Konten berita.</p>',
        'author_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.news.update', $newsEvent), [
            'title' => 'Berita dengan sampul baru',
            'category' => 'Berita',
            'content' => '<p>Konten berita yang diperbarui.</p>',
            'image_base64' => 'data:image/png;base64,'.base64_encode(file_get_contents($replacementImage->getPathname())),
        ])
        ->assertRedirectToRoute('admin.news.index');

    $newsEvent->refresh();
    expect($newsEvent->image_path)->not->toBe($existingImagePath);
    expect(str_starts_with($newsEvent->image_path ?? '', 'uploads/news/'))->toBeTrue();
    expect(File::exists(public_path($existingImagePath)))->toBeFalse()
        ->and(File::exists(public_path($newsEvent->image_path)))->toBeTrue();
});

it('rejects rich text with no visible content when an administrator publishes it', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from('/admin/news')
        ->post('/admin/news', [
            'title' => 'Konten kosong',
            'category' => 'Berita',
            'content' => '<p><br></p><script>alert(1)</script>',
        ])
        ->assertRedirect('/admin/news')
        ->assertSessionHasErrors([
            'content' => 'Isi konten wajib diisi.',
        ]);

    $this->assertDatabaseCount('news_events', 0);
});

it('rejects rich text with no visible content when an administrator updates it', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $newsEvent = NewsEvent::query()->create([
        'title' => 'Konten lama',
        'category' => 'Berita',
        'content' => '<p>Konten yang sudah terbit.</p>',
        'author_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.news.edit', $newsEvent))
        ->put(route('admin.news.update', $newsEvent), [
            'title' => 'Konten baru',
            'category' => 'Event',
            'content' => '<p><br></p><script>alert(1)</script>',
        ])
        ->assertRedirect(route('admin.news.edit', $newsEvent))
        ->assertSessionHasErrors([
            'content' => 'Isi konten wajib diisi.',
        ]);

    $this->assertDatabaseHas('news_events', [
        'id' => $newsEvent->id,
        'title' => 'Konten lama',
        'category' => 'Berita',
    ]);
});

it('rejects unsupported and oversized base64 image payloads with Indonesian errors', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from('/admin/news')
        ->post('/admin/news', [
            'title' => 'Format tidak didukung',
            'category' => 'Berita',
            'content' => 'Format gambar tidak didukung.',
            'image_base64' => 'data:image/svg+xml;base64,'.base64_encode('<svg></svg>'),
        ])
        ->assertRedirect('/admin/news')
        ->assertSessionHasErrors('image_base64');

    $tooLargeImage = 'data:image/png;base64,'.base64_encode(str_repeat('A', 5 * 1024 * 1024 + 1));

    $this->post('/admin/news', [
        'title' => 'Gambar terlalu besar',
        'category' => 'Berita',
        'content' => 'Ukuran gambar melebihi batas.',
        'image_base64' => $tooLargeImage,
    ])->assertSessionHasErrors([
        'image_base64' => 'Ukuran gambar maksimal 5 MB.',
    ]);

    $this->post('/admin/news', [
        'title' => 'Invalid post',
        'category' => 'Promotion',
        'content' => 'Invalid category test.',
    ])->assertSessionHasErrors(['category']);

    $this->assertDatabaseCount('news_events', 0);
});

it('allows administrators to change another user role and remove that account', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);
    $imagePath = UploadedFile::fake()->image('post.png')->store('news', 'public');
    $publicImagePath = 'uploads/news/user-post.png';
    File::ensureDirectoryExists(public_path('uploads/news'));
    File::put(public_path($publicImagePath), 'test image');
    $newsEvent = NewsEvent::query()->create([
        'title' => 'User News',
        'category' => 'Berita',
        'image_path' => $imagePath,
        'content' => 'Published by a user.',
        'author_id' => $user->id,
    ]);
    $publicNewsEvent = NewsEvent::query()->create([
        'title' => 'User Public News',
        'category' => 'Berita',
        'image_path' => $publicImagePath,
        'content' => 'Published with a public uploads path.',
        'author_id' => $user->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $user), ['role' => 'superadmin'])
        ->assertSessionHasErrors(['role']);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'user']);

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $user), ['role' => 'admin'])
        ->assertRedirectToRoute('admin.users.index');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'admin']);

    $this->delete(route('admin.users.destroy', $user))
        ->assertRedirectToRoute('admin.users.index');

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('news_events', ['id' => $newsEvent->id]);
    $this->assertDatabaseMissing('news_events', ['id' => $publicNewsEvent->id]);
    Storage::disk('public')->assertMissing($imagePath);
    expect(File::exists(public_path($publicImagePath)))->toBeFalse();
});

it('prevents an administrator from changing or deleting their own account', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $admin), ['role' => 'user'])
        ->assertForbidden();

    $this->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
});
