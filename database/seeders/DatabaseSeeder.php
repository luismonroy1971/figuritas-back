<?php



namespace Database\Seeders;



use App\Models\Album;

use App\Models\Sticker;

use App\Models\User;

use App\Models\UserSticker;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use Illuminate\Database\Seeder;

use Illuminate\Support\Collection;
use RuntimeException;


class DatabaseSeeder extends Seeder

{

    use WithoutModelEvents;



    public function run(): void

    {

        UserSticker::query()->delete();

        Sticker::query()->delete();

        Album::query()->delete();

        User::query()->delete();



        $admin = User::query()->create([

            'name' => 'Admin FiguTrack',

            'email' => 'admin@figutrack.local',

            'celular' => '+51900000001',

            'rol' => 'admin',

            'password' => 'Admin12345',

        ]);



        $demoUser = User::query()->create([

            'name' => 'Diego Colecciona',

            'email' => 'diego@figutrack.local',

            'celular' => '+51911111111',

            'rol' => 'usuario',

            'password' => 'Demo12345',

        ]);



        $carlos = User::query()->create([

            'name' => 'Carlos Match',

            'email' => 'carlos@figutrack.local',

            'celular' => '+51922222222',

            'rol' => 'usuario',

            'password' => 'Demo12345',

        ]);



        $lucia = User::query()->create([

            'name' => 'Lucia Intercambio',

            'email' => 'lucia@figutrack.local',

            'celular' => '+51933333333',

            'rol' => 'usuario',

            'password' => 'Demo12345',

        ]);



        $album = Album::query()->create([
            'nombre' => 'Panini Mundial 2026',
            'editorial' => 'Panini',
            'edicion' => 'International Edition',
            'anio' => 2026,
            'descripcion' => 'Album Panini basado en checklist publico 2026 con 980 figuritas y codigos estilo oficial.',
            'portada_url' => 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=800&q=80',
            'activo' => true,
        ]);


        $secondaryAlbum = Album::query()->create([

            'nombre' => 'Leyendas del Futbol Peruano',

            'editorial' => 'FiguTrack Studio',

            'edicion' => 'Coleccion Retro',

            'anio' => 2025,

            'descripcion' => 'Segundo album para poblar el catalogo de prueba.',

            'portada_url' => 'https://images.unsplash.com/photo-1522778119026-d647f0596c20?auto=format&fit=crop&w=800&q=80',

            'activo' => true,

        ]);



        $stickers = $this->seedPaniniWorldCupStickers($album);


        collect([

            ['R1', 'Teofilo Cubillas'],

            ['R2', 'Hector Chumpitaz'],

            ['R3', 'Cesar Cueto'],

            ['R4', 'Claudio Pizarro'],

            ['R5', 'Paolo Guerrero'],

            ['R6', 'Nolberto Solano'],

        ])->each(fn (array $item) => $secondaryAlbum->stickers()->create([

            'codigo' => $item[0],

            'nombre' => $item[1],

            'categoria' => 'Leyendas',

            'tipo' => 'especial',

        ]));



        $album->update(['total_stickers' => $album->stickers()->count()]);

        $secondaryAlbum->update(['total_stickers' => $secondaryAlbum->stickers()->count()]);



        foreach ([$demoUser, $carlos, $lucia] as $collector) {

            $collector->albums()->attach($album->id, ['fecha_inicio' => now()->toDateString()]);

        }



        $demoUser->albums()->attach($secondaryAlbum->id, ['fecha_inicio' => now()->toDateString()]);



        $paniniSlice = $stickers->values();

        $this->setState($demoUser, $paniniSlice[0], true, 0);
        $this->setState($demoUser, $paniniSlice[1], true, 0);
        $this->setState($demoUser, $paniniSlice[2], true, 1);
        $this->setState($demoUser, $paniniSlice[3], true, 0);
        $this->setState($demoUser, $paniniSlice[4], true, 0);
        $this->setState($demoUser, $paniniSlice[5], true, 2);
        $this->setState($demoUser, $paniniSlice[6], true, 0);
        $this->setState($demoUser, $paniniSlice[7], true, 0);
        $this->setState($demoUser, $paniniSlice[8], true, 1);
        $this->setState($demoUser, $paniniSlice[9], true, 0);
        $this->setState($demoUser, $paniniSlice[10], true, 0);
        $this->setState($demoUser, $paniniSlice[11], true, 0);

        $this->setState($carlos, $paniniSlice[12], true, 1);
        $this->setState($carlos, $paniniSlice[13], true, 0);
        $this->setState($carlos, $paniniSlice[14], true, 2);
        $this->setState($carlos, $paniniSlice[15], true, 0);
        $this->setState($carlos, $paniniSlice[24], true, 0);
        $this->setState($carlos, $paniniSlice[25], true, 1);
        $this->setState($carlos, $paniniSlice[40], true, 0);
        $this->setState($carlos, $paniniSlice[41], true, 1);

        $this->setState($lucia, $paniniSlice[9], true, 0);
        $this->setState($lucia, $paniniSlice[10], true, 0);
        $this->setState($lucia, $paniniSlice[16], true, 1);
        $this->setState($lucia, $paniniSlice[17], true, 0);
        $this->setState($lucia, $paniniSlice[18], true, 0);
        $this->setState($lucia, $paniniSlice[26], true, 1);
        $this->setState($lucia, $paniniSlice[42], true, 0);
        $this->setState($lucia, $paniniSlice[43], true, 1);


        $secondaryAlbum->stickers->take(3)->each(fn (Sticker $sticker) => $this->setState($demoUser, $sticker, true, 0));

    }



    private function setState(User $user, Sticker $sticker, bool $tiene, int $repetidas): void

    {

        UserSticker::query()->create([

            'user_id' => $user->id,

            'sticker_id' => $sticker->id,

            'tiene' => $tiene,

            'repetidas' => $tiene ? $repetidas : 0,

        ]);

    }


    private function seedPaniniWorldCupStickers(Album $album): Collection
    {
        $stickers = collect();
        foreach ($this->panini2026Checklist() as [$code, $rawName]) {
            $stickers->push($album->stickers()->create([
                'codigo' => $code,
                'nombre' => $this->normalizeChecklistName($rawName),
                'categoria' => $this->categoryForPanini2026Code($code),
                'tipo' => str_contains($rawName, 'FOIL') ? 'brillante' : 'normal',
                'imagen_url' => null,
            ]));
        }

        $album->update([
            'total_stickers' => $stickers->count(),
        ]);

        return $stickers->keyBy('codigo');
    }

    private function panini2026Checklist(): array
    {
        $path = __DIR__ . '/data/panini-2026-checklist.txt';

        if (! file_exists($path)) {
            throw new RuntimeException('No se encontro el checklist de Panini 2026.');
        }

        $rows = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return array_map(function (string $row): array {
            [$code, $name] = explode('|', $row, 2);

            return [$code, $name];
        }, $rows);
    }

    private function categoryForPanini2026Code(string $code): string
    {
        if ($code === '00') {
            return 'We Are Panini';
        }

        if (str_starts_with($code, 'FWC')) {
            $number = (int) substr($code, 3);

            return match (true) {
                $number <= 5 => 'FIFA World Cup 2026',
                $number <= 8 => 'Host Countries & Cities',
                default => 'World Cup History',
            };
        }

        $teamCode = preg_replace('/\d+$/', '', $code);

        return $this->panini2026GroupMap()[$teamCode] ?? 'Selecciones';
    }

    private function panini2026GroupMap(): array
    {
        return [
            'MEX' => 'Grupo A',
            'RSA' => 'Grupo A',
            'KOR' => 'Grupo A',
            'CZE' => 'Grupo A',
            'CAN' => 'Grupo B',
            'BIH' => 'Grupo B',
            'QAT' => 'Grupo B',
            'SUI' => 'Grupo B',
            'BRA' => 'Grupo C',
            'MAR' => 'Grupo C',
            'HAI' => 'Grupo C',
            'SCO' => 'Grupo C',
            'USA' => 'Grupo D',
            'PAR' => 'Grupo D',
            'AUS' => 'Grupo D',
            'TUR' => 'Grupo D',
            'GER' => 'Grupo E',
            'CUW' => 'Grupo E',
            'CIV' => 'Grupo E',
            'ECU' => 'Grupo E',
            'NED' => 'Grupo F',
            'JPN' => 'Grupo F',
            'SWE' => 'Grupo F',
            'TUN' => 'Grupo F',
            'BEL' => 'Grupo G',
            'EGY' => 'Grupo G',
            'IRN' => 'Grupo G',
            'NZL' => 'Grupo G',
            'ESP' => 'Grupo H',
            'CPV' => 'Grupo H',
            'KSA' => 'Grupo H',
            'URU' => 'Grupo H',
            'FRA' => 'Grupo I',
            'SEN' => 'Grupo I',
            'IRQ' => 'Grupo I',
            'NOR' => 'Grupo I',
            'ARG' => 'Grupo J',
            'ALG' => 'Grupo J',
            'AUT' => 'Grupo J',
            'JOR' => 'Grupo J',
            'POR' => 'Grupo K',
            'COD' => 'Grupo K',
            'UZB' => 'Grupo K',
            'COL' => 'Grupo K',
            'ENG' => 'Grupo L',
            'CRO' => 'Grupo L',
            'GHA' => 'Grupo L',
            'PAN' => 'Grupo L',
        ];
    }

    private function normalizeChecklistName(string $name): string
    {
        return trim(str_replace(' FOIL', '', $name));
    }
}

