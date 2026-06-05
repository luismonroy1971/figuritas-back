<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSticker extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sticker_id',
        'tiene',
        'repetidas',
    ];

    protected function casts(): array
    {
        return [
            'tiene' => 'boolean',
            'repetidas' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sticker(): BelongsTo
    {
        return $this->belongsTo(Sticker::class);
    }
}
