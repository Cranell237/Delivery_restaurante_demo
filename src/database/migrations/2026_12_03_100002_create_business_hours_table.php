<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Horario semanal (RF-CFG-02). Varias filas por día = varios turnos.
 * day_of_week: 0 = domingo … 6 = sábado (como Carbon::dayOfWeek).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();

            $table->index(['tenant_id', 'day_of_week']);
        });

        DB::statement('ALTER TABLE business_hours ADD CONSTRAINT business_hours_day_check CHECK (day_of_week BETWEEN 0 AND 6)');
        DB::statement('ALTER TABLE business_hours ADD CONSTRAINT business_hours_range_check CHECK (closes_at > opens_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
