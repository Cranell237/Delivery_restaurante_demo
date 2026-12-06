<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Lado del cliente: menú público (Stitch 03), checkout (Stitch 06)
 * y confirmación del pedido (Stitch 07).
 */
class StorefrontController extends Controller
{
    public function __construct(private TenantManager $tenancy) {}

    /**
     * RF-CAT-01: menú agrupado por categoría, solo lo activo; los agotados se
     * muestran deshabilitados. RF-CAT-05: estado Abierto / Cerrado / Pausado.
     */
    public function menu(): View
    {
        $tenant = $this->tenancy->tenant();

        $categories = Category::active()->ordered()
            ->with(['products' => fn ($q) => $q->withCount('modifierGroups')])
            ->get()
            ->filter(fn (Category $c) => $c->products->isNotEmpty());

        $zones = $tenant->deliveryZones()->where('is_active', true)->get();

        return view('storefront.menu', [
            'tenant' => $tenant,
            'categories' => $categories,
            'minFee' => $zones->min('fee'),
            'minOrder' => $zones->min('min_order'),
            'eta' => $zones->min('eta_minutes'),
        ]);
    }

    public function checkout(): View
    {
        Gate::authorize('create', Order::class);

        return view('storefront.checkout');
    }

    /**
     * RF-CHK-08: confirmación con el código del pedido.
     */
    public function order(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('storefront.order', ['order' => $order]);
    }

    /**
     * RF-CLI-02: "Mis pedidos" — Stitch 08. Los activos primero.
     */
    public function orders(Request $request): View
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with('items')
            ->orderByRaw("case when status in ('delivered', 'rejected', 'cancelled', 'failed') then 1 else 0 end")
            ->latest()
            ->latest('id')
            ->paginate(10);

        return view('storefront.orders', ['orders' => $orders]);
    }
}
