<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Reports\DashboardMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dashboard del restaurante — Stitch 09 (RF-DSH-01…04, HU-09). Solo admin (ruta con role:admin).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $range = $request->validate([
            'range' => ['nullable', Rule::in(array_keys(DashboardMetrics::RANGES))],
        ])['range'] ?? 'today';

        $metrics = new DashboardMetrics($range);

        return view('admin.dashboard', [
            'range' => $range,
            'summary' => $metrics->summary(),
            'byStatus' => $metrics->byStatus(),
            'topProducts' => $metrics->topProducts(),
            'dailySales' => $metrics->dailySales(),
            'times' => $metrics->averageTimes(),
        ]);
    }
}
