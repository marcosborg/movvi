<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthGates;
use App\Http\Middleware\VerificationMiddleware;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseFinanceTest extends TestCase
{
    private const API = '/api/v1/finance/expenses/';
    private array $weekly = [
        'company_id'=>1, 'name'=>'Seguro', 'weekly_value'=>'10.01', 'qty'=>1, 'recurrence'=>'weekly',
        'start_date'=>'2026-12-01', 'end_date'=>'2026-12-31', 'due_date'=>'2026-12-14',
        'payment_status'=>'pending', 'supplier_tax_id'=>'001234567', 'document_number'=>'FT 12/001',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:', 'database.connections.sqlite.url'=>null]);
        DB::purge('sqlite');
        Storage::fake('local');
        $this->withoutMiddleware([AuthGates::class, VerificationMiddleware::class]);
        DB::unprepared(<<<'SQL'
            CREATE TABLE companies(id INTEGER PRIMARY KEY, user_id INTEGER, deleted_at DATETIME);
            INSERT INTO companies VALUES (1,10,NULL),(2,20,NULL);
            CREATE TABLE vehicle_items(id INTEGER PRIMARY KEY, license_plate TEXT NOT NULL, company_id INTEGER, vehicle_brand_id INTEGER, vehicle_model_id INTEGER, year TEXT, suspended INTEGER, is_service_vehicle INTEGER, created_at DATETIME, updated_at DATETIME, deleted_at DATETIME);
            CREATE TABLE vehicle_expenses(id INTEGER PRIMARY KEY, vehicle_item_id INTEGER, expense_type TEXT, supplier TEXT, document_number TEXT, date DATE, value REAL, vat REAL, created_at DATETIME, updated_at DATETIME, deleted_at DATETIME);
            CREATE TABLE company_expenses(id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, weekly_value REAL, qty INTEGER, recurrence TEXT, start_date DATE, end_date DATE, due_date DATE, payment_status TEXT, created_at DATETIME, updated_at DATETIME, deleted_at DATETIME);
            CREATE TABLE media(id INTEGER PRIMARY KEY, model_id INTEGER, model_type TEXT, collection_name TEXT, order_column INTEGER);
            CREATE TABLE user_alerts(id INTEGER PRIMARY KEY, alert_text TEXT, alert_link TEXT, created_at DATETIME, updated_at DATETIME);
            CREATE TABLE user_user_alert(user_id INTEGER, user_alert_id INTEGER, read INTEGER DEFAULT 0);
            CREATE TABLE cards(id INTEGER PRIMARY KEY, vehicle_item_id INTEGER, updated_at DATETIME, deleted_at DATETIME);
        SQL);
        (require database_path('migrations/2026_12_28_120000_add_expense_reconciliation.php'))->up();
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 10;
        $user->shouldReceive('getForeignKey')->andReturn('user_id');
        $user->shouldReceive('hasRole')->with('Admin')->andReturn(false);
        $this->actingAs($user)->withSession(['company_id'=>1]);
        Gate::before(fn () => true);
    }

    public function test_missing_file_and_incremental_link(): void
    {
        $this->postJson('/admin/company-expenses',$this->weekly)->assertRedirect();
        $this->postJson('/admin/company-expenses',$this->weekly)->assertRedirect();
        $this->getJson('/admin/company-expenses/1/invoice')->assertNotFound();
        $this->travel(2)->minutes();
        $this->putJson(self::API.'company/1/link',['company_id'=>1,'conta_azul_id'=>'ca-10'])->assertOk();
        $this->getJson(self::API.'company?company_id=1&updated_since='.urlencode(now()->subMinute()->toDateTimeString()))
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.conta_azul_id','ca-10');
    }

    public function test_private_invoice_and_reconciliation(): void
    {
        $invoice = UploadedFile::fake()->createWithContent('ft.pdf', "%PDF-1.4\n%%EOF");
        $this->postJson('/admin/company-expenses', $this->weekly + ['invoice'=>$invoice])->assertRedirect();
        $url = self::API.'company?company_id=1';
        $row = $this->getJson($url)->assertOk()->assertJsonPath('data.0.supplier_tax_id','001234567')
            ->assertJsonPath('data.0.source_id','movvi:company-expense:1')
            ->assertJsonPath('data.0.document_number','FT 12/001')->json('data.0');
        $file = $row['attachments'][0];
        $this->assertSame("%PDF-1.4\n%%EOF", $this->get($file)->assertOk()->streamedContent());
        $this->getJson(str_replace('company_id=1','company_id=2',$file))->assertForbidden();
        $this->putJson('/admin/company-expenses/1', ['document_number'=>'FT 12/2'] + $this->weekly)->assertRedirect();
        $this->get('/admin/company-expenses/1/invoice')->assertOk();
        $link = self::API.'company/1/link';
        $data = ['company_id'=>1,'conta_azul_id'=>'ca-10'];
        $this->putJson($link,$data)->assertOk();
        $this->putJson($link,$data)->assertOk();
        $this->putJson($link,['conta_azul_id'=>'other']+$data)->assertConflict();
        $this->postJson('/admin/company-expenses',$this->weekly)->assertRedirect();
        $this->putJson(self::API.'company/2/link',$data)->assertConflict();
        $this->getJson($url.'&per_page=1')->assertJsonPath('data.0.conta_azul_id','ca-10')
            ->assertJsonPath('meta.next_after_id',1)->assertJsonPath('data.0.document_number','FT 12/2');
        $this->getJson($url.'&after_id=1')->assertJsonPath('data.0.attachments',[]);
        $this->assertDatabaseCount('expense_links',1);
        $this->postJson('/admin/company-expenses', ['company_id'=>2]+$this->weekly)->assertForbidden();
    }

    public function test_weekly_alert_is_once_per_due_date(): void
    {
        foreach (['paid','pending','cancelled'] as $status) {
            $this->postJson('/admin/company-expenses', ['payment_status'=>$status]+$this->weekly)->assertRedirect();
        }
        foreach ([6=>0,7=>1,8=>1,14=>2,21=>3,28=>3] as $day=>$count) {
            $this->travelTo(now()->setDate(2026,12,$day));
            $this->artisan('expenses:remind')->assertSuccessful();
            $this->artisan('expenses:remind')->assertSuccessful();
            $this->assertDatabaseCount('user_alerts',$count);
        }
        $this->assertDatabaseHas('user_user_alert',['user_id'=>10]);
    }

    public function test_vehicle_and_general_fleet_expense(): void
    {
        $data = ['expense_type'=>'Seguro','date'=>'2026-12-01','value'=>10,'vat'=>23,
            'supplier_tax_id'=>'PT123456789','document_number'=>'FT 01'];
        $this->postJson('/admin/vehicle-expenses',$data)->assertJsonValidationErrors('vehicle_item_id');
        $this->postJson('/admin/vehicle-expenses',['general_fleet'=>1]+$data)->assertRedirect();
        $car = ['company_id'=>1,'year'=>'2025','vehicle_brand_id'=>1,'vehicle_model_id'=>1];
        $this->postJson('/admin/vehicle-items',$car)->assertJsonValidationErrors('license_plate');
        $car['vin']='wp0zzz99zts392124';
        $this->postJson('/admin/vehicle-items',$car)->assertRedirect();
        $this->assertDatabaseHas('vehicle_items',['vin'=>strtoupper($car['vin']),'suspended'=>1]);
        $this->postJson('/admin/vehicle-items',$car)->assertJsonValidationErrors('vin');
        $this->postJson('/admin/vehicle-expenses',['vehicle_item_id'=>1]+$data)->assertRedirect();
        $this->postJson('/admin/vehicle-expenses',['vehicle_item_id'=>1,'general_fleet'=>1]+$data)->assertUnprocessable();
        $url = self::API.'vehicle?company_id=1';
        $this->getJson($url)->assertOk()->assertJsonCount(2,'data')->assertJsonPath('data.0.vehicle_id',null)
            ->assertJsonPath('data.1.vin',strtoupper($car['vin']))->assertJsonPath('data.1.document_number','FT 01');
        $this->putJson('/admin/vehicle-items/1',['license_plate'=>'AA-01-BC','suspended'=>0]+$car)->assertRedirect();
        $this->getJson($url)->assertJsonPath('data.1.vehicle_id',1)->assertJsonPath('data.1.license_plate','AA-01-BC');
    }
}
