<?php

namespace App\Actions;

use App\Cart\PricedLine;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Menu\MenuCache;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Crea el pedido del cliente (RF-CHK-06, RF-CHK-07).
 *
 * El servidor vuelve a validar TODO (RN-01…RN-09), recalcula los montos con
 * los precios de la BD (RN-20…RN-28), simula el pago con tarjeta (RN-30…RN-32)
 * y genera el código PIZ-000001 (RN-50…RN-52), todo en UNA transacción:
 * si algo falla no queda nada a medias.
 *
 * Los errores se lanzan como ValidationException con la clave "order",
 * para que el checkout los muestre como cualquier error de formulario.
 */
class PlaceOrder
{
    public function __construct(
        private CalculateOrderTotals $calculator,
        private TenantManager $tenancy,
    ) {}

    /**
     * @param  array<string, array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}>  $cartLines
     * @param  array{type: string, payment_method: string, address_id?: ?int, phone: string, notes?: ?string, cash_tendered?: ?string, card_number?: ?string}  $data
     * @param  string|null  $idempotencyKey  RF-CHK-09: el mismo checkout enviado dos veces devuelve el mismo pedido.
     */
    public function handle(User $customer, array $cartLines, array $data, ?string $idempotencyKey = null): Order
    {
        if ($idempotencyKey === null) {
            return $this->place($customer, $cartLines, $data);
        }

        $cacheKey = "orders.placed.{$this->tenancy->id()}.{$customer->id}.{$idempotencyKey}";

        return Cache::lock($cacheKey.'.lock', 10)->block(5, function () use ($cacheKey, $customer, $cartLines, $data) {
            if ($orderId = Cache::get($cacheKey)) {
                return Order::findOrFail($orderId);
            }

            $order = $this->place($customer, $cartLines, $data);
            Cache::put($cacheKey, $order->id, now()->addHour());

            return $order;
        });
    }

    private function place(User $customer, array $cartLines, array $data): Order
    {
        // RN-09
        if ($cartLines === []) {
            $this->fail(__('Tu carrito está vacío.'));
        }

        return DB::transaction(function () use ($customer, $cartLines, $data) {
            // Bloquea la fila del restaurante: serializa los pedidos simultáneos
            // y hace segura la secuencia del código (RN-51).
            $tenant = Tenant::whereKey($this->tenancy->id())->lockForUpdate()->firstOrFail();

            // RN-01 (se revisa dentro de la transacción: el admin pudo pausar hace un segundo).
            if (! $tenant->canReceiveOrders()) {
                $this->fail(__('El restaurante no está recibiendo pedidos'));
            }

            $type = OrderType::tryFrom($data['type'] ?? '') ?? $this->fail(__('Elige cómo quieres recibir tu pedido.'));
            $method = PaymentMethod::tryFrom($data['payment_method'] ?? '') ?? $this->fail(__('Elige un método de pago.'));

            // RN-05 y métodos de pago habilitados.
            if (($type === OrderType::Delivery && ! $tenant->accepts_delivery) || ($type === OrderType::Pickup && ! $tenant->accepts_pickup)) {
                $this->fail(__('El restaurante no acepta pedidos de tipo :type.', ['type' => mb_strtolower($type->label())]));
            }
            if (($method === PaymentMethod::Cash && ! $tenant->accepts_cash) || ($method === PaymentMethod::Card && ! $tenant->accepts_card)) {
                $this->fail(__('El restaurante no acepta pagos con :method.', ['method' => mb_strtolower($method->label())]));
            }

            // RN-06: la dirección es del cliente y su zona está activa.
            $address = null;
            if ($type === OrderType::Delivery) {
                $address = Address::with('deliveryZone')
                    ->where('user_id', $customer->id)
                    ->find($data['address_id'] ?? null)
                    ?? $this->fail(__('Elige una dirección de entrega.'));

                if (! $address->deliveryZone?->is_active) {
                    $this->fail(__('Por ahora no hacemos entregas en la zona :zone.', ['zone' => $address->deliveryZone?->name]));
                }
            }

            // RN-02…RN-04, RN-20…RN-25: montos con precios de la BD.
            $totals = $this->calculator->handle($cartLines, $address?->deliveryZone);
            if ($totals->hasProblems()) {
                $this->fail(implode(' · ', $totals->problems()));
            }

            // RN-07: pedido mínimo (de la zona o de retiro), sobre el subtotal.
            $minimum = $address ? (string) $address->deliveryZone->min_order : (string) $tenant->pickup_min_order;
            if (bccomp($totals->subtotal, $minimum, 2) < 0) {
                $this->fail($address
                    ? __('Pedido mínimo para :zone: :amount', ['zone' => $address->deliveryZone->name, 'amount' => $tenant->money($minimum)])
                    : __('Pedido mínimo para retiro: :amount', ['amount' => $tenant->money($minimum)]));
            }

            // RN-08: "pago con" ≥ total.
            $cashTendered = $method === PaymentMethod::Cash && filled($data['cash_tendered'] ?? null)
                ? bcadd((string) $data['cash_tendered'], '0', 2)
                : null;
            if ($cashTendered !== null && bccomp($cashTendered, $totals->total, 2) < 0) {
                $this->fail(__('El monto con el que pagas debe ser mayor o igual al total (:total).', ['total' => $tenant->money($totals->total)]));
            }

            // Inventario: descuenta las existencias antes de cobrar y de crear nada.
            $this->reserveStock($totals->lines);

            // RN-31: la tarjeta se "cobra" ANTES de crear nada; si se rechaza no hay pedido.
            $cardLast4 = $method === PaymentMethod::Card ? $this->chargeCard((string) ($data['card_number'] ?? '')) : null;

            // RN-50…RN-52: código por restaurante.
            $tenant->increment('order_sequence');
            $code = $tenant->orderPrefix().'-'.str_pad((string) $tenant->order_sequence, config('delivery.orders.code_padding'), '0', STR_PAD_LEFT);

            $order = Order::create([
                'code' => $code,
                'customer_id' => $customer->id,
                'type' => $type,
                'delivery_zone_id' => $address?->delivery_zone_id,
                'delivery_address' => $address?->fullAddress(),   // RN-26: snapshot
                'customer_name' => $customer->name,
                'customer_phone' => $data['phone'],
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
                'subtotal' => $totals->subtotal,
                'delivery_fee' => $totals->deliveryFee,
                'discount' => $totals->discount,
                'total' => $totals->total,
                'prep_minutes' => $tenant->prep_time_minutes,
                'estimated_at' => now()->addMinutes($tenant->prep_time_minutes + ($address?->deliveryZone->eta_minutes ?? 0)),
            ]);

            foreach ($totals->lines as $line) {
                $item = $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_name' => $line->name,          // RN-26: snapshot del nombre
                    'unit_price' => $line->unitPrice,       // y del precio
                    'quantity' => $line->quantity,
                    'line_total' => $line->lineTotal,
                    'notes' => $line->notes,
                ]);

                foreach ($line->options as $option) {
                    $item->options()->create([
                        'modifier_option_id' => $option->id,
                        'name' => $option->name,
                        'price' => $option->price,
                    ]);
                }
            }

            // RN-30 (efectivo: pendiente hasta la entrega) / RN-31, RN-32 (tarjeta: pagado, solo últimos 4).
            $order->payment()->create([
                'method' => $method,
                'status' => $method === PaymentMethod::Card ? PaymentStatus::Paid : PaymentStatus::Pending,
                'amount' => $totals->total,
                'cash_tendered' => $cashTendered,
                'card_last4' => $cardLast4,
                'reference' => $method === PaymentMethod::Card ? 'SIM-'.Str::upper(Str::random(10)) : null,
                'paid_at' => $method === PaymentMethod::Card ? now() : null,
            ]);

            // Primer registro del historial: (nada) → pendiente.
            $order->statusHistory()->create([
                'user_id' => $customer->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
            ]);

            // RF-NOT-03: correo al cliente y aviso al personal, después del commit.
            OrderPlaced::dispatch($order);

            return $order;
        });
    }

    /**
     * Inventario (caso práctico U3 T4): descuento atómico por producto.
     *
     * UPDATE products SET stock = stock - q WHERE id = ? AND stock >= q
     * Si otro pedido se llevó las últimas unidades, la fila no se actualiza y
     * todo el pedido se revierte (rollback de la transacción).
     *
     * @param  list<PricedLine>  $lines
     */
    private function reserveStock(array $lines): void
    {
        $requested = [];
        $names = [];
        foreach ($lines as $line) {
            if ($line->product->tracksStock()) {
                $requested[$line->product->id] = ($requested[$line->product->id] ?? 0) + $line->quantity;
                $names[$line->product->id] = $line->name;
            }
        }

        foreach ($requested as $productId => $quantity) {
            $updated = Product::whereKey($productId)
                ->where('stock', '>=', $quantity)
                ->decrement('stock', $quantity);

            if ($updated === 0) {
                $this->fail(__('No hay stock suficiente de :name', ['name' => $names[$productId]]));
            }
        }

        if ($requested !== []) {
            MenuCache::forget($this->tenancy->id());
        }
    }

    /**
     * Tarjeta simulada (SUP-04, RN-31): 4000 0000 0000 0002 se rechaza;
     * cualquier otro número válido (Luhn), como 4242 4242 4242 4242, se aprueba.
     *
     * @return string Últimos 4 dígitos (RN-32: nunca se guarda el número completo).
     */
    private function chargeCard(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);

        if (! $this->passesLuhn($digits)) {
            $this->fail(__('El número de tarjeta no es válido.'));
        }

        if ($digits === config('delivery.fake_card.declined')) {
            $this->fail(__('Pago rechazado'));
        }

        return substr($digits, -4);
    }

    private function passesLuhn(string $digits): bool
    {
        if (strlen($digits) < 13 || strlen($digits) > 19) {
            return false;
        }

        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $i => $digit) {
            $n = (int) $digit * ($i % 2 ? 2 : 1);
            $sum += $n > 9 ? $n - 9 : $n;
        }

        return $sum % 10 === 0;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }
}
