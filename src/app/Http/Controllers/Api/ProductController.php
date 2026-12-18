<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Menu\MenuCache;
use App\Models\Category;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /api/productos → catálogo que se puede pedir ahora (RF-CAT-01): disponible,
 * con stock y en una categoría activa. El global scope ya lo limita al restaurante.
 */
#[Group('Catálogo', 'Menú del restaurante del token.', weight: 2)]
class ProductController extends Controller
{
    /**
     * Listar productos.
     *
     * Productos que se pueden pedir ahora: disponibles, con stock y en una categoría
     * activa, ordenados como en el menú. Incluye sus grupos de opciones (tamaño, extras…)
     * con el `id` de cada opción para enviarlo en `option_ids` al crear un pedido.
     */
    public function index(MenuCache $menu): AnonymousResourceCollection
    {
        $products = $menu->categories()
            ->flatMap(fn (Category $category) => $category->products)
            ->reject(fn (Product $product) => $product->isSoldOut())
            ->values();

        return ProductResource::collection($products);
    }
}
