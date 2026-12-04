<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "Mis direcciones" del cliente (RF-CLI-04).
 */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.addresses', [
            'addresses' => $request->user()->addresses()->with('deliveryZone')->latest()->get(),
            'zones' => DeliveryZone::active()->orderBy('name')->get(),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $request->user()->addresses()->create($request->validated());

        return back()->with('status', __('Dirección guardada'));
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $address->update($request->validated());

        return back()->with('status', __('Dirección actualizada'));
    }

    public function destroy(Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        // Los pedidos guardan una copia de la dirección (RN-26): borrarla no los afecta.
        $address->delete();

        return back()->with('status', __('Dirección eliminada'));
    }
}
