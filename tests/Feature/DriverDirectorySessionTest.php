<?php

namespace Tests\Feature;

use App\Http\Controllers\FormSessionController;
use App\Http\Middleware\AuthGates;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class DriverDirectorySessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        DB::unprepared("
            CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, state_id INTEGER, name TEXT, deleted_at TEXT, updated_at TEXT);
            INSERT INTO drivers (id,company_id,state_id,name) VALUES (1,1,1,'A'),(2,1,2,'B'),(3,1,1,'C'),(4,2,1,'D');
            CREATE TABLE vehicle_items (id INTEGER PRIMARY KEY, driver_id INTEGER, deleted_at TEXT);
            INSERT INTO vehicle_items VALUES (1,1,NULL),(2,NULL,NULL),(3,4,NULL);
            CREATE TABLE vehicle_usages (driver_id INTEGER, vehicle_item_id INTEGER, start_date TEXT, end_date TEXT, usage_exceptions TEXT, deleted_at TEXT);
            INSERT INTO vehicle_usages VALUES (2,2,'2020-01-01',NULL,'usage',NULL),(3,2,'2020-01-01','2021-01-01','usage',NULL),(4,2,'2020-01-01',NULL,'usage',NULL);
        ");
    }

    public function test_combined_filters_respect_company_and_ended_assignments(): void
    {
        $ids = fn ($state, $assignment) => Driver::where('company_id', 1)->directoryFilters($state, $assignment)->orderBy('id')->pluck('id')->all();
        $this->assertSame([1,2,3], $ids(null, null));
        $this->assertSame([1,2], $ids(null, 'with'));
        $this->assertSame([2], $ids('2', 'with'));
        $this->assertSame([3], $ids('1', 'without'));
        $this->assertSame([1,3], $ids('1', null));
    }

    public function test_only_state_changes_for_legacy_driver_and_other_company_is_denied(): void
    {
        $this->withoutMiddleware(AuthGates::class);
        $user = new class extends User {
            public function getIsAdminAttribute() { return false; }
        };
        $user->id = 6;
        $user->verified = true;
        $user->setRelation('company', (object) ['id' => 1]);
        $this->actingAs($user)->withSession(['company_id' => 1]);
        Gate::define('driver_edit', fn () => true);
        $this->patch('/admin/drivers/1/deactivate', ['name' => 'bad', 'company_id' => 2])->assertRedirect(route('admin.drivers.index'));
        $this->assertDatabaseHas('drivers', ['id' => 1, 'state_id' => 2, 'name' => 'A', 'company_id' => 1, 'deleted_at' => null]);
        $this->patch('/admin/drivers/4/deactivate')->assertForbidden();
        Gate::define('driver_edit', fn () => false);
        $this->patch('/admin/drivers/3/deactivate')->assertForbidden();
    }

    public function test_stale_forms_never_execute_and_get_a_recovery_path(): void
    {
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
            protected function runningUnitTests() { return false; }
        });
        $this->post('/login', ['_token' => 'stale'])->assertRedirect(route('login'))->assertSessionHas('message');
        $this->post('/admin/receipts', ['_token' => 'stale'])->assertRedirect(route('login'));
        $this->postJson('/admin/receipts/media', ['_token' => 'stale'])->assertStatus(419)->assertJsonStructure(['errors' => ['file']]);
        $this->post('/admin/drivers', ['_token' => 'stale'])->assertStatus(419);
    }

    public function test_session_check_returns_current_token_and_distinguishes_driver_switches(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-session-check')->assertSee('/form-session');
        $this->get('/form-session')->assertNotFound();
        $check = $this->getJson('/form-session', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJson(['context' => 'guest']);
        $this->assertSame(session()->token(), $check->json('token'));
        $this->assertStringContainsString('no-store', $check->headers->get('Cache-Control'));
        $this->actingAs((new User)->forceFill(['id' => 5]))->withSession(['driver_id' => 1]);
        $first = FormSessionController::context();
        session(['driver_id' => 2]);
        $this->assertNotSame($first, FormSessionController::context());
    }
}
