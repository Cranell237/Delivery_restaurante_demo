<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliveryZoneRequest;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Zonas de reparto (RF-CFG-04). Se gestionan en la pestaña "Zonas" de la configuración.
 */
class DeliveryZoneController extends Controller
{
    public function store(DeliveryZoneRequest $request): RedirectResponse
    {
        DeliveryZone::create($request->validated());

        return $this->back(__('Zona creada'));
    }

    public function update(DeliveryZoneRequest $request, DeliveryZone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        return $this->back(__('Zona actualizada'));
    }

    /**
     * Una zona con direcciones de clientes no se borra (FK restrict): se desactiva.
     */
    public function destroy(DeliveryZone $zone): RedirectResponse
    {
        Gate::authorize('delete', $zone);

        if ($zone->addresses()->exists()) {
            return redirect()->route('admin.settings.edit', ['tab' => 'zones'])
                ->with('error', __('La zona tiene direcciones de clientes: desactívala en lugar de borrarla.'));
        }

        $zone->delete();

        return $this->back(__('Zona eliminada'));
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('admin.settings.edit', ['tab' => 'zones'])->with('status', $message);
    }
}
