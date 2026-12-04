<?php

namespace App\Enums;

/**
 * Tipo de pedido: entrega a domicilio o retiro en el local (RF-CFG-05).
 */
enum OrderType: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => __('Entrega a domicilio'),
            self::Pickup => __('Retiro en local'),
        };
    }
}
