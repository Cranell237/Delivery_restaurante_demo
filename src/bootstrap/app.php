<?php

use App\Exceptions\InvalidOrderTransition;
use App\Http\Middleware\EnsureCentralDomain;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolveApiTenant;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // RF-TEN-04: todo request web resuelve primero su restaurante.
        $middleware->web(append: ResolveTenant::class);

        // Debe correr después de la sesión, pero antes de 'auth' y del
        // route model binding, para que todo quede filtrado por tenant.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: ResolveTenant::class,
        );

        // API: el tenant sale del token (después de auth:sanctum) y debe
        // fijarse antes del route model binding, igual que en la web.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveApiTenant::class,
        );

        $middleware->alias([
            'api.tenant' => ResolveApiTenant::class,
            'central' => EnsureCentralDomain::class,
            'tenant' => EnsureTenantContext::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Invitado que entra a una ruta protegida → login de su subdominio.
        // Usuario ya autenticado que abre login/registro → su inicio según rol.
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // RN-10 en la API: una transición imposible es un 422 con el motivo, no un 500.
        $exceptions->render(fn (InvalidOrderTransition $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $e->getMessage()], 422)
            : null);
    })->create();
