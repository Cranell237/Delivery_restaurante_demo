<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /api/productos → catálogo que se puede pedir ahora (RF-CAT-01): disponible,
 * con stock y en una categoría activa. El global scope ya lo limita al restaurante.
 */
class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $products = Product::orderable()
            ->with(['category', 'modifierGroups.options'])
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->orderBy('categories.position')
            ->orderBy('products.position')
            ->select('products.*')
            ->get();

        return ProductResource::collection($products);
    }
}
