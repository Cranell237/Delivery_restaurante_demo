<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias 'tenant': la ruta solo existe dentro del subdominio de un restaurante.
 */
class EnsureTenantContext
{
    public function __construct(private TenantManager $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->tenancy->check(), 404);

        return $next($request);
    }
}
