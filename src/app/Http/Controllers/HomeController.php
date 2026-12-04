<?php

namespace App\Http\Controllers;

use App\Tenancy\TenantManager;
use Illuminate\View\View;

/**
 * "/" cambia según el dominio:
 * - dominio central → landing de la plataforma (RF-TEN-01);
 * - subdominio → portada del restaurante (el menú público llega en la Fase 7).
 */
class HomeController extends Controller
{
    public function __invoke(TenantManager $tenancy): View
    {
        return $tenancy->check()
            ? view('tenants.home', ['tenant' => $tenancy->tenant()])
            : view('welcome');
    }
}
