<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opciones de un grupo, con su precio adicional (RF-MEN-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modifier_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        // RN-72: precio de una opción ≥ 0.
        DB::statement('ALTER TABLE modifier_options ADD CONSTRAINT modifier_options_price_check CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('modifier_options');
    }
};
