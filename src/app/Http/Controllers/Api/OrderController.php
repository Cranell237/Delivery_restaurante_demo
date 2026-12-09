<?php

namespace App\Http\Controllers\Api;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Pedidos por API. La lógica es la misma de la web: PlaceOrder y OrderPolicy.
 */
class OrderController extends Controller
{
    /**
     * GET /api/pedidos → el cliente ve los suyos, el repartidor los asignados
     * y admin/staff todos los del restaurante. Filtro opcional ?status=.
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
     * POST /api/pedidos → 201 Created. La cabecera opcional "Idempotency-Key"
     * evita duplicar el pedido si el cliente reintenta la misma petición.
     */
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
     * GET /api/pedidos/{id}. Otro restaurante → 404 (global scope); de otro cliente → 403.
     */
    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['items.options', 'payment']));
    }
}
