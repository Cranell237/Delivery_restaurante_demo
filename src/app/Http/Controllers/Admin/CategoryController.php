<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Categorías del menú (RF-MEN-01).
 */
class CategoryController extends Controller
{
    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated() + [
            'position' => $request->integer('position', (int) Category::max('position') + 1),
        ]);

        return redirect()->route('admin.menu.index', ['category' => $category->id])
            ->with('status', __('Categoría creada'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.menu.index', ['category' => $category->id])
            ->with('status', __('Categoría actualizada'));
    }

    /**
     * RN-71: una categoría con productos no se puede borrar; solo desactivar.
     */
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('admin.menu.index', ['category' => $category->id])
                ->with('error', __('La categoría tiene productos: desactívala en lugar de borrarla.'));
        }

        $category->delete();

        return redirect()->route('admin.menu.index')->with('status', __('Categoría eliminada'));
    }
}
