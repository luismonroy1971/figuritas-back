<?php

namespace App\Support;

use App\Models\Album;
use App\Models\Sticker;
use App\Models\User;
use App\Models\UserSticker;
use Illuminate\Support\Collection;

class MatchFinder
{
    public static function forAlbum(User $user, Album $album): array
    {
        $stickers = Sticker::query()
            ->where('album_id', $album->id)
            ->orderBy('categoria')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'categoria', 'tipo']);

        $allIds = $stickers->pluck('id');
        $stickerMap = $stickers->keyBy('id');

        $myStates = UserSticker::query()
            ->where('user_id', $user->id)
            ->whereIn('sticker_id', $allIds)
            ->get()
            ->keyBy('sticker_id');

        $myOwned = $myStates->filter(fn (UserSticker $state) => $state->tiene)->keys();
        $myRepeated = $myStates->filter(fn (UserSticker $state) => $state->repetidas > 0);
        $myMissing = $allIds->diff($myOwned)->values();

        $candidateIds = $album->users()
            ->where('users.id', '!=', $user->id)
            ->pluck('users.id');

        if ($candidateIds->isEmpty()) {
            return [];
        }

        $candidateStates = UserSticker::query()
            ->whereIn('user_id', $candidateIds)
            ->whereIn('sticker_id', $allIds)
            ->get()
            ->groupBy('user_id');

        $candidates = User::query()
            ->whereIn('id', $candidateIds)
            ->get(['id', 'name']);

        return $candidates
            ->map(function (User $candidate) use ($candidateStates, $allIds, $myMissing, $myRepeated, $stickerMap) {
                $states = $candidateStates->get($candidate->id, collect())->keyBy('sticker_id');
                $owned = $states->filter(fn (UserSticker $state) => $state->tiene)->keys();
                $repeated = $states->filter(fn (UserSticker $state) => $state->repetidas > 0);
                $missing = $allIds->diff($owned)->values();

                $theyOffer = self::formatStickerList($myMissing->intersect($repeated->keys()), $stickerMap, $repeated);
                $iOffer = self::formatStickerList($missing->intersect($myRepeated->keys()), $stickerMap, $myRepeated);

                if ($theyOffer->isEmpty() && $iOffer->isEmpty()) {
                    return null;
                }

                return [
                    'user' => [
                        'id' => $candidate->id,
                        'name' => $candidate->name,
                    ],
                    'they_offer' => $theyOffer->values()->all(),
                    'i_offer' => $iOffer->values()->all(),
                    'score' => $theyOffer->count() + $iOffer->count(),
                    'summary' => sprintf(
                        '%s tiene %d figuritas que te faltan y necesita %d que tu tienes repetidas.',
                        $candidate->name,
                        $theyOffer->count(),
                        $iOffer->count()
                    ),
                ];
            })
            ->filter()
            ->sortByDesc(fn (array $match) => [$match['score'], count($match['they_offer']), count($match['i_offer'])])
            ->values()
            ->all();
    }

    public static function hasValidMatchBetween(User $user, User $target, Album $album): bool
    {
        $matches = self::forAlbum($user, $album);

        return collect($matches)->contains(fn (array $match) => (int) $match['user']['id'] === (int) $target->id);
    }

    private static function formatStickerList(Collection $ids, Collection $stickerMap, Collection $stateMap): Collection
    {
        return $ids->map(function ($id) use ($stickerMap, $stateMap) {
            $sticker = $stickerMap->get($id);
            $state = $stateMap->get($id);

            if (! $sticker) {
                return null;
            }

            return [
                'id' => $sticker->id,
                'codigo' => $sticker->codigo,
                'nombre' => $sticker->nombre,
                'categoria' => $sticker->categoria,
                'tipo' => $sticker->tipo,
                'repetidas' => $state?->repetidas ?? 0,
            ];
        })->filter();
    }
}
