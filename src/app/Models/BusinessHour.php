<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\BusinessHourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Turno de atención de un día (RF-CFG-02). day_of_week: 0 = domingo … 6 = sábado.
 */
#[Fillable(['tenant_id', 'day_of_week', 'opens_at', 'closes_at'])]
class BusinessHour extends Model
{
    /** @use HasFactory<BusinessHourFactory> */
    use BelongsToTenant, HasFactory;

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }
}
