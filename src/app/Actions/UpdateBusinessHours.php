<?php

namespace App\Actions;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Reemplaza el horario semanal del restaurante (RF-CFG-02) en una transacción.
 */
class UpdateBusinessHours
{
    /**
     * @param  array<int, list<array{0: string, 1: string}>>  $shiftsByDay  [día => [[abre, cierra], …]]
     */
    public function handle(Tenant $tenant, array $shiftsByDay): void
    {
        DB::transaction(function () use ($tenant, $shiftsByDay) {
            $tenant->businessHours()->delete();

            foreach ($shiftsByDay as $day => $shifts) {
                foreach ($shifts as [$opens, $closes]) {
                    $tenant->businessHours()->create([
                        'day_of_week' => $day,
                        'opens_at' => $opens,
                        'closes_at' => $closes,
                    ]);
                }
            }
        });
    }
}
