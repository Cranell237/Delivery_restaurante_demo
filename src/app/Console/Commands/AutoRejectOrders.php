<?php

namespace App\Console\Commands;

use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Tenancy\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * RF-AUTO-01 / RN-42 / HU-08: rechaza los pedidos que siguen "pendiente"
 * más de delivery.orders.auto_reject_minutes. Lo corre el scheduler cada minuto.
 *
 * Usa TransitionOrder con $by = null (el sistema): queda en el historial con
 * user_id null y dispara OrderStatusChanged, que avisa al cliente por correo.
 */
#[Signature('orders:auto-reject')]
#[Description('Rechaza los pedidos pendientes que nadie aceptó a tiempo')]
class AutoRejectOrders extends Command
{
    public function handle(TransitionOrder $transition, TenantManager $tenancy): int
    {
        $limit = now()->subMinutes(config('delivery.orders.auto_reject_minutes'));

        // En consola no hay tenant en contexto: el scope global no filtra y se revisan todos.
        $orders = Order::withoutGlobalScope('tenant')
            ->with('tenant')
            ->withStatus(OrderStatus::Pending)
            ->where('created_at', '<=', $limit)
            ->orderBy('id')
            ->get();

        $rejected = 0;
        foreach ($orders as $order) {
            $tenancy->setTenant($order->tenant);

            try {
                $transition->handle($order, OrderStatus::Rejected, null, __('No aceptado a tiempo'));
                $rejected++;
            } catch (InvalidOrderTransition) {
                // Lo aceptaron justo ahora (RN-15): se deja como está.
            } finally {
                $tenancy->forget();
            }
        }

        $this->info(trans_choice('{0} No hay pedidos vencidos.|{1} 1 pedido rechazado automáticamente.|[2,*] :count pedidos rechazados automáticamente.', $rejected, ['count' => $rejected]));

        return self::SUCCESS;
    }
}
