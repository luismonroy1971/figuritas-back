<?php

namespace App\Support;

use App\Models\Album;
use App\Models\Sticker;
use App\Models\User;
use App\Models\UserSticker;
use Illuminate\Support\Collection;

class AlbumBoard
{
    public static function build(User $user, Album $album): array
    {
        $states = UserSticker::query()
            ->where('user_id', $user->id)
            ->whereHas('sticker', fn ($query) => $query->where('album_id', $album->id))
            ->get()
            ->keyBy('sticker_id');

        return [
            'progress' => AlbumProgress::forUserAlbum($user, $album),
            'filters' => self::filters(),
            'tabs' => self::tabs($album, $states),
        ];
    }

    public static function filters(): array
    {
        return [
            'all' => 'Todas',
            'missing' => 'Solo faltantes',
            'repeated' => 'Solo repetidas',
        ];
    }

    public static function tabs(Album $album, Collection $states): array
    {
        return Sticker::query()
            ->where('album_id', $album->id)
            ->orderByRaw('COALESCE(categoria, "General")')
            ->get()
            ->groupBy(fn (Sticker $sticker) => $sticker->categoria ?: 'General')
            ->map(function (Collection $stickers, string $category) use ($states) {
                $sortedStickers = Sticker::sortCollectionByNaturalCode($stickers);

                return [
                    'key' => self::slug($category),
                    'label' => $category,
                    'count' => $sortedStickers->count(),
                    'stickers' => $sortedStickers
                        ->map(fn (Sticker $sticker) => self::mapSticker($sticker, $states))
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    public static function mapSticker(Sticker $sticker, Collection $states): array
    {
        $state = $states->get($sticker->id);
        $repetidas = $state?->repetidas ?? 0;
        $tiene = (bool) ($state?->tiene ?? false);

        return [
            'id' => $sticker->id,
            'codigo' => $sticker->codigo,
            'nombre' => $sticker->nombre,
            'categoria' => $sticker->categoria,
            'tipo' => $sticker->tipo,
            'imagen_url' => $sticker->imagen_url,
            'state' => [
                'tiene' => $tiene,
                'repetidas' => $repetidas,
                'status' => $repetidas > 0 ? 'repeated' : ($tiene ? 'owned' : 'missing'),
            ],
        ];
    }

    private static function slug(string $value): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $value), '-')) ?: 'general';
    }
}
