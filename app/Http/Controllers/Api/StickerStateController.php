<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sticker;
use App\Models\UserSticker;
use App\Support\AlbumProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StickerStateController extends Controller
{
    public function update(Request $request, Sticker $sticker): JsonResponse
    {
        $payload = $request->validate([
            'tiene' => ['nullable', 'boolean'],
            'repetidas' => ['nullable', 'integer', 'min:0'],
        ]);

        abort_if(empty($payload), 422, 'Debes enviar al menos un campo para actualizar.');

        $user = $request->user();
        $album = $sticker->album;

        abort_unless($user->albums()->where('albums.id', $album->id)->exists(), 403, 'Debes agregar este album a tu coleccion primero.');

        $state = UserSticker::query()->firstOrNew([
            'user_id' => $user->id,
            'sticker_id' => $sticker->id,
        ]);

        $tiene = $payload['tiene'] ?? $state->tiene ?? false;
        $repetidas = $payload['repetidas'] ?? $state->repetidas ?? 0;

        if ($repetidas > 0) {
            $tiene = true;
        }

        if (! $tiene) {
            $repetidas = 0;
        }

        $state->fill([
            'tiene' => $tiene,
            'repetidas' => $repetidas,
        ])->save();

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'state' => [
                'sticker_id' => $sticker->id,
                'tiene' => (bool) $state->tiene,
                'repetidas' => (int) $state->repetidas,
                'status' => $state->repetidas > 0 ? 'repeated' : ($state->tiene ? 'owned' : 'missing'),
            ],
            'progress' => AlbumProgress::forUserAlbum($user, $album),
        ]);
    }
}
