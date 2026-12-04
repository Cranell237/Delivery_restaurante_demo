<?php

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateBusinessHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBusinessHoursRequest;
use App\Http\Requests\Admin\UpdateRestaurantRequest;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Configuración del restaurante — Stitch 15 (RF-CFG-01…07).
 * Pestañas: datos, horarios, zonas, pedidos y pagos.
 */
class SettingsController extends Controller
{
    public const TABS = ['details', 'hours', 'zones', 'orders'];

    public function __construct(private TenantManager $tenancy) {}

    public function edit(Request $request): View
    {
        $tenant = $this->tenancy->tenant();
        Gate::authorize('update', $tenant);

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'details';

        return view('admin.settings.edit', [
            'tenant' => $tenant,
            'tab' => $tab,
            'hours' => $tenant->businessHours()->get()->groupBy('day_of_week'),
            'zones' => $tenant->deliveryZones()->withCount('addresses')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateRestaurantRequest $request): RedirectResponse
    {
        $tenant = $this->tenancy->tenant();
        $data = $request->safe()->except(['section', 'logo']);

        if ($request->hasFile('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store("tenants/{$tenant->id}", 'public');
        }

        $tenant->update($data);

        return redirect()
            ->route('admin.settings.edit', ['tab' => $request->input('section') === 'orders' ? 'orders' : 'details'])
            ->with('status', __('Cambios guardados'));
    }

    public function updateHours(UpdateBusinessHoursRequest $request, UpdateBusinessHours $action): RedirectResponse
    {
        $action->handle($this->tenancy->tenant(), $request->shiftsByDay());

        return redirect()->route('admin.settings.edit', ['tab' => 'hours'])
            ->with('status', __('Horario guardado'));
    }

    /**
     * RF-CFG-03: interruptor "Recibiendo pedidos / Pausado".
     */
    public function togglePause(): RedirectResponse
    {
        $tenant = $this->tenancy->tenant();
        Gate::authorize('pause', $tenant);

        $tenant->update(['is_paused' => ! $tenant->is_paused]);

        return back()->with('status', $tenant->is_paused
            ? __('Restaurante pausado: no se reciben pedidos')
            : __('Restaurante abierto: recibiendo pedidos'));
    }
}
