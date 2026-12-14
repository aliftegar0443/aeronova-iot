<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'temperature',
    'humidity',
    'distance',
    'gas_level',
    'relay_status',
    'waktu_mulai',
    'waktu_selesai',
    'durasi_detik',
    'user_id',
])]
class SensorLog extends Model
{
    private const ONLINE_WINDOW_SECONDS = 10;

    #[Scope]
    protected function latestReceived(Builder $query): void
    {
        $query->orderByDesc('waktu_selesai')->orderByDesc('id');
    }

    public function receivedAt(): ?Carbon
    {
        return $this->waktu_selesai ?? $this->created_at;
    }

    public function isOnline(int $staleAfterSeconds = self::ONLINE_WINDOW_SECONDS): bool
    {
        $receivedAt = $this->waktu_selesai;
        $now = now();

        return $receivedAt !== null
            && $receivedAt->greaterThanOrEqualTo($now->copy()->subSeconds($staleAfterSeconds))
            && $receivedAt->lessThanOrEqualTo($now);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'humidity' => 'float',
            'distance' => 'integer',
            'gas_level' => 'integer',
            'relay_status' => 'boolean',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'durasi_detik' => 'integer',
        ];
    }
}
