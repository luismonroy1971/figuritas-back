<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\User;
use App\Models\UserSticker;
use App\Support\AlbumBoard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ShareController extends Controller
{
    public function link(Request $request, Album $album): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->albums()->where('albums.id', $album->id)->exists(),
            403,
            'Debes agregar este album a tu coleccion primero.'
        );

        $shareKey = $user->shareKey();

        return response()->json([
            'message' => 'Enlace publico generado correctamente. Cualquier persona con la URL puede verlo sin iniciar sesion.',
            'share_key' => $shareKey,
            'share_path' => "/compartir/{$shareKey}/album/{$album->id}",
            'album' => [
                'id' => $album->id,
                'nombre' => $album->nombre,
            ],
        ]);
    }

    public function show(string $shareKey, Album $album): JsonResponse
    {
        $user = User::fromShareKey($shareKey);

        abort_if(! $user, 404, 'El enlace compartido no es valido.');
        abort_unless(
            $user->albums()->where('albums.id', $album->id)->exists(),
            404,
            'El album solicitado no esta disponible para compartir.'
        );

        $lastUpdatedAt = UserSticker::query()
            ->where('user_id', $user->id)
            ->whereHas('sticker', fn ($query) => $query->where('album_id', $album->id))
            ->max('updated_at');

        return response()->json([
            'owner' => [
                'name' => $user->name,
            ],
            'album' => [
                'id' => $album->id,
                'nombre' => $album->nombre,
                'editorial' => $album->editorial,
                'edicion' => $album->edicion,
                'anio' => $album->anio,
                'descripcion' => $album->descripcion,
                'portada_url' => $album->portada_url,
            ],
            'last_updated_at' => $lastUpdatedAt ? Carbon::parse($lastUpdatedAt)->toIso8601String() : null,
            ...AlbumBoard::build($user, $album),
        ]);
    }
}
