<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Sticker;
use App\Models\User;
use App\Models\UserSticker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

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
            'edicion' => 'Edicion Completa Demo',
            'anio' => 2026,
            'descripcion' => 'Album Panini cargado con 980 figuritas de prueba, organizado por apertura, sedes, especiales del torneo y grupos para probar el flujo completo de la app.',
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
        $counter = 1;
        $stickers = collect();

        $openingSet = [
            ['Emblema Oficial', 'especial'],
            ['Trofeo Mundial', 'brillante'],
            ['Balon Oficial', 'especial'],
            ['Mascota Oficial', 'normal'],
            ['Poster de Apertura', 'especial'],
            ['Logo Panini 2026', 'normal'],
            ['Ceremonia Inaugural', 'especial'],
            ['Camino al Mundial', 'normal'],
            ['Estrellas del Torneo', 'brillante'],
            ['Legado Panini', 'especial'],
            ['Calendario del Torneo', 'normal'],
            ['Final Soñada', 'brillante'],
        ];

        foreach ($openingSet as [$name, $type]) {
            $stickers->push($album->stickers()->create([
                'codigo' => $this->nextStickerCode($counter),
                'nombre' => $name,
                'categoria' => 'Apertura',
                'tipo' => $type,
            ]));
        }

        $hostCities = [
            'Ciudad de Mexico',
            'Guadalajara',
            'Monterrey',
            'Los Angeles',
            'New York',
            'Miami',
            'Dallas',
            'Houston',
            'Atlanta',
            'Seattle',
            'Toronto',
            'Vancouver',
            'Boston',
            'Philadelphia',
            'San Francisco',
            'Kansas City',
        ];

        foreach ($hostCities as $city) {
            $stickers->push($album->stickers()->create([
                'codigo' => $this->nextStickerCode($counter),
                'nombre' => "Sede $city",
                'categoria' => 'Sedes',
                'tipo' => 'especial',
            ]));
        }

        $specialTournamentSet = [
            'Aficionados del Mundo',
            'Mapa Oficial del Torneo',
            'Paises Anfitriones',
            'Rumbo a la Final',
            'Camisetas Historicas',
            'Estadios Iconicos',
            'Momentos Memorables',
            'Capitanes Legendarios',
            'Goleadores Historicos',
            'Arqueros Inolvidables',
            'Balones del Mundial',
            'Mascotas Historicas',
            'Celebraciones Epicas',
            'Tecnologia VAR',
            'Trofeos del Futuro',
            'Aficion Peruana',
            'Ruta del Campeon',
            'Sorteo Oficial',
            'Fiesta de las Naciones',
            'Jugadores Sub-20',
            'Cracks Sudamericanos',
            'Cracks Europeos',
            'Cracks Africanos',
            'Cracks Asiaticos',
            'Cracks de Concacaf',
            'Cracks de Oceania',
            'Escudos Clasicos',
            'Capitanes del Mundo',
            'Promesas 2026',
            'Once Ideal',
            'Estrellas Panini',
            'Foto de la Final',
            'Leyendas Mexicanas',
            'Leyendas Estadounidenses',
            'Leyendas Canadienses',
            'Ceremonia de Clausura',
            'Reyes del Balon',
            'Maestros del Pase',
            'Murallas del Arco',
            'Gol del Torneo',
        ];

        foreach ($specialTournamentSet as $name) {
            $stickers->push($album->stickers()->create([
                'codigo' => $this->nextStickerCode($counter),
                'nombre' => $name,
                'categoria' => 'Especiales',
                'tipo' => 'especial',
            ]));
        }

        $groups = [
            'Grupo A' => [['MEX', 'Mexico'], ['USA', 'Estados Unidos'], ['CAN', 'Canada'], ['CRC', 'Costa Rica']],
            'Grupo B' => [['ARG', 'Argentina'], ['URU', 'Uruguay'], ['PAR', 'Paraguay'], ['PER', 'Peru']],
            'Grupo C' => [['BRA', 'Brasil'], ['COL', 'Colombia'], ['ECU', 'Ecuador'], ['CHI', 'Chile']],
            'Grupo D' => [['FRA', 'Francia'], ['NED', 'Paises Bajos'], ['SUI', 'Suiza'], ['AUT', 'Austria']],
            'Grupo E' => [['ESP', 'Espana'], ['POR', 'Portugal'], ['CRO', 'Croacia'], ['SRB', 'Serbia']],
            'Grupo F' => [['ENG', 'Inglaterra'], ['BEL', 'Belgica'], ['DEN', 'Dinamarca'], ['SWE', 'Suecia']],
            'Grupo G' => [['GER', 'Alemania'], ['ITA', 'Italia'], ['POL', 'Polonia'], ['UKR', 'Ucrania']],
            'Grupo H' => [['MAR', 'Marruecos'], ['SEN', 'Senegal'], ['NGA', 'Nigeria'], ['EGY', 'Egipto']],
            'Grupo I' => [['JPN', 'Japon'], ['KOR', 'Corea del Sur'], ['AUS', 'Australia'], ['IRN', 'Iran']],
            'Grupo J' => [['CIV', 'Costa de Marfil'], ['CMR', 'Camerun'], ['TUN', 'Tunez'], ['GHA', 'Ghana']],
            'Grupo K' => [['NZL', 'Nueva Zelanda'], ['QAT', 'Qatar'], ['KSA', 'Arabia Saudita'], ['UAE', 'Emiratos Arabes']],
            'Grupo L' => [['ALG', 'Argelia'], ['NOR', 'Noruega'], ['TUR', 'Turquia'], ['GRE', 'Grecia']],
        ];

        foreach ($groups as $group => $teams) {
            foreach ($teams as [$shortCode, $teamName]) {
                $teamSet = [
                    ["$teamName Escudo", 'especial'],
                    ["$teamName Foto Oficial", 'especial'],
                    ["$teamName Crack", 'brillante'],
                    ["$teamName Capitan", 'especial'],
                ];

                for ($player = 1; $player <= 15; $player++) {
                    $teamSet[] = [sprintf('%s Jugador %02d', $teamName, $player), 'normal'];
                }

                foreach ($teamSet as $index => [$name, $type]) {
                    $stickers->push($album->stickers()->create([
                        'codigo' => $this->nextStickerCode($counter),
                        'nombre' => $name,
                        'categoria' => $group,
                        'tipo' => $type,
                        'imagen_url' => null,
                    ]));
                }
            }
        }

        $album->update([
            'total_stickers' => $stickers->count(),
        ]);

        return $stickers->keyBy('codigo');
    }

    private function nextStickerCode(int &$counter): string
    {
        return sprintf('%03d', $counter++);
    }
}
