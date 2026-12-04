<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago del pedido (RN-30…RN-33). Nunca se guarda el número completo de la tarjeta.
 */
#[Fillable(['tenant_id', 'order_id', 'method', 'status', 'amount', 'cash_tendered', 'card_last4', 'reference', 'paid_at'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToTenant, HasFactory;

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'cash_tendered' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * RN-28: vuelto para el repartidor (solo informativo).
     */
    public function change(): ?string
    {
        if ($this->method !== PaymentMethod::Cash || $this->cash_tendered === null) {
            return null;
        }

        return bcsub($this->cash_tendered, $this->amount, 2);
    }
}
