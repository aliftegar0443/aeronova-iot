<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ResolveDeviceApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            $apiKey = $request->input('api_key');
        }
        $apiKey = is_string($apiKey) ? trim($apiKey) : '';

        $payload = $request->all();
        if (array_key_exists('api_key', $payload)) {
            $payload['api_key'] = '[REDACTED]';
        }

        Log::info('ESP32 Payload:', [
            'payload' => $payload,
            'api_key' => $this->maskApiKey($apiKey),
            'ip' => $request->ip(),
        ]);

        $user = $apiKey !== ''
            ? User::query()->where('device_api_key', $apiKey)->first()
            : null;

        if ($user === null && $apiKey === '' && app()->environment(['local', 'testing'])) {
            $user = User::query()->orderBy('id')->first();
        }

        if (! $user instanceof User) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Device API Key',
            ], 401);
        }

        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }

    private function maskApiKey(string $apiKey): ?string
    {
        if ($apiKey === '') {
            return null;
        }

        if (strlen($apiKey) <= 8) {
            return str_repeat('*', strlen($apiKey));
        }

        return substr($apiKey, 0, 4).'...'.substr($apiKey, -4);
    }
}
