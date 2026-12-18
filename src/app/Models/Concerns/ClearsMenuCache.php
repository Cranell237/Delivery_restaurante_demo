<?php

namespace App\Models\Concerns;

use App\Menu\MenuCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Guardar o borrar este modelo invalida el menú en caché de su restaurante.
 * Los cambios hechos con el query builder (stock) llaman a MenuCache::forget() a mano.
 */
trait ClearsMenuCache
{
    protected static function bootClearsMenuCache(): void
    {
        static::saved(fn (Model $model) => MenuCache::forget($model->tenant_id));
        static::deleted(fn (Model $model) => MenuCache::forget($model->tenant_id));
    }
}
