<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

/**
 * Pedidos (RF-CHK-08, RF-PED-*, RF-REP-*, RNF-SEG-03).
 */
class OrderPolicy
{
    /**
     * El cliente ve solo sus pedidos; admin/staff los de su restaurante;
     * el repartidor solo los que tiene asignados (RF-REP-06).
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

    /**
     * Tablero e historial (RF-PED-01, RF-PED-09).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff);
    }

    /**
     * Columna "Quién" de RN-10. Que la transición exista en el grafo lo
     * revisa TransitionOrder con OrderStatus::canTransitionTo().
     */
    public function transition(User $user, Order $order, OrderStatus $to): bool
    {
        if ($user->tenant_id !== $order->tenant_id) {
            return false;
        }

        $isAdmin = $user->role === UserRole::Admin;
        $isStaff = $user->role === UserRole::Staff;
        $isAssignedCourier = $user->role === UserRole::Courier && $order->courier_id === $user->id;
        $isOwner = $user->role === UserRole::Customer && $order->customer_id === $user->id;

        return match ([$order->status, $to]) {
            [OrderStatus::Pending, OrderStatus::Accepted],
            [OrderStatus::Pending, OrderStatus::Rejected],
            [OrderStatus::Accepted, OrderStatus::Preparing],
            [OrderStatus::Preparing, OrderStatus::Ready] => $isAdmin || $isStaff,

            [OrderStatus::Pending, OrderStatus::Cancelled] => $isOwner || $isAdmin,
            [OrderStatus::Accepted, OrderStatus::Cancelled] => $isAdmin,

            [OrderStatus::Ready, OrderStatus::OnTheWay] => $isAdmin || $isStaff || $isAssignedCourier,
            [OrderStatus::Ready, OrderStatus::Delivered] => $isAdmin || $isStaff,

            [OrderStatus::OnTheWay, OrderStatus::Delivered],
            [OrderStatus::OnTheWay, OrderStatus::Failed] => $isAdmin || $isAssignedCourier,

            default => false,
        };
    }

    public function assignCourier(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id && $user->hasRole(UserRole::Admin, UserRole::Staff);
    }
}
