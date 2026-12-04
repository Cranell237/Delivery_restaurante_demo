<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dirección guardada de un cliente (RF-CLI-04).
 */
#[Fillable(['tenant_id', 'user_id', 'delivery_zone_id', 'label', 'street', 'number', 'reference'])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DeliveryZone, $this>
     */
    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /**
     * Texto de una línea, para el snapshot del pedido: "Av. Principal 123 (Casa azul)".
     */
    public function fullAddress(): string
    {
        return trim($this->street.' '.$this->number)
            .($this->reference ? " ({$this->reference})" : '');
    }
}
