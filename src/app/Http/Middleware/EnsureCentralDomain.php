<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias 'central': la ruta solo existe en el dominio central de la plataforma.
 */
class EnsureCentralDomain
{
    public function __construct(private TenantManager $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_if($this->tenancy->check(), 404);

        return $next($request);
    }
}
