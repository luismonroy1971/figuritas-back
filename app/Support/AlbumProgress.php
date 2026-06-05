<?php

namespace App\Support;

use App\Models\Album;
use App\Models\User;
use App\Models\UserSticker;

class AlbumProgress
{
    public static function forUserAlbum(User $user, Album $album): array
    {
        $total = (int) $album->stickers()->count();

        $stateQuery = UserSticker::query()
            ->where('user_id', $user->id)
            ->whereHas('sticker', fn ($query) => $query->where('album_id', $album->id));

        $owned = (clone $stateQuery)->where('tiene', true)->count();
        $repeated = (int) (clone $stateQuery)->sum('repetidas');
        $missing = max($total - $owned, 0);

        return [
            'owned' => $owned,
            'total' => $total,
            'missing' => $missing,
            'repeated' => $repeated,
            'percentage' => $total > 0 ? (int) round(($owned / $total) * 100) : 0,
        ];
    }
}
