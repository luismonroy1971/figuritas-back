<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\User;
use App\Support\MatchFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show(Request $request, User $user): JsonResponse
    {
        $payload = $request->validate([
            'album_id' => ['required', 'integer', 'exists:albums,id'],
        ]);

        $album = Album::query()->findOrFail($payload['album_id']);
        $currentUser = $request->user();

        abort_if($currentUser->id === $user->id, 422, 'No puedes solicitar tus propios datos de contacto.');
        abort_unless(
            MatchFinder::hasValidMatchBetween($currentUser, $user, $album),
            403,
            'Los datos de contacto solo se muestran cuando existe un match valido en el mismo album.'
        );

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'celular' => $user->celular,
                'whatsapp_url' => $user->celular ? 'https://wa.me/' . preg_replace('/\D+/', '', $user->celular) : null,
                'email_url' => $user->email ? 'mailto:' . $user->email : null,
            ],
            'privacy_notice' => 'Estos datos se muestran porque ambos coleccionan el mismo album y tienen un match valido.',
        ]);
    }
}
