<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $latestSensorLog = SensorLog::query()
            ->where('user_id', $user->id)
            ->latestReceived()
            ->first();
        $lastSeenAt = $latestSensorLog?->receivedAt();
        $isOnline = $latestSensorLog?->isOnline() ?? false;
        $device_name = $isOnline
            ? (Cache::get($user->deviceCacheKey('esp_device_name'), 'Air Purifier AeroNova v1') ?: 'Air Purifier AeroNova v1')
            : 'Belum Terdeteksi (Offline)';
        $hardware_spec = $isOnline
            ? Cache::get($user->deviceCacheKey('esp_hardware'), 'ESP32-S3 Dev Module (Client Mode)')
            : 'Tidak terbaca (Menunggu perangkat terhubung)';
        $active_sensors = $isOnline
            ? Cache::get($user->deviceCacheKey('esp_sensors'), 'DHT11 (Suhu & Kelembaban), HC-SR04 (Jarak), MQ-2 (Gas/Asap), Dual Relay, OLED SSD1306')
            : 'Tidak terbaca (Menunggu perangkat terhubung)';

        $initials = collect(preg_split('/\s+/', trim($user->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(static fn (string $namePart): string => mb_strtoupper(mb_substr($namePart, 0, 1)))
            ->implode('');

        return view('profile', [
            'user' => $user,
            'initials' => $initials !== '' ? $initials : 'AN',
            'latestSensorLog' => $latestSensorLog,
            'lastSeenAt' => $lastSeenAt,
            'isOnline' => $isOnline,
            'device_name' => $device_name,
            'hardware_spec' => $hardware_spec,
            'active_sensors' => $active_sensors,
        ]);
    }

    public function updateInfo(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
        ]);

        $user->fill($validated)->save();

        return redirect()->route('profile')->with('profile_status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password lama tidak sesuai.',
            ], 'password');
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()->route('profile')->with('password_status', 'Password berhasil diperbarui.');
    }

    public function regenerateDeviceApiKey(): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $user->regenerateDeviceApiKey();

        return redirect()
            ->route('profile')
            ->with('device_api_key_status', 'Device API Key berhasil dibuat ulang. Perbarui key pada perangkat ESP32.');
    }
}
