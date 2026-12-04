<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * En el dominio central no hay usuarios que autenticar: se pide el
     * subdominio del restaurante y se redirige a su login.
     */
    public function create(TenantManager $tenancy): View
    {
        return $tenancy->check()
            ? view('auth.login')
            : view('auth.find-restaurant');
    }

    /**
     * Handle an incoming authentication request (solo en un subdominio).
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // RF-AUT-07: cada rol aterriza en su pantalla de inicio.
        return redirect()->intended(route($request->user()->homeRoute()));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
