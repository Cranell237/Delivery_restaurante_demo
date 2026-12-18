<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Datos de demostración del despliegue (DEMO_DATA=true). Solo actúa sobre una base
 * vacía: al volver a levantar los contenedores no toca lo que ya existe.
 */
#[Signature('delivery:demo')]
#[Description('Carga los restaurantes y usuarios demo si la base está vacía')]
class SeedDemoData extends Command
{
    public function handle(): int
    {
        if (! config('delivery.demo_data')) {
            $this->info('DEMO_DATA=false: no se cargan datos de demostración.');

            return self::SUCCESS;
        }

        if (Tenant::exists()) {
            $this->info('La base ya tiene restaurantes: se conservan los datos existentes.');

            return self::SUCCESS;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
