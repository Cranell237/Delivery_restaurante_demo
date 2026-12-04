<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Productos (RF-MEN-02, RF-MEN-03, RF-MEN-06) — formulario de Stitch 14.
 */
class ProductController extends Controller
{
    public function __construct(private TenantManager $tenancy) {}

    public function create(Request $request): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product([
                'category_id' => $request->integer('category') ?: null,
                'is_available' => true,
            ]),
            'categories' => Category::ordered()->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($this->attributes($request));

        // Después de crear se va a editar, para poder agregarle extras.
        return redirect()->route('admin.products.edit', $product)
            ->with('status', __('Producto creado. Ahora puedes agregarle extras.'));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('admin.products.form', [
            'product' => $product->load('modifierGroups.options'),
            'categories' => Category::ordered()->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->attributes($request, $product));

        return redirect()->route('admin.menu.index', ['category' => $product->category_id])
            ->with('status', __('Producto guardado correctamente'));
    }

    /**
     * RN-70: borrado lógico (SoftDeletes); los pedidos anteriores lo conservan.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return redirect()->route('admin.menu.index', ['category' => $product->category_id])
            ->with('status', __('Producto eliminado'));
    }

    /**
     * RF-MEN-03: marcar como agotado / disponible con un clic.
     */
    public function toggleAvailability(Product $product): RedirectResponse
    {
        Gate::authorize('toggleAvailability', $product);

        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('status', $product->is_available
            ? __(':name disponible', ['name' => $product->name])
            : __(':name marcado como agotado', ['name' => $product->name]));
    }

    /**
     * Datos validados + imagen subida al disco "public" (RNF-SEG-06).
     */
    private function attributes(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $data['position'] = $request->integer('position', $product?->position ?? 0);

        $replace = $request->hasFile('image') || $request->boolean('remove_image');
        if ($replace && $product?->image_path) {
            Storage::disk('public')->delete($product->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store("tenants/{$this->tenancy->id()}/products", 'public');
        }

        return $data;
    }
}
