<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Gestión del menú — Stitch 13: categorías a la izquierda, productos de la
 * categoría elegida a la derecha, con búsqueda y filtro (RF-MEN-01, 02, 07).
 */
class MenuController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $categories = Category::ordered()->withCount('products')->get();
        $selected = $categories->firstWhere('id', (int) $request->query('category')) ?? $categories->first();

        $products = $selected
            ? $selected->products()
                ->withCount('modifierGroups')
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'ilike', '%'.$request->query('q').'%'))
                ->when($request->query('availability') === 'available', fn ($q) => $q->where('is_available', true))
                ->when($request->query('availability') === 'sold_out', fn ($q) => $q->where('is_available', false))
                ->get()
            : collect();

        return view('admin.menu.index', compact('categories', 'selected', 'products'));
    }
}
