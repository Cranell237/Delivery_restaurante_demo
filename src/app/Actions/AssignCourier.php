<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\UserRole;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * RF-REP-01: asignar un repartidor activo a un pedido de entrega.
 * Se puede asignar desde que se acepta hasta que está listo (antes de salir),
 * y cambiar de repartidor mientras no esté en camino.
 */
class AssignCourier
{
    public const ASSIGNABLE = [OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready];

    public function handle(Order $order, User $courier, User $by): Order
    {
        Gate::forUser($by)->authorize('assignCourier', $order);

        return DB::transaction(function () use ($order, $courier) {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->type !== OrderType::Delivery || ! in_array($locked->status, self::ASSIGNABLE, true)) {
                throw InvalidOrderTransition::because(__('Solo se asigna repartidor a pedidos de entrega aceptados que aún no salieron.'));
            }

            if ($courier->role !== UserRole::Courier || ! $courier->is_active || $courier->tenant_id !== $locked->tenant_id) {
                throw InvalidOrderTransition::because(__('Elige un repartidor activo de este restaurante.'));
            }

            $locked->courier_id = $courier->id;
            $locked->save();

            return $locked;
        });
    }
}
