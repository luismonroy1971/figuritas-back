<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'editorial',
        'edicion',
        'anio',
        'descripcion',
        'portada_url',
        'total_stickers',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'total_stickers' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function stickers(): HasMany
    {
        return $this->hasMany(Sticker::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_albums')
            ->using(UserAlbum::class)
            ->withPivot('id', 'fecha_inicio')
            ->withTimestamps();
    }
}
