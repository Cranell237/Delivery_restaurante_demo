<?php

namespace App\Http\Controllers;

use App\Tenancy\TenantManager;
use Illuminate\View\View;

/**
 * "/" cambia según el dominio:
 * - dominio central → landing de la plataforma (RF-TEN-01);
 * - subdominio → menú público del restaurante (RF-CAT-01).
 */
class HomeController extends Controller
{
    public function __invoke(TenantManager $tenancy): View
    {
        return $tenancy->check()
            ? app(StorefrontController::class)->menu()
            : view('welcome');
    }
}
