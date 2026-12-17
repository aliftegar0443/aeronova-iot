<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'last_login_at'])]
#[Hidden(['password', 'remember_token', 'device_api_key'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->device_api_key === null || $user->device_api_key === '') {
                $user->device_api_key = self::generateDeviceApiKey();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function sensorLogs(): HasMany
    {
        return $this->hasMany(SensorLog::class);
    }

    public function controlLogs(): HasMany
    {
        return $this->hasMany(ControlLog::class);
    }

    public function newsEvents(): HasMany
    {
        return $this->hasMany(NewsEvent::class, 'author_id');
    }

    public function deviceCacheKey(string $key): string
    {
        return 'aeronova:user:'.$this->getKey().':'.$key;
    }

    public function regenerateDeviceApiKey(): void
    {
        $this->forceFill([
            'device_api_key' => self::generateDeviceApiKey(),
        ])->save();
    }

    private static function generateDeviceApiKey(): string
    {
        return 'anv_'.Str::random(32);
    }
}
