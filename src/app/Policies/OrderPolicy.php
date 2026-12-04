<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

/**
 * Pedidos (RF-CHK-08, RNF-SEG-03). La Fase 8 agrega las acciones del personal.
 */
class OrderPolicy
{
    /**
     * El cliente ve solo sus pedidos; admin/staff los de su restaurante;
     * el repartidor solo los que tiene asignados (RF-REP-05).
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->tenant_id !== $order->tenant_id) {
            return false;
        }

        return match ($user->role) {
            UserRole::Customer => $order->customer_id === $user->id,
            UserRole::Courier => $order->courier_id === $user->id,
            UserRole::Admin, UserRole::Staff => true,
        };
    }

    /**
     * RF-CHK-01: solo un cliente puede hacer pedidos.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Customer;
    }
}
