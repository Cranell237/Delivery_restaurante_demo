<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * RF-PED-09: historial de pedidos con filtros por fecha, estado, tipo y código.
 * El detalle se abre en el panel lateral del tablero (?order=).
 */
class OrderHistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'type' => ['nullable', Rule::enum(OrderType::class)],
            'code' => ['nullable', 'string', 'max:30'],
        ]);

        $orders = Order::query()
            ->with(['payment', 'courier'])
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to.' 23:59:59'))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['code'] ?? null, fn ($q, $code) => $q->where('code', 'ilike', '%'.addcslashes($code, '%_\\').'%'))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('staff.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
            'types' => OrderType::cases(),
        ]);
    }
}
