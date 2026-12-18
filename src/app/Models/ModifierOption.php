<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ClearsMenuCache;
use Database\Factories\ModifierOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Opción de un grupo con su precio adicional (RF-MEN-05, RN-21).
 */
#[Fillable(['tenant_id', 'modifier_group_id', 'name', 'price', 'is_available'])]
class ModifierOption extends Model
{
    /** @use HasFactory<ModifierOptionFactory> */
    use BelongsToTenant, ClearsMenuCache, HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ModifierGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ModifierGroup::class, 'modifier_group_id');
    }
}
