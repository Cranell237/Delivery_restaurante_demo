<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Row Level Security (caso práctico U3 T4): segunda barrera del aislamiento,
 * debajo del global scope de BelongsToTenant.
 *
 * Mientras se atiende la petición de un restaurante, la conexión pasa al rol
 * sin privilegios config('delivery.rls.role') y fija app.current_tenant; las
 * políticas de PostgreSQL rechazan cualquier fila de otro tenant aunque una
 * consulta olvide el filtro (p. ej. withoutGlobalScopes() o SQL crudo).
 */
class DatabaseTenantContext
{
    private bool $active = false;

    /**
     * Ejecuta $callback con el contexto del tenant y lo quita al terminar,
     * también si hay una excepción.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(Tenant $tenant, Closure $callback): mixed
    {
        $this->apply($tenant);

        try {
            return $callback();
        } finally {
            $this->clear();
        }
    }

    public function apply(Tenant $tenant): void
    {
        if (! $this->enabled()) {
            return;
        }

        DB::select('select set_config(?, ?, false)', [config('delivery.rls.setting'), (string) $tenant->getKey()]);
        DB::statement('SET ROLE '.$this->role());
        $this->active = true;
    }

    public function clear(): void
    {
        if (! $this->active) {
            return;
        }

        DB::statement('RESET ROLE');
        DB::select('select set_config(?, ?, false)', [config('delivery.rls.setting'), '']);
        $this->active = false;
    }

    public function active(): bool
    {
        return $this->active;
    }

    private function enabled(): bool
    {
        return config('delivery.rls.enabled') && DB::getDriverName() === 'pgsql';
    }

    /**
     * Va concatenado en SQL (SET ROLE no admite parámetros): solo un identificador simple.
     */
    private function role(): string
    {
        $role = (string) config('delivery.rls.role');

        abort_unless(preg_match('/^[a-z_][a-z0-9_]*$/', $role) === 1, 500, 'Rol RLS inválido.');

        return $role;
    }
}
