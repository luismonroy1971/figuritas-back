<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Support\MatchFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function index(Request $request, Album $album): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->albums()->where('albums.id', $album->id)->exists(), 403, 'Debes agregar este album a tu coleccion primero.');

        $matches = MatchFinder::forAlbum($user, $album);

        return response()->json([
            'album' => [
                'id' => $album->id,
                'nombre' => $album->nombre,
            ],
            'data' => $matches,
        ]);
    }
}
