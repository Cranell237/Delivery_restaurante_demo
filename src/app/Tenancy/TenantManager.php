<?php

namespace App\Tenancy;

use App\Models\Tenant;

/**
 * Contexto del restaurante (tenant) del request en curso (RNF-MAN-03).
 *
 * Se registra como singleton en AppServiceProvider y lo llena el
 * middleware ResolveTenant a partir del subdominio. En consola
 * (seeders, comandos) se fija a mano con setTenant().
 */
class TenantManager
{
    private ?Tenant $tenant = null;

    public function setTenant(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Vuelve al dominio central (sin tenant).
     */
    public function forget(): void
    {
        $this->tenant = null;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }
}
