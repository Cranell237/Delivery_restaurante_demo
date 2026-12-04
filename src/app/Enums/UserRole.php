<?php

namespace App\Enums;

/**
 * Roles de usuario dentro de un restaurante (RF-AUT-04, RN-60).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Courier = 'courier';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrador'),
            self::Staff => __('Operador'),
            self::Courier => __('Repartidor'),
            self::Customer => __('Cliente'),
        };
    }

    /**
     * Personal del restaurante (todo rol que no sea cliente).
     */
    public function isPersonnel(): bool
    {
        return $this !== self::Customer;
    }

    /**
     * Ruta a la que se redirige después del login (RF-AUT-07).
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin, self::Staff => 'orders.board',
            self::Courier => 'deliveries.index',
            self::Customer => 'home',
        };
    }
}
