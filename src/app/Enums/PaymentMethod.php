<?php

namespace App\Enums;

/**
 * Métodos de pago (RF-CFG-07). La tarjeta es simulada (SUP-04).
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Efectivo'),
            self::Card => __('Tarjeta'),
        };
    }
}
