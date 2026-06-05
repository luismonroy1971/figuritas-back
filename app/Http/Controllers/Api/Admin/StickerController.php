<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Sticker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StickerController extends Controller
{
    public function index(Album $album): JsonResponse
    {
        return response()->json([
            'data' => $album->stickers()->orderBy('categoria')->orderBy('codigo')->get(),
        ]);
    }

    public function store(Request $request, Album $album): JsonResponse
    {
        $sticker = $album->stickers()->create($this->validated($request, $album));
        $this->syncAlbumTotal($album);

        return response()->json([
            'message' => 'Figurita creada correctamente.',
            'data' => $sticker,
        ], 201);
    }

    public function update(Request $request, Album $album, Sticker $sticker): JsonResponse
    {
        abort_unless($sticker->album_id === $album->id, 404);

        $sticker->update($this->validated($request, $album, $sticker->id));
        $this->syncAlbumTotal($album);

        return response()->json([
            'message' => 'Figurita actualizada correctamente.',
            'data' => $sticker->fresh(),
        ]);
    }

    public function destroy(Album $album, Sticker $sticker): JsonResponse
    {
        abort_unless($sticker->album_id === $album->id, 404);

        $sticker->delete();
        $this->syncAlbumTotal($album);

        return response()->json([
            'message' => 'Figurita eliminada correctamente.',
        ]);
    }

    public function bulkGenerate(Request $request, Album $album): JsonResponse
    {
        $payload = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'prefijo' => ['nullable', 'string', 'max:10'],
            'categoria' => ['nullable', 'string', 'max:120'],
            'tipo' => ['nullable', Rule::in(['normal', 'especial', 'brillante'])],
        ]);

        $prefix = $payload['prefijo'] ?? '';
        $category = $payload['categoria'] ?? 'General';
        $type = $payload['tipo'] ?? 'normal';

        $existingCodes = $album->stickers()->pluck('codigo')->all();
        $rows = [];

        for ($i = 1; $i <= $payload['cantidad']; $i++) {
            $code = $prefix . $i;

            if (in_array($code, $existingCodes, true)) {
                continue;
            }

            $rows[] = [
                'album_id' => $album->id,
                'codigo' => $code,
                'nombre' => null,
                'categoria' => $category,
                'tipo' => $type,
                'imagen_url' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rows !== []) {
            Sticker::query()->insert($rows);
        }

        $this->syncAlbumTotal($album);

        return response()->json([
            'message' => 'Generacion masiva completada.',
            'created' => count($rows),
            'total_stickers' => $album->fresh()->total_stickers,
        ]);
    }

    private function validated(Request $request, Album $album, ?int $stickerId = null): array
    {
        return $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('stickers', 'codigo')
                    ->ignore($stickerId)
                    ->where(fn ($query) => $query->where('album_id', $album->id)),
            ],
            'nombre' => ['nullable', 'string', 'max:150'],
            'categoria' => ['nullable', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(['normal', 'especial', 'brillante'])],
            'imagen_url' => ['nullable', 'url'],
        ]);
    }

    private function syncAlbumTotal(Album $album): void
    {
        $album->update([
            'total_stickers' => $album->stickers()->count(),
        ]);
    }
}
