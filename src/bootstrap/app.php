<?php

use App\Http\Middleware\EnsureCentralDomain;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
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

        $middleware->alias([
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
    })->create();
