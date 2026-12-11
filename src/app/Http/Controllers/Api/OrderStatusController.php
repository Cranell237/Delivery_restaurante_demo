<?php

namespace App\Http\Controllers\Api;

use App\Actions\AssignCourier;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Validation\ValidationException;

/**
 * PUT /api/pedidos/{id}/estado → mueve el pedido por la máquina de estados (RN-10)
 * con TransitionOrder, igual que el tablero. Una transición imposible → 422,
 * un rol que no puede hacerla → 403.
 */
#[Group('Pedidos', weight: 3)]
class OrderStatusController extends Controller
{
    /**
     * Cambiar el estado de un pedido.
     *
     * Usa la misma máquina de estados que el tablero. Quién puede hacer cada cambio:
     * admin/staff aceptan (`prep_minutes` 5–120), rechazan, preparan, marcan listo y
     * despachan; el repartidor marca entregado o fallido; el cliente cancela mientras
     * está pendiente. Rechazar, fallar o cancelar un pedido ya aceptado exige `reason`.
     * Para pasar a `on_the_way` hace falta repartidor: envía `courier_id` en la misma llamada.
     *
     * Transición imposible → 422; rol sin permiso → 403.
     */
    #[PathParameter('order', 'ID del pedido.', example: 1)]
    public function __invoke(UpdateOrderStatusRequest $request, Order $order, TransitionOrder $transition, AssignCourier $assign): OrderResource
    {
        $by = $request->user();

        // Para despachar hace falta repartidor: admin/staff pueden asignarlo en la misma llamada.
        if ($request->filled('courier_id')) {
            $courier = User::where('role', UserRole::Courier)->find($request->integer('courier_id'))
                ?? throw ValidationException::withMessages(['courier_id' => __('Ese repartidor no existe en el restaurante.')]);

            $order = $assign->handle($order, $courier, $by);
        }

        $order = $transition->handle(
            $order,
            OrderStatus::from($request->validated('status')),
            $by,
            $request->validated('reason'),
            $request->validated('prep_minutes'),
        );

        return new OrderResource($order->load(['items.options', 'payment']));
    }
}
