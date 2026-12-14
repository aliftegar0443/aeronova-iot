<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'totalUsers' => User::query()->count(),
            'totalAdmins' => User::query()->where('role', 'admin')->count(),
            'totalRegularUsers' => User::query()->where('role', 'user')->count(),
            'users' => User::query()->latest()->paginate(20),
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403, 'Role akun yang sedang digunakan tidak dapat diubah.');

        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'user'])],
        ]);

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Role pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403, 'Akun yang sedang digunakan tidak dapat dihapus.');

        $imagePaths = $user->newsEvents()
            ->whereNotNull('image_path')
            ->pluck('image_path');

        $user->delete();

        foreach ($imagePaths as $imagePath) {
            if (str_starts_with($imagePath, 'uploads/news/')) {
                $publicImagePath = public_path($imagePath);

                if (File::exists($publicImagePath) && ! File::delete($publicImagePath)) {
                    throw new RuntimeException('Gambar berita milik pengguna gagal dihapus dari folder publik.');
                }

                continue;
            }

            if (str_starts_with($imagePath, 'news/')
                && Storage::disk('public')->exists($imagePath)
                && ! Storage::disk('public')->delete($imagePath)) {
                throw new RuntimeException('Gambar berita milik pengguna gagal dihapus dari storage publik.');
            }
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Akun pengguna berhasil dihapus.');
    }
}
