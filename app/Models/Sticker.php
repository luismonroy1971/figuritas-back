<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sticker extends Model
{
    use HasFactory;

    protected $fillable = [
        'album_id',
        'codigo',
        'nombre',
        'categoria',
        'tipo',
        'imagen_url',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function userStates(): HasMany
    {
        return $this->hasMany(UserSticker::class);
    }
}
