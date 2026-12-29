<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CompanyReportController;
use App\Http\Middleware\AuthGates;
use App\Http\Middleware\VerificationMiddleware;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RefreshWeeklyStatementTest extends TestCase
{
    private const URL = '/admin/company-reports/refresh-statement';
    private const INPUT = ['driver_id'=>1, 'week_id'=>1, 'before'=>-50.42, 'after'=>249.15];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:', 'database.connections.sqlite.url'=>null]);
        DB::purge('sqlite');
        DB::unprepared(<<<'SQL'
            CREATE TABLE drivers(id INTEGER PRIMARY KEY, company_id INTEGER, deleted_at DATETIME);
            INSERT INTO drivers VALUES (1,1,NULL);
            CREATE TABLE tvde_weeks(id INTEGER PRIMARY KEY, start_date DATE, deleted_at DATETIME);
            INSERT INTO tvde_weeks VALUES (1,'2026-12-21',NULL);
            CREATE TABLE receipts(id INTEGER PRIMARY KEY, driver_id INTEGER, tvde_week_id INTEGER, paid INTEGER, deleted_at DATETIME);
            CREATE TABLE drivers_balances(id INTEGER PRIMARY KEY, driver_id INTEGER, tvde_week_id INTEGER, value REAL, last_balance REAL, new_balance REAL, manual_status TEXT, updated_at DATETIME, deleted_at DATETIME);
            INSERT INTO drivers_balances VALUES(1,1,1,-50.42,0,-50.42,NULL,NULL,NULL);
            CREATE TABLE current_accounts(id INTEGER PRIMARY KEY, driver_id INTEGER, tvde_week_id INTEGER, data TEXT, updated_at DATETIME, deleted_at DATETIME);
            INSERT INTO current_accounts VALUES(1,1,1,'{"bolt":{"bolt_net":0},"total":-50.42}',NULL,NULL);
            CREATE TABLE tvde_operators(id INTEGER PRIMARY KEY, name TEXT, deleted_at DATETIME);
            INSERT INTO tvde_operators VALUES (3,'POP',NULL);
            CREATE TABLE tvde_activities(id INTEGER PRIMARY KEY, tvde_week_id INTEGER, company_id INTEGER, tvde_operator_id INTEGER, driver_code TEXT, gross REAL, net REAL, tips REAL, created_at DATETIME, updated_at DATETIME, deleted_at DATETIME);
        SQL);
        $this->withoutMiddleware([AuthGates::class,VerificationMiddleware::class]);
        $admin = \Mockery::mock(User::class)->makePartial();
        $admin->id = 10;
        $admin->shouldReceive('hasRole')->with('Admin')->andReturn(true);
        $this->actingAs($admin)->withSession(['company_id'=>1,'tvde_week_id'=>1]);
        Gate::before(fn () => true);
        $this->app->instance(CompanyReportController::class, new class extends CompanyReportController {
            public function getWeekReport($company_id, $tvde_week_id)
            {
                return ['drivers'=>collect([(object)['id'=>1,'total'=>249.15,'earnings'=>collect(['bolt'=>['bolt_net'=>318.37]])]])];
            }
        });
    }

    public function test_reconciles_both_records_and_rejects_replay_and_stale_values(): void
    {
        $this->postJson(self::URL,['after'=>500]+self::INPUT)->assertUnprocessable();
        $this->postJson(self::URL,self::INPUT)->assertRedirect();
        $this->assertDatabaseHas('drivers_balances',['value'=>249.15,'new_balance'=>249.15]);
        $data = json_decode(DB::table('current_accounts')->value('data'), true);
        $this->assertEquals(318.37, $data['bolt']['bolt_net']);
        $this->assertEquals(249.15, $data['total']);
        $this->postJson(self::URL,self::INPUT)->assertUnprocessable();
    }

    public function test_charge_groups_enforce_direction_value_week_and_company(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE tvde_weeks ADD COLUMN end_date DATE;
            UPDATE tvde_weeks SET end_date='2026-12-27';
            CREATE TABLE adjustments(id INTEGER PRIMARY KEY, category TEXT, name TEXT, type TEXT, amount REAL, company_id INTEGER,
                start_date DATE, end_date DATE, fleet_management INTEGER, company_expense INTEGER, affects_vehicle_profitability INTEGER,
                created_at DATETIME, updated_at DATETIME, deleted_at DATETIME);
            CREATE TABLE adjustment_driver(adjustment_id INTEGER, driver_id INTEGER);
            INSERT INTO drivers VALUES (2,2,NULL);
        SQL);
        $url = '/admin/driver-charges';
        $wash = ['driver_id'=>1,'week_id'=>1,'category'=>'lavagens_bonificadas','washes'=>10];
        $this->postJson($url,['driver_id'=>2]+$wash)->assertNotFound();
        $this->postJson($url,['washes'=>6]+$wash)->assertUnprocessable();
        $this->postJson($url,$wash)->assertRedirect();
        $this->postJson($url,$wash)->assertUnprocessable();
        $this->assertDatabaseHas('adjustments',['amount'=>10,'type'=>'refund','end_date'=>'2026-12-27']);
        $return = ['driver_id'=>1,'week_id'=>1,'category'=>'devolucao_antecipada','amount'=>1];
        $this->postJson($url,$return)->assertRedirect();
        $this->assertDatabaseHas('adjustments',['amount'=>200,'type'=>'deduct','start_date'=>'2026-12-21']);
        DB::table('receipts')->insert(['driver_id'=>1,'tvde_week_id'=>1,'paid'=>1]);
        $this->deleteJson('/admin/adjustments/1')->assertUnprocessable();
        $this->postJson($url,$return)->assertUnprocessable();
        $this->assertDatabaseCount('adjustment_driver',2);
    }

    public function test_pop_and_paid_guards(): void
    {
        $url = '/admin/tvde-activities/pop';
        $pop = ['driver_id'=>1,'tvde_week_id'=>1,'gross'=>'12.50','net'=>'10.61','tips'=>0];
        $this->postJson($url,$pop)->assertRedirect();
        $this->postJson($url,$pop)->assertUnprocessable();
        $this->assertDatabaseHas('tvde_activities',['driver_code'=>'POP-1','net'=>10.61]);
        DB::table('receipts')->insert(['driver_id'=>1,'tvde_week_id'=>1,'paid'=>1]);
        $this->postJson(self::URL,self::INPUT)->assertUnprocessable();
        $this->assertDatabaseHas('drivers_balances',['new_balance'=>-50.42]);
    }
}
