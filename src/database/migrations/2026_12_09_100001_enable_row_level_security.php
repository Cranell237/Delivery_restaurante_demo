<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Row Level Security (caso práctico U3 T4): defensa en profundidad del
 * aislamiento por restaurante, ahora también dentro de PostgreSQL.
 *
 * - Rol "delivery_tenant": NOLOGIN, sin superusuario ni BYPASSRLS, solo DML.
 *   El usuario de la app (superusuario, que ignora RLS) hace SET ROLE a este
 *   rol mientras atiende la petición de un restaurante (DatabaseTenantContext).
 * - Una política por tabla con tenant_id: solo filas cuyo tenant_id coincide
 *   con app.current_tenant (USING para leer, WITH CHECK para escribir).
 *
 * Consola, migraciones, seeders y cola siguen con el usuario normal.
 */
return new class extends Migration
{
    /**
     * Tablas con tenant_id (docs/05-modelo-de-datos.md). "tenants" no lleva
     * política: el middleware la lee para resolver el subdominio.
     */
    private const TABLES = [
        'users', 'business_hours', 'delivery_zones', 'categories', 'products',
        'modifier_groups', 'modifier_options', 'addresses', 'orders', 'order_items',
        'order_item_options', 'payments', 'order_status_histories',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $role = config('delivery.rls.role');
        $setting = config('delivery.rls.setting');

        // El rol es del clúster (lo comparten delivery_demo y delivery_test).
        DB::statement("DO $$ BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '{$role}') THEN
                CREATE ROLE {$role} NOLOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
            END IF;
        END $$");

        // Para que el usuario de la app pueda hacer SET ROLE aunque no fuera superusuario.
        DB::statement("GRANT {$role} TO CURRENT_USER");

        // Solo datos (sin DDL); también para las tablas que creen migraciones futuras.
        DB::statement("GRANT USAGE ON SCHEMA public TO {$role}");
        DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$role}");
        DB::statement("GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO {$role}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$role}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO {$role}");

        // NULLIF: sin valor fijado la expresión es NULL y no coincide ninguna fila.
        $condition = "tenant_id = NULLIF(current_setting('{$setting}', true), '')::bigint";

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_isolation ON {$table} USING ({$condition}) WITH CHECK ({$condition})");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $role = config('delivery.rls.role');

        foreach (self::TABLES as $table) {
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM {$role}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM {$role}");
        DB::statement("REVOKE ALL ON ALL TABLES IN SCHEMA public FROM {$role}");
        DB::statement("REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM {$role}");
        DB::statement("REVOKE USAGE ON SCHEMA public FROM {$role}");
        // El rol se conserva: es del clúster y puede usarlo la otra base (delivery_test).
    }
};
