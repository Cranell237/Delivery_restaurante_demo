<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Dominio central: "¿cuál es tu restaurante?" → login de su subdominio.
 */
class FindRestaurantController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'alpha_dash:ascii'],
        ]);

        $tenant = Tenant::where('slug', strtolower($data['slug']))
            ->where('is_active', true)
            ->first();

        if (! $tenant) {
            return back()->withInput()->withErrors([
                'slug' => __('No encontramos un restaurante con esa dirección.'),
            ]);
        }

        return redirect()->away($tenant->url('/login'));
    }
}
