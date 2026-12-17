<?php

namespace App\Http\Controllers;

use App\Models\NewsEvent;
use App\Models\SensorLog;
use App\Services\NewsContentSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class NewsEventController extends Controller
{
    public function welcome(): View
    {
        return view('welcome', [
            'newsEvents' => NewsEvent::query()->with('author')->latest()->limit(6)->get(),
        ]);
    }

    public function trial(): View
    {
        $latestSensorLog = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->first();
        $lastSeenAt = $latestSensorLog?->receivedAt();

        return view('trial', [
            'latestSensorLog' => $latestSensorLog,
            'lastSeenAt' => $lastSeenAt,
            'isOnline' => $latestSensorLog?->isOnline() ?? false,
            'newsEvents' => NewsEvent::query()->with('author')->latest()->limit(3)->get(),
        ]);
    }

    public function show(NewsEvent $newsEvent, NewsContentSanitizer $sanitizer): View
    {
        $newsEvent->loadMissing('author');
        $newsEvent->content = $sanitizer->sanitize($newsEvent->content);

        return view('news.show', [
            'newsEvent' => $newsEvent,
        ]);
    }

    public function index(NewsContentSanitizer $sanitizer): View
    {
        return view('admin.news.index', [
            'newsEvents' => NewsEvent::query()->with('author')->latest()->paginate(12),
            'editingNewsEvent' => null,
            'editorContent' => $sanitizer->sanitize((string) old('content', '')),
        ]);
    }

    public function edit(NewsEvent $newsEvent, NewsContentSanitizer $sanitizer): View
    {
        return view('admin.news.index', [
            'newsEvents' => NewsEvent::query()->with('author')->latest()->paginate(12),
            'editingNewsEvent' => $newsEvent,
            'editorContent' => $sanitizer->sanitize((string) old('content', $newsEvent->content)),
        ]);
    }

    public function store(Request $request, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['Berita', 'Event'])],
            'event_date' => ['nullable', 'date'],
            'image_base64' => ['nullable', 'string', 'max:7000000'],
            'content' => ['required', 'string'],
        ], [
            'image_base64.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $validated['content'] = $this->sanitizeContent($validated['content'], $sanitizer);
        $imageBase64 = $validated['image_base64'] ?? null;
        unset($validated['image_base64']);

        $imagePath = $this->storeImage($imageBase64);

        try {
            NewsEvent::query()->create([
                ...$validated,
                'image_path' => $imagePath,
                'author_id' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            $this->deleteImageFile($imagePath);

            throw $exception;
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita atau event berhasil dipublikasikan.');
    }

    public function update(Request $request, NewsEvent $newsEvent, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['Berita', 'Event'])],
            'event_date' => ['nullable', 'date'],
            'image_base64' => ['nullable', 'string', 'max:7000000'],
            'content' => ['required', 'string'],
        ], [
            'image_base64.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $validated['content'] = $this->sanitizeContent($validated['content'], $sanitizer);
        $imageBase64 = $validated['image_base64'] ?? null;
        unset($validated['image_base64']);

        $previousImagePath = $newsEvent->image_path;
        $newImagePath = $this->storeImage($imageBase64);

        try {
            $updated = $newsEvent->update([
                ...$validated,
                'image_path' => $newImagePath ?? $previousImagePath,
            ]);

            if (! $updated) {
                throw new RuntimeException('Berita atau event gagal diperbarui.');
            }
        } catch (Throwable $exception) {
            $this->deleteImageFile($newImagePath);

            throw $exception;
        }

        if ($newImagePath !== null) {
            $this->deleteImageFile($previousImagePath);
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita atau event berhasil diperbarui.');
    }

    public function destroy(NewsEvent $newsEvent): RedirectResponse
    {
        $this->deleteImageFile($newsEvent->image_path);

        $newsEvent->delete();

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita atau event berhasil dihapus.');
    }

    /**
     * @return array{contents: string, extension: string}
     */
    private function decodeImageDataUrl(string $imageDataUrl): array
    {
        if (! preg_match('/\Adata:image\/(png|jpe?g|webp);base64,([A-Za-z0-9+\/]*={0,2})\z/i', $imageDataUrl, $matches)) {
            throw ValidationException::withMessages([
                'image_base64' => 'Pilih gambar PNG, JPG, JPEG, atau WEBP yang valid.',
            ]);
        }

        $decodedImage = base64_decode($matches[2], true);
        if (! is_string($decodedImage)) {
            throw ValidationException::withMessages([
                'image_base64' => 'Data gambar tidak valid. Pilih kembali gambar lalu coba lagi.',
            ]);
        }

        if (strlen($decodedImage) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'image_base64' => 'Ukuran gambar maksimal 5 MB.',
            ]);
        }

        $imageDetails = @getimagesizefromstring($decodedImage);
        $expectedMime = match (strtolower($matches[1])) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        };

        if ($imageDetails === false || ($imageDetails['mime'] ?? null) !== $expectedMime) {
            throw ValidationException::withMessages([
                'image_base64' => 'Data gambar tidak sesuai format PNG, JPG, JPEG, atau WEBP.',
            ]);
        }

        $extension = match ($expectedMime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        };

        return [
            'contents' => $decodedImage,
            'extension' => $extension,
        ];
    }

    private function sanitizeContent(string $content, NewsContentSanitizer $sanitizer): string
    {
        $sanitizedContent = $sanitizer->sanitize($content);

        if (! $sanitizer->hasVisibleText($sanitizedContent)) {
            throw ValidationException::withMessages([
                'content' => 'Isi konten wajib diisi.',
            ]);
        }

        return $sanitizedContent;
    }

    private function storeImage(?string $imageBase64): ?string
    {
        if ($imageBase64 === null || $imageBase64 === '') {
            return null;
        }

        $image = $this->decodeImageDataUrl($imageBase64);
        File::ensureDirectoryExists(public_path('uploads/news'));

        $filename = Str::uuid()->toString().'.'.$image['extension'];
        $targetPath = public_path('uploads/news/'.$filename);
        $bytesWritten = file_put_contents($targetPath, $image['contents'], LOCK_EX);

        if ($bytesWritten !== strlen($image['contents'])) {
            File::delete($targetPath);

            throw new RuntimeException('Gambar berita gagal disimpan ke folder publik.');
        }

        return 'uploads/news/'.$filename;
    }

    private function deleteImageFile(?string $imagePath): void
    {
        if ($imagePath === null) {
            return;
        }

        if (str_starts_with($imagePath, 'uploads/news/')) {
            $publicImagePath = public_path($imagePath);

            if (File::exists($publicImagePath) && ! File::delete($publicImagePath)) {
                throw new RuntimeException('Gambar berita gagal dihapus dari folder publik.');
            }

            return;
        }

        if (str_starts_with($imagePath, 'news/')
            && Storage::disk('public')->exists($imagePath)
            && ! Storage::disk('public')->delete($imagePath)) {
            throw new RuntimeException('Gambar berita gagal dihapus dari storage publik.');
        }
    }
}
