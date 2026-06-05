<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Sticker;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlbumController extends Controller
{
    public function index(): JsonResponse
    {
        $albums = Album::query()
            ->withCount(['stickers', 'users'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $albums]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $album = Album::query()->create($data);

        return response()->json([
            'message' => 'Album creado correctamente.',
            'data' => $album,
        ], 201);
    }

    public function show(Album $album): JsonResponse
    {
        $album->loadCount(['stickers', 'users']);

        return response()->json(['data' => $album]);
    }

    public function update(Request $request, Album $album): JsonResponse
    {
        $album->update($this->validated($request, $album->id));

        return response()->json([
            'message' => 'Album actualizado correctamente.',
            'data' => $album->fresh(),
        ]);
    }

    public function destroy(Album $album): JsonResponse
    {
        $album->delete();

        return response()->json([
            'message' => 'Album eliminado correctamente.',
        ]);
    }

    public function stats(): JsonResponse
    {
        $topMissing = Sticker::query()
            ->select('stickers.id', 'stickers.codigo', 'stickers.nombre', 'albums.nombre as album_nombre')
            ->join('albums', 'albums.id', '=', 'stickers.album_id')
            ->withCount([
                'userStates as missing_count' => function ($query) {
                    $query->where('tiene', false);
                },
            ])
            ->orderByDesc('missing_count')
            ->limit(5)
            ->get();

        return response()->json([
            'totals' => [
                'users' => User::query()->where('rol', 'usuario')->count(),
                'albums' => Album::query()->count(),
                'active_albums' => Album::query()->where('activo', true)->count(),
                'stickers' => Sticker::query()->count(),
            ],
            'top_missing_stickers' => $topMissing,
        ]);
    }

    private function validated(Request $request, ?int $albumId = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:180'],
            'editorial' => ['required', 'string', 'max:120'],
            'edicion' => ['nullable', 'string', 'max:120'],
            'anio' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'descripcion' => ['nullable', 'string'],
            'portada_url' => ['nullable', 'url'],
            'total_stickers' => ['nullable', 'integer', 'min:0'],
            'activo' => ['required', 'boolean'],
        ]);
    }
}
