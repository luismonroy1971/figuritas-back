<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Support\AlbumProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $albums = Album::query()
            ->where('activo', true)
            ->withCount('stickers')
            ->orderBy('nombre')
            ->get()
            ->map(function (Album $album) use ($user) {
                $isCollecting = $user->albums()->where('albums.id', $album->id)->exists();

                return [
                    'id' => $album->id,
                    'nombre' => $album->nombre,
                    'editorial' => $album->editorial,
                    'edicion' => $album->edicion,
                    'anio' => $album->anio,
                    'descripcion' => $album->descripcion,
                    'portada_url' => $album->portada_url,
                    'total_stickers' => $album->stickers_count,
                    'activo' => $album->activo,
                    'is_collecting' => $isCollecting,
                    'progress' => $isCollecting ? AlbumProgress::forUserAlbum($user, $album) : null,
                ];
            });

        return response()->json(['data' => $albums]);
    }
}
