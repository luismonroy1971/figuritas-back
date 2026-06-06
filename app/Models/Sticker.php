<?php



namespace App\Models;



use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Support\Collection;


class Sticker extends Model

{

    use HasFactory;



    protected $fillable = [

        'album_id',

        'codigo',

        'nombre',

        'categoria',

        'tipo',

        'imagen_url',

    ];



    public function album(): BelongsTo

    {

        return $this->belongsTo(Album::class);

    }



    public function userStates(): HasMany

    {

        return $this->hasMany(UserSticker::class);

    }


    public static function sortCollectionByNaturalCode(Collection $stickers): Collection
    {
        return $stickers
            ->sortBy(fn (Sticker $sticker) => self::naturalCodeKey($sticker->codigo))
            ->values();
    }

    public static function naturalCodeKey(string $code): array
    {
        if (preg_match('/^([A-Za-z]+)(\d+)$/', $code, $matches) === 1) {
            return [strtoupper($matches[1]), (int) $matches[2], $code];
        }

        if (preg_match('/^(\d+)$/', $code, $matches) === 1) {
            return ['', (int) $matches[1], $code];
        }

        return [$code, PHP_INT_MAX, $code];
    }
}

