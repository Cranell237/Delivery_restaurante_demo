<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aislamiento por tenant (RF-TEN-05, RNF-SEG-01):
 * - global scope: toda consulta se filtra por el tenant del contexto;
 * - al crear, asigna tenant_id automáticamente si no viene;
 * - relación tenant().
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            if ($id = app(TenantManager::class)->id()) {
                $query->where($query->getModel()->qualifyColumn('tenant_id'), $id);
            }
        });

        static::creating(function (Model $model): void {
            if (! $model->tenant_id && ($id = app(TenantManager::class)->id())) {
                $model->tenant_id = $id;
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
