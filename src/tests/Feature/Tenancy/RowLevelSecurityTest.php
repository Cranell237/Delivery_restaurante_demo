<?php

namespace Tests\Feature\Tenancy;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\DatabaseTenantContext;
use App\Tenancy\TenantManager;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Row Level Security de PostgreSQL (caso práctico U3 T4): aunque una consulta
 * se salte el global scope de Eloquent, la base de datos no entrega ni acepta
 * filas de otro restaurante.
 */
class RowLevelSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $pizzeria;

    private Tenant $sushi;

    private DatabaseTenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pizzeria = Tenant::factory()->create(['slug' => 'pizzeria']);
        $this->sushi = Tenant::factory()->create(['slug' => 'sushi']);
        Order::factory()->for($this->pizzeria)->count(2)->create();
        Order::factory()->for($this->sushi)->count(3)->create();

        $this->context = app(DatabaseTenantContext::class);
    }

    private function rawCount(string $table): int
    {
        return (int) DB::scalar("select count(*) from {$table}");
    }

    public function test_every_table_with_tenant_id_has_a_policy_and_the_role_has_no_privileges(): void
    {
        $tables = collect(DB::select("select table_name from information_schema.columns where column_name = 'tenant_id' and table_schema = 'public'"))
            ->pluck('table_name')->sort()->values()->all();
        $withPolicy = collect(DB::select("select tablename from pg_policies where policyname = 'tenant_isolation'"))
            ->pluck('tablename')->sort()->values()->all();

        $this->assertSame($tables, $withPolicy);

        $role = DB::selectOne('select rolsuper, rolbypassrls, rolcanlogin from pg_roles where rolname = ?', [config('delivery.rls.role')]);
        $this->assertFalse($role->rolsuper);
        $this->assertFalse($role->rolbypassrls);
        $this->assertFalse($role->rolcanlogin);
    }

    public function test_raw_sql_only_sees_rows_of_the_current_tenant(): void
    {
        $this->assertSame(5, $this->rawCount('orders'));

        $this->context->run($this->pizzeria, function () {
            $this->assertSame(2, $this->rawCount('orders'));
            $this->assertSame(2, Order::withoutGlobalScopes()->count());
            $this->assertSame([$this->pizzeria->id], Order::withoutGlobalScopes()->distinct()->pluck('tenant_id')->all());
        });

        $this->context->run($this->sushi, fn () => $this->assertSame(3, $this->rawCount('orders')));

        // Fuera de la petición (consola, cola) se vuelve al usuario normal.
        $this->assertSame(5, $this->rawCount('orders'));
    }

    public function test_writing_rows_of_another_tenant_is_rejected_by_postgres(): void
    {
        $foreignOrder = Order::withoutGlobalScopes()->where('tenant_id', $this->sushi->id)->first();
        $category = $this->sushi->categories()->create(['name' => 'Rolls', 'position' => 0, 'is_active' => true]);

        $this->context->run($this->pizzeria, function () use ($foreignOrder, $category) {
            // UPDATE/DELETE sobre filas ajenas: PostgreSQL ni las ve.
            $this->assertSame(0, DB::update('update orders set notes = ? where id = ?', ['hackeado', $foreignOrder->id]));
            $this->assertSame(0, DB::delete('delete from orders where id = ?', [$foreignOrder->id]));

            // INSERT con tenant_id ajeno: lo rechaza el WITH CHECK de la política.
            try {
                DB::transaction(fn () => Product::withoutGlobalScopes()->create([
                    'tenant_id' => $this->sushi->id, 'category_id' => $category->id, 'name' => 'Intruso', 'price' => '1.00',
                ]));
                $this->fail('PostgreSQL debió rechazar el INSERT');
            } catch (QueryException $e) {
                $this->assertStringContainsString('row-level security', $e->getMessage());
            }
        });

        $this->assertNull($foreignOrder->refresh()->notes);
    }

    public function test_context_is_cleared_even_when_the_request_fails(): void
    {
        try {
            $this->context->run($this->pizzeria, fn () => throw new RuntimeException('falló'));
        } catch (RuntimeException) {
        }

        $this->assertFalse($this->context->active());
        $this->assertNotSame(config('delivery.rls.role'), DB::scalar('select current_user'));
        $this->assertSame(5, $this->rawCount('orders'));
    }

    public function test_web_and_api_requests_run_under_rls_and_central_does_not(): void
    {
        $probe = fn () => response()->json([
            'user' => DB::scalar('select current_user'),
            'tenant' => DB::scalar("select current_setting('app.current_tenant', true)"),
            'orders' => DB::scalar('select count(*) from orders'),
        ]);
        Route::middleware('web')->get('/_rls-probe', $probe);
        Route::middleware(['api', 'auth:sanctum', 'api.tenant'])->get('/api/_rls-probe', $probe);
        $role = config('delivery.rls.role');

        $this->onTenant($this->pizzeria)->get('/_rls-probe')
            ->assertJson(['user' => $role, 'tenant' => (string) $this->pizzeria->id, 'orders' => 2]);

        // URL absoluta: una relativa reusaría la raíz (subdominio) de la petición anterior.
        $this->onCentral()->get('http://'.config('app.central_domain').'/_rls-probe')
            ->assertJsonPath('orders', 5)
            ->assertJsonMissing(['user' => $role]);

        $token = User::factory()->for($this->sushi)->customer()->create()->createToken('t')->plainTextToken;
        app(TenantManager::class)->forget();
        $this->getJson('http://'.config('app.central_domain').'/api/_rls-probe', ['Authorization' => "Bearer {$token}"])
            ->assertJson(['user' => $role, 'tenant' => (string) $this->sushi->id, 'orders' => 3]);

        // Terminada la petición, la conexión vuelve al usuario normal.
        $this->assertSame(5, $this->rawCount('orders'));
    }
}
