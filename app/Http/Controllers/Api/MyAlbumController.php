<?php



namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Support\AlbumBoard;
use App\Models\Sticker;
use App\Models\UserSticker;
use App\Support\AlbumProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            ...AlbumBoard::build($user, $album),
        ]);
    }

    public function importCsv(Request $request, Album $album): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->albums()->where('albums.id', $album->id)->exists(),
            403,
            'Debes agregar este album a tu coleccion primero.'
        );

        $payload = $request->validate([
            'archivo' => ['required', 'file', 'mimetypes:text/plain,text/csv,text/tsv,application/csv,application/vnd.ms-excel'],
            'limpiar_antes' => ['nullable', 'boolean'],
            'clear_before' => ['nullable', 'boolean'],
        ], [
            'archivo.required' => 'Debes seleccionar un archivo CSV.',
            'archivo.file' => 'El archivo enviado no es valido.',
        ]);

        $file = $payload['archivo'];
        $clearBefore = (bool) ($payload['limpiar_antes'] ?? $payload['clear_before'] ?? false);
        $handle = fopen($file->getRealPath(), 'r');

        abort_if($handle === false, 422, 'No se pudo leer el archivo CSV.');

        $delimiter = $this->detectDelimiter((string) file($file->getRealPath())[0] ?? '');
        $headers = null;
        $rowNumber = 0;
        $imported = 0;
        $cleared = 0;
        $skipped = 0;
        $notFoundCodes = [];

        $stickersByCode = Sticker::query()
            ->where('album_id', $album->id)
            ->get()
            ->keyBy(fn (Sticker $sticker) => mb_strtolower(trim($sticker->codigo)));

        DB::transaction(function () use (
            $handle,
            $user,
            $delimiter,
            &$headers,
            &$rowNumber,
            &$imported,
            &$cleared,
            &$skipped,
            &$notFoundCodes,
            $stickersByCode,
            $clearBefore
        ) {
            if ($clearBefore) {
                $deleted = UserSticker::query()
                    ->where('user_id', $user->id)
                    ->whereIn('sticker_id', $stickersByCode->pluck('id')->all())
                    ->delete();

                $cleared += $deleted;
            }

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowNumber++;
                $row = array_map(
                    static fn ($value) => is_string($value) ? trim($value) : $value,
                    $row
                );

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                if ($rowNumber === 1 && $this->looksLikeHeader($row)) {
                    $headers = $row;
                    continue;
                }

                $parsed = $this->parseImportRow($row, $headers);

                if ($parsed === null) {
                    $skipped++;
                    continue;
                }

                $sticker = $stickersByCode->get(mb_strtolower($parsed['codigo']));

                if (! $sticker) {
                    $notFoundCodes[] = $parsed['codigo'];
                    continue;
                }

                $state = UserSticker::query()->firstOrNew([
                    'user_id' => $user->id,
                    'sticker_id' => $sticker->id,
                ]);

                if (! $parsed['tiene'] && $parsed['repetidas'] === 0) {
                    if ($state->exists) {
                        $state->delete();
                        $cleared++;
                    }

                    continue;
                }

                $state->fill([
                    'tiene' => $parsed['tiene'],
                    'repetidas' => $parsed['repetidas'],
                ])->save();

                $imported++;
            }
        });

        fclose($handle);

        return response()->json([
            'message' => 'Importacion CSV completada correctamente.',
            'summary' => [
                'imported' => $imported,
                'cleared' => $cleared,
                'skipped' => $skipped,
                'not_found_codes' => array_values(array_unique($notFoundCodes)),
            ],
            'progress' => AlbumProgress::forUserAlbum($user, $album),
        ]);
    }

    private function detectDelimiter(string $line): string
    {
        return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
    }

    private function isEmptyRow(array $row): bool
    {
        return collect($row)->every(
            static fn ($value) => $value === null || $value === ''
        );
    }

    private function looksLikeHeader(array $row): bool
    {
        $normalized = array_map(
            fn ($value) => $this->normalizeHeader((string) $value),
            $row
        );

        return in_array('codigo', $normalized, true);
    }

    private function parseImportRow(array $row, ?array $headers): ?array
    {
        if ($headers) {
            $mapped = [];

            foreach ($headers as $index => $header) {
                $mapped[$this->normalizeHeader((string) $header)] = $row[$index] ?? null;
            }

            $codigo = trim((string) ($mapped['codigo'] ?? ''));
            if ($codigo === '') {
                return null;
            }

            $tieneValue = $mapped['tiene'] ?? null;
            $repetidasValue = $mapped['repetidas'] ?? null;

            if ($this->isBlankValue($tieneValue) && $this->isBlankValue($repetidasValue)) {
                return null;
            }

            $tiene = $this->parseBoolean($tieneValue, false);
            $repetidas = $this->parseInteger($repetidasValue, 0);
        } else {
            $codigo = trim((string) ($row[0] ?? ''));
            if ($codigo === '') {
                return null;
            }

            if (! array_key_exists(1, $row)) {
                $tiene = true;
                $repetidas = 0;
            } elseif (! array_key_exists(2, $row)) {
                if (is_numeric($row[1])) {
                    $tiene = true;
                    $repetidas = $this->parseInteger($row[1], 0);
                } else {
                    $tiene = $this->parseBoolean($row[1], true);
                    $repetidas = 0;
                }
            } else {
                if ($this->isBlankValue($row[1] ?? null) && $this->isBlankValue($row[2] ?? null)) {
                    return null;
                }

                $tiene = $this->parseBoolean($row[1], false);
                $repetidas = $this->parseInteger($row[2], 0);
            }
        }

        if ($repetidas > 0) {
            $tiene = true;
        }

        if (! $tiene) {
            $repetidas = 0;
        }

        return [
            'codigo' => $codigo,
            'tiene' => $tiene,
            'repetidas' => $repetidas,
        ];
    }

    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return match ($value) {
            'codigo', 'código', 'code' => 'codigo',
            'tiene', 'owned', 'have' => 'tiene',
            'repetidas', 'duplicadas', 'duplicates', 'repeated' => 'repetidas',
            default => $value,
        };
    }

    private function parseBoolean(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $normalized = mb_strtolower(trim((string) $value));

        return match ($normalized) {
            '1', 'true', 'si', 'sí', 's', 'x', 'yes' => true,
            '0', 'false', 'no', 'n' => false,
            default => $default,
        };
    }

    private function parseInteger(mixed $value, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return max((int) $value, 0);
    }

    private function isBlankValue(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
}

