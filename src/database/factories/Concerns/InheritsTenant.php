<?php

namespace Database\Factories\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Mantiene coherente el tenant en las factories: un hijo (producto, línea…)
 * toma el tenant_id de su padre (categoría, pedido…). Así
 * Product::factory()->for($category) nunca queda en otro restaurante.
 */
trait InheritsTenant
{
    /**
     * tenant_id de un registro padre, sin el global scope del contexto.
     *
     * @param  class-string<Model>  $model
     */
    protected function tenantOf(string $model, mixed $id): ?int
    {
        return $id ? $model::withoutGlobalScopes()->whereKey($id)->value('tenant_id') : null;
    }

    /**
     * Al construir el modelo, copia el tenant_id del padre indicado.
     *
     * @param  class-string<Model>  $model
     */
    protected function inheritTenantFrom(string $model, string $foreignKey): static
    {
        return $this->afterMaking(function (Model $child) use ($model, $foreignKey) {
            if ($tenantId = $this->tenantOf($model, $child->{$foreignKey})) {
                $child->tenant_id = $tenantId;
            }
        });
    }
}
