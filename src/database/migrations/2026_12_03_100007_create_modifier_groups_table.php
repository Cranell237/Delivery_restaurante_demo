<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grupos de modificadores de un producto, p. ej. "Tamaño" (1..1) o "Extras" (0..3) (RF-MEN-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('min_select')->default(0);
            $table->unsignedSmallInteger('max_select')->default(1);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // RN-73: 0 ≤ min ≤ max y max ≥ 1.
        DB::statement('ALTER TABLE modifier_groups ADD CONSTRAINT modifier_groups_select_check CHECK (min_select >= 0 AND max_select >= 1 AND min_select <= max_select)');
    }

    public function down(): void
    {
        Schema::dropIfExists('modifier_groups');
    }
};
