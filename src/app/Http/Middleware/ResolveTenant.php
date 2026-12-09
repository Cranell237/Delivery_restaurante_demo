<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Tenancy\DatabaseTenantContext;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el restaurante a partir del subdominio (RF-TEN-04).
 *
 * - Host igual a CENTRAL_DOMAIN (o cualquier host que no sea un
 *   subdominio suyo, p. ej. 127.0.0.1): dominio central, sin tenant.
 * - {slug}.CENTRAL_DOMAIN: busca el tenant; 404 si no existe y
 *   página "restaurante no disponible" si está inactivo.
 * - Usuario autenticado de otro tenant (RF-TEN-06): el personal se
 *   redirige a su subdominio; al cliente se le cierra la sesión.
 * - Usuario desactivado (RN-62): se le cierra la sesión.
 *
 * Corre antes de 'auth' y de SubstituteBindings (ver bootstrap/app.php)
 * para que el route model binding ya quede filtrado por tenant.
 */
class ResolveTenant
{
    public function __construct(private TenantManager $tenancy, private DatabaseTenantContext $database) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenancy->forget();
        View::share('currentTenant', null);

        $slug = $this->slugFromHost($request->getHost());

        if ($slug === null) {
            return $next($request);
        }

        $tenant = Tenant::where('slug', $slug)->first();
        abort_if($tenant === null, 404);

        // El usuario de la sesión se lee antes de fijar el tenant (sin el
        // global scope) para poder detectar si pertenece a otro restaurante.
        $user = $request->user();

        $this->tenancy->setTenant($tenant);
        View::share('currentTenant', $tenant);

        if (! $tenant->is_active) {
            return response()->view('tenants.unavailable', ['tenant' => $tenant], 503);
        }

        if ($user && $user->tenant_id !== $tenant->id) {
            if ($user->role !== UserRole::Customer && $user->tenant) {
                return redirect()->away($user->tenant->url($request->getRequestUri()));
            }

            return $this->logout($request);
        }

        if ($user && ! $user->is_active) {
            return $this->logout($request, __('Tu cuenta está desactivada.'));
        }

        // Defensa en profundidad: el resto de la petición corre con RLS de PostgreSQL.
        return $this->database->run($tenant, fn () => $next($request));
    }

    /**
     * Devuelve el slug si el host es {slug}.CENTRAL_DOMAIN; null en otro caso.
     */
    private function slugFromHost(string $host): ?string
    {
        $suffix = '.'.config('app.central_domain');

        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($suffix));

        // Solo un nivel de subdominio: a.b.localhost no es un tenant válido.
        abort_if($slug === '' || str_contains($slug, '.'), 404);

        return $slug;
    }

    private function logout(Request $request, ?string $message = null): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(
            $message ? ['email' => $message] : []
        );
    }
}
