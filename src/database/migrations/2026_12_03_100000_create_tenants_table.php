<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restaurantes (tenants) de la plataforma. Cada uno se atiende en
 * su subdominio {slug}.CENTRAL_DOMAIN (RF-TEN-02, RF-TEN-04).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_paused')->default(false);
            $table->boolean('accepts_delivery')->default(true);
            $table->boolean('accepts_pickup')->default(true);
            $table->boolean('accepts_cash')->default(true);
            $table->boolean('accepts_card')->default(true);
            $table->unsignedSmallInteger('prep_time_minutes')->default(20);
            $table->decimal('pickup_min_order', 10, 2)->default(0);
            $table->unsignedInteger('order_sequence')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
