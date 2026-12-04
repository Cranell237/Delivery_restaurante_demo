<?php

namespace App\Enums;

/**
 * Estado del pago (RN-30…RN-33).
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pendiente'),
            self::Paid => __('Pagado'),
            self::Failed => __('Fallido'),
            self::Refunded => __('Reembolsado'),
        };
    }

    /**
     * Tono de x-badge.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Refunded => 'info',
        };
    }
}
