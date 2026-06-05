<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Sticker;
use App\Models\UserSticker;
use App\Support\AlbumProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MyAlbumController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $albums = $user->albums()
            ->withCount('stickers')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Album $album) => [
                'id' => $album->id,
                'nombre' => $album->nombre,
                'editorial' => $album->editorial,
                'edicion' => $album->edicion,
                'anio' => $album->anio,
                'descripcion' => $album->descripcion,
                'portada_url' => $album->portada_url,
                'total_stickers' => $album->stickers_count,
                'activo' => $album->activo,
                'fecha_inicio' => optional($album->pivot->fecha_inicio)->format('Y-m-d'),
                'progress' => AlbumProgress::forUserAlbum($user, $album),
            ]);

        return response()->json(['data' => $albums]);
    }

    public function store(Request $request, Album $album): JsonResponse
    {
        abort_unless($album->activo, 422, 'El album seleccionado no esta disponible.');

        $request->user()->albums()->syncWithoutDetaching([
            $album->id => ['fecha_inicio' => now()->toDateString()],
        ]);

        return response()->json([
            'message' => 'Album agregado a tu coleccion.',
            'album' => [
                'id' => $album->id,
                'nombre' => $album->nombre,
            ],
        ], 201);
    }

    public function stickers(Request $request, Album $album): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->albums()->where('albums.id', $album->id)->exists(), 403, 'Debes agregar este album a tu coleccion primero.');

        $states = UserSticker::query()
            ->where('user_id', $user->id)
            ->whereHas('sticker', fn ($query) => $query->where('album_id', $album->id))
            ->get()
            ->keyBy('sticker_id');

        $filters = [
            'all' => 'Todas',
            'missing' => 'Solo faltantes',
            'repeated' => 'Solo repetidas',
        ];

        $tabs = Sticker::query()
            ->where('album_id', $album->id)
            ->orderByRaw('COALESCE(categoria, "General")')
            ->orderBy('codigo')
            ->get()
            ->groupBy(fn (Sticker $sticker) => $sticker->categoria ?: 'General')
            ->map(function (Collection $stickers, string $category) use ($states) {
                return [
                    'key' => $this->slug($category),
                    'label' => $category,
                    'count' => $stickers->count(),
                    'stickers' => $stickers->map(fn (Sticker $sticker) => $this->mapSticker($sticker, $states))->values()->all(),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'album' => [
                'id' => $album->id,
                'nombre' => $album->nombre,
                'editorial' => $album->editorial,
                'edicion' => $album->edicion,
                'anio' => $album->anio,
                'descripcion' => $album->descripcion,
                'portada_url' => $album->portada_url,
            ],
            'progress' => AlbumProgress::forUserAlbum($user, $album),
            'filters' => $filters,
            'tabs' => $tabs,
        ]);
    }

    private function mapSticker(Sticker $sticker, Collection $states): array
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

    private function slug(string $value): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $value), '-')) ?: 'general';
    }
}
