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
}
