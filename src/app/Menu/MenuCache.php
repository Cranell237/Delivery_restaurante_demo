<?php

namespace App\Menu;

use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Menú del restaurante en caché (Redis en el despliegue endurecido).
 *
 * El menú es la consulta más repetida (tienda web y GET /api/productos) y casi
 * nunca cambia. Se guarda una copia por restaurante y se borra en cuanto cambia
 * una categoría, un producto, una opción o el stock.
 *
 * Solo acelera la LECTURA: CalculateOrderTotals y PlaceOrder siguen leyendo
 * precios y stock de PostgreSQL, así que un menú viejo nunca vende de más.
 */
class MenuCache
{
    public function __construct(private TenantManager $tenancy) {}

    /**
     * Categorías activas con sus productos, grupos y opciones ya cargados.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        $seconds = config('delivery.menu_cache_seconds');

        $rows = $seconds > 0
            ? Cache::remember(self::key($this->tenancy->id()), $seconds, $this->load(...))
            : $this->load();

        return $this->hydrate($rows);
    }

    /**
     * Borra la copia del restaurante cuando la transacción en curso se confirma
     * (si se revierte, el menú no cambió y la copia sigue siendo válida).
     */
    public static function forget(?int $tenantId): void
    {
        if ($tenantId !== null) {
            DB::afterCommit(fn () => Cache::forget(self::key($tenantId)));
        }
    }

    public static function key(?int $tenantId): string
    {
        return "menu.{$tenantId}";
    }

    /**
     * Se guardan arreglos simples, no modelos: config('cache.serializable_classes')
     * está en false para que la caché nunca pueda reconstruir objetos PHP.
     *
     * @return list<array<string, mixed>>
     */
    private function load(): array
    {
        return Category::active()->ordered()
            ->with('products.modifierGroups.options')
            ->get()
            ->map(fn (Category $category) => $this->row($category, [
                'products' => $category->products->map(fn (Product $product) => $this->row($product, [
                    'groups' => $product->modifierGroups->map(fn (ModifierGroup $group) => $this->row($group, [
                        'options' => $group->options->map(fn (ModifierOption $option) => $option->getAttributes())->all(),
                    ]))->all(),
                ]))->all(),
            ]))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $children
     * @return array<string, mixed>
     */
    private function row(Model $model, array $children): array
    {
        return ['attributes' => $model->getAttributes()] + $children;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return Collection<int, Category>
     */
    private function hydrate(array $rows): Collection
    {
        return Collection::make($rows)->map(function (array $row) {
            $category = (new Category)->newFromBuilder($row['attributes']);

            return $category->setRelation('products', Collection::make($row['products'])->map(function (array $row) use ($category) {
                $product = (new Product)->newFromBuilder($row['attributes']);
                $product->setRelation('category', $category->withoutRelations());

                return $product->setRelation('modifierGroups', Collection::make($row['groups'])->map(
                    fn (array $row) => (new ModifierGroup)->newFromBuilder($row['attributes'])
                        ->setRelation('options', (new ModifierOption)->newCollection(array_map(
                            fn (array $attributes) => (new ModifierOption)->newFromBuilder($attributes),
                            $row['options'],
                        ))),
                ));
            }));
        });
    }
}
