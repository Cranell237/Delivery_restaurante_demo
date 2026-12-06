<?php

namespace App\Reports;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Métricas del dashboard (RF-DSH-01…04, HU-09). Consulta solo pedidos del
 * tenant actual (scope global de BelongsToTenant).
 *
 * "Ventas" = pedidos que no terminaron rechazados, cancelados ni fallidos:
 * esos no suman (HU-09). El ticket promedio se calcula sobre esos mismos pedidos.
 */
class DashboardMetrics
{
    public const RANGES = ['today' => 1, '7d' => 7, '30d' => 30];

    public const NOT_SALES = [OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Failed];

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public function __construct(public readonly string $range = 'today', ?CarbonImmutable $now = null)
    {
        $now ??= CarbonImmutable::now();
        $days = self::RANGES[$range] ?? 1;

        $this->to = $now->endOfDay();
        $this->from = $now->startOfDay()->subDays($days - 1);
    }

    /**
     * @return Builder<Order>
     */
    private function inRange(): Builder
    {
        return Order::query()->whereBetween('orders.created_at', [$this->from, $this->to]);
    }

    /**
     * @return Builder<Order>
     */
    private function sales(): Builder
    {
        return $this->inRange()->whereNotIn('orders.status', array_map(fn ($s) => $s->value, self::NOT_SALES));
    }

    /**
     * RF-DSH-01: pedidos, ventas y ticket promedio (montos como string con 2 decimales).
     *
     * @return array{orders: int, sales: string, average: string, pending: int}
     */
    public function summary(): array
    {
        $row = $this->sales()->selectRaw('count(*) as n, coalesce(sum(total), 0) as amount')->toBase()->first();
        $count = (int) $row->n;
        $amount = bcadd((string) $row->amount, '0', 2);

        return [
            'orders' => $this->inRange()->count(),
            'sales' => $amount,
            'average' => $count > 0 ? bcdiv($amount, (string) $count, 2) : '0.00',
            // Lo que hay que atender ahora, sin importar el rango.
            'pending' => Order::withStatus(OrderStatus::Pending)->count(),
        ];
    }

    /**
     * RF-DSH-01: cantidad por estado, de mayor a menor (solo los que tienen pedidos).
     *
     * @return Collection<int, array{status: OrderStatus, count: int}>
     */
    public function byStatus(): Collection
    {
        return $this->inRange()
            ->select('status', DB::raw('count(*) as n'))
            ->groupBy('status')
            ->toBase()
            ->get()
            ->map(fn ($r) => ['status' => OrderStatus::from($r->status), 'count' => (int) $r->n])
            ->sortByDesc('count')
            ->values();
    }

    /**
     * RF-DSH-02: top 5 productos por unidades (con el nombre guardado en el pedido).
     *
     * @return Collection<int, object{product_name: string, units: int, revenue: string}>
     */
    public function topProducts(int $limit = 5): Collection
    {
        $orderIds = $this->sales()->select('orders.id');

        return OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->select('product_name', DB::raw('sum(quantity) as units'), DB::raw('sum(line_total) as revenue'))
            ->groupBy('product_name')
            ->orderByDesc('units')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->toBase()
            ->get()
            ->map(fn ($r) => (object) ['product_name' => $r->product_name, 'units' => (int) $r->units, 'revenue' => bcadd((string) $r->revenue, '0', 2)]);
    }

    /**
     * RF-DSH-03: ventas por día (7 días si el rango es "hoy"), con los días sin ventas en 0.
     *
     * @return Collection<int, array{date: CarbonImmutable, amount: string}>
     */
    public function dailySales(): Collection
    {
        $days = max(7, self::RANGES[$this->range] ?? 7);
        $from = $this->to->startOfDay()->subDays($days - 1);

        $totals = Order::query()
            ->whereBetween('created_at', [$from, $this->to])
            ->whereNotIn('status', array_map(fn ($s) => $s->value, self::NOT_SALES))
            ->select(DB::raw('date(created_at) as day'), DB::raw('sum(total) as amount'))
            ->groupBy('day')
            ->toBase()
            ->pluck('amount', 'day');

        return collect(range(0, $days - 1))->map(function (int $i) use ($from, $totals) {
            $date = $from->addDays($i);

            return ['date' => $date, 'amount' => bcadd((string) ($totals[$date->toDateString()] ?? 0), '0', 2)];
        });
    }

    /**
     * RF-DSH-04: minutos promedio de preparación (aceptado → listo) y de entrega (sale → entregado).
     *
     * @return array{prep: ?int, delivery: ?int}
     */
    public function averageTimes(): array
    {
        $avg = fn (string $start, string $end, ?OrderType $type = null) => $this->inRange()
            ->whereNotNull($start)->whereNotNull($end)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->selectRaw("avg(extract(epoch from ({$end} - {$start})) / 60) as minutes")
            ->value('minutes');

        $prep = $avg('accepted_at', 'ready_at');
        $delivery = $avg('dispatched_at', 'delivered_at', OrderType::Delivery);

        return [
            'prep' => $prep !== null ? (int) round((float) $prep) : null,
            'delivery' => $delivery !== null ? (int) round((float) $delivery) : null,
        ];
    }
}
