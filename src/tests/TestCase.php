<?php

namespace Tests;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\View;

abstract class TestCase extends BaseTestCase
{
    /**
     * Host al que se envían las peticiones con URL relativa. null = dominio central.
     */
    protected ?string $testHost = null;

    /**
     * Las siguientes peticiones van al subdominio del restaurante:
     * $this->onTenant($tenant)->get('/login') → http://{slug}.localhost/login
     */
    protected function onTenant(Tenant $tenant): static
    {
        $this->testHost = $tenant->host();

        return $this;
    }

    /**
     * Las siguientes peticiones van al dominio central.
     */
    protected function onCentral(): static
    {
        $this->testHost = null;

        return $this;
    }

    /**
     * actingAs() también fija el subdominio del restaurante del usuario,
     * porque las rutas autenticadas solo existen dentro de un tenant.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($user instanceof User && $user->tenant) {
            $this->onTenant($user->tenant);
        }

        return parent::actingAs($user, $guard);
    }

    /**
     * Fija el restaurante "en contexto" sin pasar por HTTP: para probar
     * acciones y componentes Livewire (Livewire::test no corre ResolveTenant).
     */
    protected function inTenant(Tenant $tenant): static
    {
        app(TenantManager::class)->setTenant($tenant);
        View::share('currentTenant', $tenant);

        return $this->onTenant($tenant);
    }

    /**
     * PNG real de 1×1 px. La imagen Docker no trae GD, que es lo que
     * UploadedFile::fake()->image() usa para dibujar la imagen.
     */
    protected function fakePng(string $name = 'imagen.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    protected function prepareUrlForRequest($uri)
    {
        if ($this->testHost && ! str_starts_with($uri, 'http')) {
            $uri = 'http://'.$this->testHost.'/'.ltrim($uri, '/');
        }

        return parent::prepareUrlForRequest($uri);
    }
}
