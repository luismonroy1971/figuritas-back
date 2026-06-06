<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'celular',
        'rol',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function albums(): BelongsToMany
    {
        return $this->belongsToMany(Album::class, 'user_albums')
            ->using(UserAlbum::class)
            ->withPivot('id', 'fecha_inicio')
            ->withTimestamps();
    }

    public function userAlbums(): HasMany
    {
        return $this->hasMany(UserAlbum::class);
    }

    public function userStickers(): HasMany
    {
        return $this->hasMany(UserSticker::class);
    }

    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function shareKey(): string
    {
        $encodedId = self::base64UrlEncode((string) $this->getKey());
        $signature = substr(hash_hmac('sha256', $encodedId, (string) config('app.key')), 0, 32);

        return $encodedId.'.'.$signature;
    }

    public static function fromShareKey(string $shareKey): ?self
    {
        [$encodedId, $signature] = array_pad(explode('.', $shareKey, 2), 2, null);

        if (! $encodedId || ! $signature) {
            return null;
        }

        $expectedSignature = substr(
            hash_hmac('sha256', $encodedId, (string) config('app.key')),
            0,
            32
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $decodedId = self::base64UrlDecode($encodedId);

        if ($decodedId === null || ! ctype_digit($decodedId)) {
            return null;
        }

        return self::query()->find((int) $decodedId);
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        $padding = strlen($value) % 4;

        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
