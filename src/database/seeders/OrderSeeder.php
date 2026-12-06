<?php

namespace Database\Seeders;

use App\Actions\AssignCourier;
use App\Actions\PlaceOrder;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Seeder;

/**
 * Pedidos demo con historial (pendiente de la Fase 5). Se crean con las mismas
 * acciones que usa la app — PlaceOrder, AssignCourier y TransitionOrder — así
 * respetan todas las reglas (códigos, montos, pagos, historial).
 *
 * Idempotente por cantidad: completa hasta TARGET pedidos por restaurante.
 */
class OrderSeeder extends Seeder
{
    public const TARGET = 8;

    /**
     * Escenarios: [tipo, pago, estados por los que pasa].
     */
    private const SCENARIOS = [
        ['delivery', 'cash', []],
        ['delivery', 'card', []],
        ['pickup', 'cash', [OrderStatus::Accepted]],
        ['delivery', 'cash', [OrderStatus::Accepted, OrderStatus::Preparing]],
        ['delivery', 'card', [OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready]],
        ['delivery', 'cash', [OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OnTheWay]],
        ['delivery', 'cash', [OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OnTheWay, OrderStatus::Delivered]],
        ['delivery', 'card', [OrderStatus::Rejected]],
    ];

    public function run(): void
    {
        $tenancy = app(TenantManager::class);

        foreach (Tenant::whereIn('slug', array_keys(TenantSeeder::TENANTS))->get() as $tenant) {
            $tenancy->setTenant($tenant);

            $customer = User::where('email', "cliente@{$tenant->slug}.test")->first();
            $staff = User::where('email', "staff@{$tenant->slug}.test")->first();
            $courier = User::where('email', "courier@{$tenant->slug}.test")->first();
            $address = $customer ? Address::where('user_id', $customer->id)->first() : null;

            if (! $customer || ! $staff || ! $courier || ! $address || ! $tenant->canReceiveOrders()) {
                continue;
            }

            $missing = self::TARGET - Order::count();
            if ($missing <= 0) {
                continue;
            }

            foreach (array_slice(self::SCENARIOS, -$missing) as $i => [$type, $method, $path]) {
                $order = app(PlaceOrder::class)->handle($customer, $this->cartLines($i), [
                    'type' => $type,
                    'payment_method' => $method,
                    'address_id' => $address->id,
                    'phone' => '0991234567',
                    'card_number' => '4242424242424242',
                ]);

                foreach ($path as $to) {
                    if ($to === OrderStatus::OnTheWay) {
                        app(AssignCourier::class)->handle($order, $courier, $staff);
                    }

                    $by = in_array($to, [OrderStatus::OnTheWay, OrderStatus::Delivered], true) ? $courier : $staff;
                    $order = app(TransitionOrder::class)->handle($order, $to, $by,
                        $to === OrderStatus::Rejected ? 'Cocina saturada' : null);
                }
            }
        }

        $tenancy->forget();
    }

    /**
     * Uno o dos productos disponibles, eligiendo el mínimo de opciones obligatorias.
     *
     * @return array<string, array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}>
     */
    private function cartLines(int $seed): array
    {
        $products = Product::orderable()->with('modifierGroups.options')->orderBy('id')->get();
        $lines = [];

        foreach ([$seed, $seed + 3] as $n => $index) {
            $product = $products[$index % $products->count()];
            $optionIds = $product->modifierGroups
                ->flatMap(fn ($group) => $group->options->where('is_available', true)->take($group->min_select)->pluck('id'))
                ->values()->all();

            $lines["seed-{$n}"] = ['product_id' => $product->id, 'option_ids' => $optionIds, 'quantity' => 2 - $n, 'notes' => null];
        }

        return $lines;
    }
}
