<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Database\Seeder;

/**
 * Menú demo: categorías, productos y grupos de modificadores.
 * Idempotente: busca por nombre dentro del restaurante / categoría / producto.
 *
 * Se fija el tenant en el contexto porque los registros anidados
 * (producto de una categoría, opción de un grupo) heredan el tenant_id
 * a través de BelongsToTenant.
 */
class MenuSeeder extends Seeder
{
    /**
     * categoría => [ [nombre, descripción, precio, disponible], … ]
     */
    private const MENUS = [
        'pizzeria' => [
            'Pizzas' => [
                ['Pizza Margarita', 'Salsa de tomate, mozzarella y albahaca fresca.', '8.00', true],
                ['Pizza Pepperoni', 'Mozzarella y pepperoni al horno de leña.', '9.50', true],
                ['Pizza Hawaiana', 'Jamón, piña y mozzarella.', '9.00', true],
                ['Pizza Cuatro Quesos', 'Mozzarella, gorgonzola, parmesano y provolone.', '10.50', true],
            ],
            'Entradas' => [
                ['Pan de ajo', 'Con mantequilla de ajo y perejil.', '3.50', true],
                ['Alitas BBQ', '8 alitas con salsa barbacoa.', '6.50', true],
                ['Palitos de queso', 'Rellenos de mozzarella, con salsa marinara.', '4.50', false],
            ],
            'Bebidas' => [
                ['Gaseosa 500 ml', 'Cola, naranja o limón.', '1.50', true],
                ['Limonada natural', 'Hecha al momento.', '2.00', true],
            ],
            'Postres' => [
                ['Tiramisú', 'Receta tradicional italiana.', '4.00', true],
                ['Brownie con helado', 'Brownie tibio con helado de vainilla.', '4.50', true],
            ],
        ],
        'sushi' => [
            'Rolls' => [
                ['California Roll', 'Cangrejo, aguacate y pepino (8 piezas).', '7.50', true],
                ['Philadelphia Roll', 'Salmón, queso crema y aguacate (8 piezas).', '8.50', true],
                ['Ebi Tempura Roll', 'Langostino tempura y salsa anguila (8 piezas).', '9.00', true],
                ['Spicy Tuna Roll', 'Atún picante y cebollín (8 piezas).', '9.50', false],
            ],
            'Nigiri' => [
                ['Nigiri de salmón', '2 piezas.', '3.50', true],
                ['Nigiri de atún', '2 piezas.', '4.00', true],
            ],
            'Platos calientes' => [
                ['Ramen Tonkotsu', 'Caldo de cerdo, chashu, huevo y fideos.', '11.00', true],
                ['Gyozas', '6 empanaditas de cerdo a la plancha.', '5.50', true],
                ['Yakisoba de pollo', 'Fideos salteados con vegetales.', '9.00', true],
            ],
            'Bebidas' => [
                ['Té verde', 'Caliente o frío.', '2.00', true],
                ['Ramune', 'Gaseosa japonesa.', '3.00', true],
            ],
        ],
    ];

    /**
     * Inventario demo (caso práctico U3 T4): producto => unidades. El resto, sin control
     * de stock. Solo se fija si el producto aún no lleva stock (no pisa lo que cambió el admin).
     */
    private const STOCK = [
        'pizzeria' => ['Tiramisú' => 12, 'Brownie con helado' => 4],
        'sushi' => ['Gyozas' => 15, 'Ramune' => 3],
    ];

    public function run(): void
    {
        $tenancy = app(TenantManager::class);

        foreach (Tenant::whereIn('slug', array_keys(self::MENUS))->get() as $tenant) {
            $tenancy->setTenant($tenant);

            $position = 0;
            foreach (self::MENUS[$tenant->slug] as $categoryName => $products) {
                $category = $tenant->categories()->updateOrCreate(
                    ['name' => $categoryName],
                    ['position' => $position++, 'is_active' => true],
                );

                foreach ($products as $i => [$name, $description, $price, $available]) {
                    $category->products()->updateOrCreate(
                        ['name' => $name],
                        [
                            'description' => $description,
                            'price' => $price,
                            'is_available' => $available,
                            'position' => $i,
                        ],
                    );
                }
            }

            $this->seedModifiers($tenant);

            foreach (self::STOCK[$tenant->slug] ?? [] as $name => $units) {
                Product::where('name', $name)->whereNull('stock')->update(['stock' => $units]);
            }
        }

        $tenancy->forget();
    }

    /**
     * Pizzería: "Tamaño" (obligatorio, 1) y "Extras" (0–3) en cada pizza.
     * Sushi: "Salsas" (0–2) en cada roll.
     */
    private function seedModifiers(Tenant $tenant): void
    {
        $groups = match ($tenant->slug) {
            'pizzeria' => [
                'Pizzas' => [
                    ['Tamaño', 1, 1, ['Personal' => '0.00', 'Mediana' => '3.00', 'Familiar' => '6.00']],
                    ['Extras', 0, 3, ['Queso extra' => '1.00', 'Pepperoni extra' => '1.50', 'Champiñones' => '1.00', 'Aceitunas' => '0.75']],
                ],
            ],
            'sushi' => [
                'Rolls' => [
                    ['Salsas', 0, 2, ['Teriyaki' => '0.50', 'Spicy mayo' => '0.50', 'Salsa de soya extra' => '0.00']],
                ],
            ],
            default => [],
        };

        foreach ($groups as $categoryName => $definitions) {
            $products = Product::whereHas('category', fn ($q) => $q->where('name', $categoryName))->get();

            foreach ($products as $product) {
                foreach ($definitions as $position => [$groupName, $min, $max, $options]) {
                    $group = $product->modifierGroups()->updateOrCreate(
                        ['name' => $groupName],
                        ['min_select' => $min, 'max_select' => $max, 'position' => $position],
                    );

                    foreach ($options as $optionName => $optionPrice) {
                        $group->options()->updateOrCreate(
                            ['name' => $optionName],
                            ['price' => $optionPrice, 'is_available' => true],
                        );
                    }
                }
            }
        }
    }
}
