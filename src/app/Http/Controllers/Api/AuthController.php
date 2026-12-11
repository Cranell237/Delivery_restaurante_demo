<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Autenticación sin estado con tokens de Sanctum (caso práctico U3 T4).
 */
#[Group('Autenticación', 'Obtener, consultar y revocar el token Bearer.', weight: 1)]
class AuthController extends Controller
{
    /**
     * Iniciar sesión (obtener token).
     *
     * Envía el `restaurant` (slug del subdominio, p. ej. `pizzeria`), `email` y `password`.
     * Devuelve un token Bearer ligado al usuario y, por tanto, a su restaurante.
     * Credenciales incorrectas → 422 (mismo mensaje, no revela qué cuentas existen).
     * Máximo 6 intentos por minuto.
     */
    public function login(LoginRequest $request, TenantManager $tenancy): JsonResponse
    {
        $tenant = Tenant::where('slug', $request->validated('restaurant'))->where('is_active', true)->first();

        $user = null;
        if ($tenant) {
            $tenancy->setTenant($tenant);
            $user = User::where('email', $request->validated('email'))->first();
        }

        // Mismo mensaje para restaurante, email o contraseña incorrectos:
        // no revela qué cuentas existen.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('Tu cuenta está desactivada.')]);
        }

        $token = $user->createToken($request->validated('device_name') ?: 'api');

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Cerrar sesión.
     *
     * Revoca solo el token con el que se hace la llamada; otros dispositivos siguen activos.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Sesión cerrada.')]);
    }

    /**
     * Usuario actual.
     *
     * Datos del usuario dueño del token, su rol y su restaurante.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
