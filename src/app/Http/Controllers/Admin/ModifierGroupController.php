<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModifierGroupRequest;
use App\Http\Requests\Admin\ModifierOptionRequest;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Grupos de modificadores y sus opciones (RF-MEN-05).
 * Rutas anidadas con scopeBindings(): el grupo debe ser de ese producto
 * y la opción de ese grupo.
 */
class ModifierGroupController extends Controller
{
    public function store(ModifierGroupRequest $request, Product $product): RedirectResponse
    {
        $product->modifierGroups()->create($request->validated() + [
            'position' => $product->modifierGroups()->count(),
        ]);

        return $this->back($product, __('Grupo agregado'));
    }

    public function update(ModifierGroupRequest $request, Product $product, ModifierGroup $modifierGroup): RedirectResponse
    {
        $modifierGroup->update($request->validated());

        return $this->back($product, __('Grupo actualizado'));
    }

    public function destroy(Product $product, ModifierGroup $modifierGroup): RedirectResponse
    {
        Gate::authorize('update', $product);

        $modifierGroup->delete();

        return $this->back($product, __('Grupo eliminado'));
    }

    public function storeOption(ModifierOptionRequest $request, Product $product, ModifierGroup $modifierGroup): RedirectResponse
    {
        $modifierGroup->options()->create($request->validated());

        return $this->back($product, __('Opción agregada'));
    }

    public function destroyOption(Product $product, ModifierGroup $modifierGroup, ModifierOption $option): RedirectResponse
    {
        Gate::authorize('update', $product);

        $option->delete();

        return $this->back($product, __('Opción eliminada'));
    }

    private function back(Product $product, string $message): RedirectResponse
    {
        return redirect()->route('admin.products.edit', $product)->with('status', $message);
    }
}
