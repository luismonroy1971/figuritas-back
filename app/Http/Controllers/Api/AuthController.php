<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $payload = $request->all();
        $payload['celular'] = $this->normalizePhone($payload['celular'] ?? null);

        $validator = Validator::make($payload, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'celular' => ['nullable', 'regex:/^\+?\d{9,15}$/', Rule::unique('users', 'celular')],
            'password' => ['required', 'confirmed', 'min:8'],
        ], [
            'celular.regex' => 'El celular debe contener solo numeros y puede incluir el prefijo +51.',
        ]);

        $validator->after(function ($validator) use ($payload) {
            if (blank($payload['email'] ?? null) && blank($payload['celular'] ?? null)) {
                $validator->errors()->add('contacto', 'Debes ingresar al menos un dato de contacto (correo o celular).');
            }
        });

        $validator->validate();

        $user = User::query()->create([
            'name' => $payload['name'],
            'email' => $payload['email'] ?? null,
            'celular' => $payload['celular'] ?? null,
            'rol' => 'usuario',
            'password' => $payload['password'],
        ]);

        $token = $user->createToken('frontend')->plainTextToken;

        return response()->json([
            'message' => 'Cuenta creada correctamente.',
            'token' => $token,
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($credentials['identifier']);
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'celular';
        $value = $field === 'celular' ? $this->normalizePhone($identifier) : mb_strtolower($identifier);

        $user = User::query()->where($field, $value)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Las credenciales ingresadas no son validas.'],
            ]);
        }

        $token = $user->createToken('frontend')->plainTextToken;

        return response()->json([
            'message' => 'Sesion iniciada correctamente.',
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $payload = $request->all();
        $payload['celular'] = $this->normalizePhone($payload['celular'] ?? null);

        $validator = Validator::make($payload, [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'celular' => [
                'nullable',
                'regex:/^\+?\d{9,15}$/',
                Rule::unique('users', 'celular')->ignore($user->id),
            ],
        ], [
            'celular.regex' => 'El celular debe contener solo numeros y puede incluir el prefijo +51.',
        ]);

        $validator->after(function ($validator) use ($payload) {
            if (blank($payload['email'] ?? null) && blank($payload['celular'] ?? null)) {
                $validator->errors()->add('contacto', 'Debes ingresar al menos un dato de contacto (correo o celular).');
            }
        });

        $validator->validate();

        $user->forceFill([
            'name' => $payload['name'],
            'email' => $payload['email'] ?? null,
            'celular' => $payload['celular'] ?? null,
        ])->save();

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = $request->user();

        if (! Hash::check($payload['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['La clave actual no es valida.'],
            ]);
        }

        $user->forceFill([
            'password' => $payload['password'],
        ])->save();

        return response()->json([
            'message' => 'Clave actualizada correctamente.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesion cerrada correctamente.',
        ]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'celular' => $user->celular,
            'rol' => $user->rol,
        ];
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $normalized = preg_replace('/[^\d+]/', '', trim($phone));

        if ($normalized && ! str_starts_with($normalized, '+')) {
            $normalized = '+' . $normalized;
        }

        return $normalized;
    }
}
