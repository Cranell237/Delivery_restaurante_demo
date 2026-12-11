<?php

namespace App\Http\Controllers\Api;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Pedidos por API. La lógica es la misma de la web: PlaceOrder y OrderPolicy.
 */
#[Group('Pedidos', 'Crear, listar, consultar y mover pedidos por la máquina de estados.', weight: 3)]
class OrderController extends Controller
{
    /**
     * Listar pedidos.
     *
     * Según el rol del token: el cliente ve sus pedidos, el repartidor los que tiene
     * asignados y admin/staff todos los del restaurante. Paginado de 15 en 15, del más
     * reciente al más antiguo. Filtro opcional por estado con `?status=pending`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::enum(OrderStatus::class)]]);
        $user = $request->user();

        $orders = Order::query()
            ->with(['items.options', 'payment'])
            ->when($user->role === UserRole::Customer, fn ($q) => $q->where('customer_id', $user->id))
            ->when($user->role === UserRole::Courier, fn ($q) => $q->where('courier_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('id')
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    /**
     * Crear un pedido.
     *
     * Solo clientes. Los precios, el stock, el horario, la zona y el pedido mínimo los
     * calcula y valida el servidor (si se envía un precio, se ignora). Responde
     * **201 Created** con la cabecera `Location` del pedido nuevo. Un problema de
     * negocio (sin stock, local cerrado, tarjeta rechazada…) llega como 422 en `errors.order`.
     *
     * Tarjeta de prueba aprobada: `4242 4242 4242 4242`; rechazada: `4000 0000 0000 0002`.
     */
    #[HeaderParameter('Idempotency-Key', 'Clave única del intento (máx. 100 caracteres). Si se reenvía la misma clave, devuelve el mismo pedido en lugar de crear otro.', required: false, type: 'string', example: 'pedido-abc-123')]
    public function store(StoreOrderRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        abort_if($key !== null && strlen($key) > 100, 422, __('La cabecera Idempotency-Key es demasiado larga.'));

        $order = $placeOrder->handle($request->user(), $request->cartLines(), $request->orderData(), $key);

        return (new OrderResource($order->load(['items.options', 'payment'])))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.orders.show', $order));
    }

    /**
     * Ver un pedido.
     *
     * Detalle con líneas, opciones y pago. Un pedido de otro cliente responde 403 y uno
     * de otro restaurante, 404.
     */
    #[PathParameter('order', 'ID del pedido.', example: 1)]
    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['items.options', 'payment']));
    }
}
