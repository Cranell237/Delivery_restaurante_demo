<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterCustomer;
use App\Actions\RegisterRestaurant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Http\Requests\Auth\RegisterRestaurantRequest;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * /register cambia según el dominio (HU-01):
 * - dominio central → registro de restaurante (RF-TEN-02);
 * - subdominio de un restaurante → registro de cliente (RF-AUT-02).
 */
class RegisteredUserController extends Controller
{
    public function __construct(private TenantManager $tenancy) {}

    public function create(): View
    {
        return $this->tenancy->check()
            ? view('auth.register')
            : view('auth.register-restaurant');
    }

    public function store(): RedirectResponse
    {
        // La Form Request se resuelve aquí (y se valida al resolverse)
        // porque cuál corresponde depende del dominio.
        return $this->tenancy->check()
            ? $this->registerCustomer(app(RegisterCustomerRequest::class), app(RegisterCustomer::class))
            : $this->registerRestaurant(app(RegisterRestaurantRequest::class), app(RegisterRestaurant::class));
    }

    private function registerRestaurant(RegisterRestaurantRequest $request, RegisterRestaurant $action): RedirectResponse
    {
        $tenant = $action->handle($request->validated());

        // RF-TEN-03: a iniciar sesión en el subdominio nuevo.
        return redirect()->away($tenant->url('/login?registered=1'));
    }

    private function registerCustomer(RegisterCustomerRequest $request, RegisterCustomer $action): RedirectResponse
    {
        $user = $action->handle($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute());
    }
}
