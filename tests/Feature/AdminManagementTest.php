<?php

use App\Models\NewsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('restricts admin pages to authenticated administrators', function () {
    $this->get('/admin/news')->assertRedirectToRoute('login');
    $this->get('/admin/users')->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create())
        ->get('/admin/news')
        ->assertForbidden();

    $this->get('/admin/users')->assertForbidden();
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
        'content' => 'Temui tim AeroNova pada acara Open Day.',
    ])
        ->assertRedirectToRoute('admin.news.index')
        ->assertSessionHas('status');

    $newsEvent = NewsEvent::query()->where('title', 'AeroNova Open Day')->firstOrFail();
    expect($newsEvent->author_id)->toBe($admin->id)
        ->and($newsEvent->category)->toBe('Event')
        ->and($newsEvent->event_date?->format('Y-m-d'))->toBe('2026-12-01')
        ->and(str_starts_with($newsEvent->image_path, 'uploads/news/'))->toBeTrue();
    expect(File::exists(public_path($newsEvent->image_path)))->toBeTrue();

    $this->get('/admin/news')
        ->assertOk()
        ->assertSee(asset($newsEvent->image_path), false);

    $this->delete(route('admin.news.destroy', $newsEvent))
        ->assertRedirectToRoute('admin.news.index');

    $this->assertDatabaseMissing('news_events', ['id' => $newsEvent->id]);
    expect(File::exists(public_path($newsEvent->image_path)))->toBeFalse();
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
