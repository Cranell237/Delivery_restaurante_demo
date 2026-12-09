<?php

namespace App\Http\Middleware;

use App\Tenancy\DatabaseTenantContext;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API (caso práctico U3 T4): la API no tiene sesión ni subdominio, así que el
 * restaurante sale del token. Corre después de auth:sanctum y antes del route
 * model binding, para que {order} ya quede filtrado por el tenant del usuario.
 */
class ResolveApiTenant
{
    public function __construct(private TenantManager $tenancy, private DatabaseTenantContext $database) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenancy->forget();

        $user = $request->user();

        // Sin usuario: ruta pública (login). auth:sanctum ya respondió 401 si hacía falta.
        if ($user === null) {
            return $next($request);
        }

        $tenant = $user->tenant;

        if ($tenant === null || ! $tenant->is_active) {
            return response()->json(['message' => __('El restaurante no está disponible.')], 503);
        }

        if (! $user->is_active) {
            $user->currentAccessToken()?->delete();

            return response()->json(['message' => __('Tu cuenta está desactivada.')], 403);
        }

        $this->tenancy->setTenant($tenant);

        // Igual que en la web: el resto de la petición corre con RLS de PostgreSQL.
        return $this->database->run($tenant, fn () => $next($request));
    }
}
