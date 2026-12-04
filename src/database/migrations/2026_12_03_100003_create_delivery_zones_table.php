<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Zonas de reparto con costo, pedido mínimo y tiempo estimado (RF-CFG-04, SUP-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('fee', 10, 2);
            $table->decimal('min_order', 10, 2)->default(0);
            $table->unsignedSmallInteger('eta_minutes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        DB::statement('ALTER TABLE delivery_zones ADD CONSTRAINT delivery_zones_amounts_check CHECK (fee >= 0 AND min_order >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
