<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CarHire;
use App\Models\ContractTemplate;
use App\Models\Driver;
use App\Models\Document;
use App\Models\VehicleBrand;
use App\Models\VehicleItem;
use App\Models\VehicleModel;
use App\Models\VehicleUsage;
use App\Services\Contracts\ContractGenerationService;
use App\Services\Contracts\DefaultContractTemplate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContractGenerationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        $this->app['db']->purge('sqlite');

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('vat')->nullable();
            $table->string('tvde_license')->nullable();
            $table->string('address')->nullable();
            $table->string('zip')->nullable();
            $table->string('location')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('driver_vat')->nullable();
            $table->string('citizen_card')->nullable();
            $table->string('driver_license')->nullable();
            $table->string('tvde_certificate_number')->nullable();
            $table->string('address')->nullable();
            $table->string('zip')->nullable();
            $table->string('city')->nullable();
            $table->string('iban')->nullable();
            $table->string('license_plate')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('vehicle_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id');
            $table->date('citizen_card_expires_at')->nullable();
            $table->date('tvde_driver_certificate_expires_at')->nullable();
            $table->date('criminal_record_expires_at')->nullable();
            $table->date('driving_license_expires_at')->nullable();
            $table->date('passport_expires_at')->nullable();
            $table->date('residence_permit_expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('vehicle_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('vehicle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->nullable();
            $table->foreignId('vehicle_brand_id')->nullable();
            $table->foreignId('vehicle_model_id')->nullable();
            $table->string('license_plate');
            $table->unsignedInteger('year')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('vehicle_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id');
            $table->foreignId('vehicle_item_id');
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable();
            $table->string('usage_exceptions')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('car_hires', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('driver_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('contract_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('version');
            $table->longText('content');
            $table->boolean('is_active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('admin_contracts', function (Blueprint $table) {
            $table->id();
            $table->integer('number');
            $table->foreignId('driver_id');
            $table->foreignId('contract_template_id')->nullable();
            $table->unsignedInteger('template_version')->nullable();
            $table->longText('source_content')->nullable();
            $table->longText('rendered_content')->nullable();
            $table->longText('data_snapshot')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->date('signed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_generates_an_immutable_versioned_snapshot_from_the_driver_page_data(): void
    {
        $company = Company::create([
            'name' => 'Empresa TVDE',
            'vat' => '515025712',
            'tvde_license' => 'TVDE-12345',
        ]);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Motorista Um',
            'email' => 'motorista@example.test',
            'phone' => '910000000',
            'driver_vat' => '245123456',
            'citizen_card' => '12345678',
            'driver_license' => 'P-123456',
            'tvde_certificate_number' => 'CMTVDE-98765',
            'address' => 'Rua Um',
            'zip' => '4000-001',
            'city' => 'Porto',
            'iban' => 'PT50000000000000000000000',
        ]);
        $brand = VehicleBrand::create(['name' => 'MG']);
        $model = VehicleModel::create(['name' => 'ZS']);
        $vehicle = VehicleItem::create([
            'driver_id' => $driver->id,
            'vehicle_brand_id' => $brand->id,
            'vehicle_model_id' => $model->id,
            'license_plate' => 'AA-00-AA',
            'year' => 2026,
        ]);
        VehicleUsage::create([
            'driver_id' => $driver->id,
            'vehicle_item_id' => $vehicle->id,
            'start_date' => now()->subDay(),
            'usage_exceptions' => 'usage',
        ]);
        $template = ContractTemplate::create([
            'name' => 'Contrato TVDE',
            'version' => 3,
            'content' => 'Contrato {{contract.number}} — {{driver.name}} — {{vehicle.license_plate}}',
            'is_active' => true,
        ]);
        Document::create([
            'driver_id' => $driver->id,
            'citizen_card_expires_at' => '2030-12-31',
            'tvde_driver_certificate_expires_at' => '2031-11-30',
            'driving_license_expires_at' => '2032-10-29',
        ]);

        $contract = app(ContractGenerationService::class)->generate($driver, $template);

        $this->assertSame(1, $contract->number);
        $this->assertSame(3, $contract->template_version);
        $this->assertSame('Contrato 1 — Motorista Um — AA-00-AA', $contract->rendered_content);
        $this->assertSame('AA-00-AA', $contract->data_snapshot['vehicle.license_plate']);
        $this->assertSame('TVDE-12345', $contract->data_snapshot['company.tvde_license']);
        $this->assertSame('CMTVDE-98765', $contract->data_snapshot['driver.tvde_certificate_number']);
        $this->assertSame('2030-12-31', $contract->data_snapshot['documents.citizen_card_expires_at']);
        $this->assertSame($template->content, $contract->source_content);

        $template->update(['content' => 'Texto alterado']);
        $this->assertSame('Contrato 1 — Motorista Um — AA-00-AA', $contract->fresh()->rendered_content);
    }

    public function test_it_refuses_to_generate_without_the_operator_tvde_license(): void
    {
        $company = Company::create(['name' => 'Empresa TVDE', 'vat' => '515025712']);
        $driver = Driver::create(['company_id' => $company->id, 'name' => 'Motorista Sem Licença']);

        $this->expectException(ValidationException::class);

        app(ContractGenerationService::class)->generate($driver);
    }

    public function test_it_lists_missing_contract_data_before_generation(): void
    {
        $company = Company::create([
            'name' => 'Empresa TVDE',
            'vat' => '515025712',
            'tvde_license' => 'TVDE-12345',
        ]);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Motorista Incompleto',
            'email' => 'motorista@example.test',
        ]);

        try {
            app(ContractGenerationService::class)->generate($driver);
            $this->fail('Expected incomplete contract data to be rejected.');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['contract_data'][0];
            $this->assertStringContainsString('telefone', $message);
            $this->assertStringContainsString('NIF', $message);
            $this->assertStringContainsString('certificado de motorista TVDE', $message);
            $this->assertStringContainsString('morada', $message);
            $this->assertStringNotContainsString('IBAN', $message);
        }
    }

    public function test_iban_is_optional_and_the_default_contract_omits_an_empty_iban_clause(): void
    {
        $company = Company::create([
            'name' => 'Empresa TVDE',
            'vat' => '515025712',
            'tvde_license' => 'TVDE-12345',
        ]);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Motorista Sem Iban',
            'email' => 'sem-iban@example.test',
            'phone' => '910000001',
            'driver_vat' => '245123457',
            'citizen_card' => '12345679',
            'driver_license' => 'P-123457',
            'tvde_certificate_number' => 'CMTVDE-98766',
            'address' => 'Rua Dois',
            'zip' => '4000-002',
            'city' => 'Porto',
        ]);

        $contract = app(ContractGenerationService::class)->generate($driver);

        $this->assertSame('', $contract->data_snapshot['driver.iban_clause']);
        $this->assertStringNotContainsString('com IBAN ,', $contract->rendered_content);
    }

    public function test_it_activates_the_new_default_template_without_changing_the_old_version(): void
    {
        $old = ContractTemplate::create([
            'name' => DefaultContractTemplate::NAME,
            'version' => 1,
            'content' => 'Modelo antigo',
            'is_active' => true,
        ]);

        $active = app(ContractGenerationService::class)->activeTemplate();

        $this->assertSame(DefaultContractTemplate::VERSION, $active->version);
        $this->assertSame(DefaultContractTemplate::content(), $active->content);
        $this->assertTrue($active->is_active);
        $this->assertFalse($old->fresh()->is_active);
        $this->assertSame('Modelo antigo', $old->fresh()->content);
    }

    public function test_default_contract_uses_the_active_weekly_cedencia_value(): void
    {
        $company = Company::create([
            'name' => 'Empresa TVDE',
            'vat' => '515025712',
            'tvde_license' => 'TVDE-12345',
        ]);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Alexandre Moreira',
            'email' => 'alexandre@example.test',
            'phone' => '910000002',
            'driver_vat' => '245123458',
            'citizen_card' => '12345680',
            'driver_license' => 'P-123458',
            'tvde_certificate_number' => 'CMTVDE-98767',
            'address' => 'Rua Três',
            'zip' => '4000-003',
            'city' => 'Porto',
        ]);
        CarHire::create([
            'name' => 'Cedência semanal',
            'amount' => 320,
            'start_date' => now()->subWeek()->format(config('panel.date_format')),
            'driver_id' => $driver->id,
        ]);

        $contract = app(ContractGenerationService::class)->generate($driver);

        $this->assertSame('320,00 €', $contract->data_snapshot['driver.weekly_cedencia']);
        $this->assertStringContainsString('320,00 € por semana', $contract->rendered_content);
    }

    public function test_contract_overrides_fill_validities_vehicle_year_and_commission_terms(): void
    {
        $company = Company::create([
            'name' => 'Empresa TVDE',
            'vat' => '515025712',
            'tvde_license' => 'TVDE-12345',
        ]);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Jorge Cabral',
            'email' => 'jorge@example.test',
            'phone' => '910000003',
            'driver_vat' => '245123459',
            'citizen_card' => '12345681',
            'driver_license' => 'P-123459',
            'tvde_certificate_number' => 'CMTVDE-98768',
            'address' => 'Rua Quatro',
            'zip' => '4000-004',
            'city' => 'Porto',
        ]);
        $vehicle = VehicleItem::create([
            'driver_id' => $driver->id,
            'license_plate' => 'CC-22-CC',
        ]);
        VehicleUsage::create([
            'driver_id' => $driver->id,
            'vehicle_item_id' => $vehicle->id,
            'start_date' => now()->subDay(),
            'usage_exceptions' => 'usage',
        ]);

        $contract = app(ContractGenerationService::class)->generate($driver, null, [
            'weekly_cedencia' => null,
            'commission_percent' => 12.5,
            'identification_type' => 'BI',
            'vehicle_year' => 2024,
            'document_expiries' => [
                'citizen_card_expires_at' => '31/12/2030',
                'tvde_driver_certificate_expires_at' => '30/11/2031',
                'driving_license_expires_at' => '29/10/2032',
            ],
        ]);

        $this->assertSame('2024', (string) $contract->data_snapshot['vehicle.year']);
        $this->assertSame('12,50 %', $contract->data_snapshot['driver.commission_percent']);
        $this->assertSame('BI', $contract->data_snapshot['driver.identification_type']);
        $this->assertSame('31/12/2030', $contract->data_snapshot['documents.citizen_card_expires_at']);
        $this->assertStringContainsString('comissão de gestão e cedência de viatura de 12,50 %', $contract->rendered_content);
        $this->assertStringContainsString('Não é devido um valor semanal fixo', $contract->rendered_content);
        $this->assertStringContainsString('<th>Ano</th><td>2024</td>', $contract->rendered_content);
        $this->assertStringNotContainsString('Passaporte (quando aplicável)', $contract->rendered_content);
    }

    private function registrationData(): array
    {
        (require database_path('migrations/2026_12_23_090000_add_contract_defaults_to_drivers.php'))->up();
        Schema::table('drivers', function (Blueprint $table) {
            foreach (['code', 'contract_vat_id', 'state_id', 'start_date', 'birth_date', 'driving_license_issued_at', 'pays_fuel'] as $field) {
                $table->string($field)->nullable();
            }
        });
        Schema::create('card_driver', function (Blueprint $table) {
            $table->integer('driver_id');
            $table->integer('card_id');
        });
        $company = Company::create(['name' => 'Empresa', 'tvde_license' => 'TVDE123']);
        return [
            'name' => 'Teste', 'company_id' => $company->id, 'email' => 'teste@example.test',
            'code' => '1', 'contract_vat_id' => 1, 'state_id' => 1, 'pays_fuel' => 1,
            'phone' => '910000000', 'start_date' => '2026-01-01', 'driver_vat' => '123456789',
            'birth_date' => '1985-01-01', 'citizen_card' => '123', 'driver_license' => 'A123',
            'driving_license_issued_at' => '2010-02-01', 'driving_license_expires_at' => '2030-01-01',
            'citizen_card_expires_at' => '2031-02-01', 'tvde_driver_certificate_expires_at' => '2032-03-01',
            'tvde_certificate_number' => 'TVDE123', 'address' => 'Rua', 'zip' => '4000-000', 'city' => 'Porto',
            'nationality' => 'Portuguesa', 'license_plate' => 'AA-22-AA',
            'contract_defaults' => ['weekly_cedencia' => '210.50', 'vehicle_year' => 2024, 'identification_type' => 'BI'],
        ];
    }

    private function register(array $data, bool $allowed = true)
    {
        \Gate::define('admin_contract_create', fn (?\App\Models\User $user) => $allowed);
        $request = \App\Http\Requests\StoreDriverRequest::create('/', 'POST', $data);
        $validator = validator($data, $request->rules());
        $validator->validate();
        $request->setValidator($validator);

        return app(\App\Http\Controllers\Admin\DriverController::class)->store($request);
    }

    public function test_residence_and_passport_use_the_selected_expiry_and_keep_older_dates(): void
    {
        $data = $this->registrationData();
        unset($data['contract_defaults']['identification_type'], $data['citizen_card_expires_at']);
        $data['identity_type'] = 'TR';
        $data['residence_permit_expires_at'] = '2031-12-23';
        $this->register($data + ['generate_contract'=>1]);
        $driver = Driver::firstOrFail();
        $snapshot = \App\Models\AdminContract::firstOrFail()->data_snapshot;
        $this->assertSame('Título de residência', $snapshot['driver.identification_type']);
        $this->assertSame('2031-12-23', $snapshot['documents.citizen_card_expires_at']);
        \App\Models\Document::create(['driver_id'=>$driver->id, 'passport_expires_at'=>'2032-05-07']);
        $document = \App\Models\Document::forDriverForm($driver->id);
        $this->assertSame('2032-05-07', $document->passport_expires_at);
        $this->assertSame('2031-12-23', $document->residence_permit_expires_at);
        $this->assertSame('2030-01-01', $document->driving_license_expires_at);
        $values = app(\App\Services\Contracts\ContractTemplateRenderer::class)->values(
            $driver, new \App\Models\AdminContract(['generated_at'=>now()]), null, ['identification_type'=>'PASS']);
        $this->assertSame('Passaporte', $values['driver.identification_type']);
        $this->assertSame('2032-05-07', $values['documents.citizen_card_expires_at']);
    }

    public function test_dates_are_normalized_before_validation_and_wrong_document_is_rejected(): void
    {
        $request = new class extends \App\Http\Requests\StoreDriverRequest {
            public function normalizeDates() { $this->prepareForValidation(); }
        };
        $request->merge(['identity_type'=>'PASS','birth_date'=>'12/31/1985','passport_expires_at'=>'02/30/2030']);
        $request->normalizeDates();
        $this->assertSame('1985-12-31', $request->birth_date);
        $validator = validator($request->all(), $request->rules());
        $this->assertTrue($validator->errors()->has('passport_expires_at'));
        $this->assertFalse($validator->errors()->has('citizen_card_expires_at'));
    }

    public function test_registration_can_generate_a_printable_contract_or_only_save_defaults(): void
    {
        $data = $this->registrationData();
        $this->register($data);
        $driver = Driver::firstOrFail();
        $this->assertSame('Portuguesa', $driver->nationality);
        $this->assertArrayNotHasKey('contract_defaults', $driver->toArray());
        $this->assertSame('210.50', app(ContractGenerationService::class)->formDefaults($driver)['weekly_cedencia']);
        $this->assertDatabaseCount('admin_contracts', 0);
        $response = $this->register(['generate_contract' => 1, 'code' => '2', 'signed_at' => '2026-01-02'] + $data);
        $contract = \App\Models\AdminContract::firstOrFail();
        $this->assertSame(route('admin.admin-contracts.show', $contract), $response->getTargetUrl());
        $this->assertSame('210,50 €', $contract->data_snapshot['driver.weekly_cedencia']);
        $this->assertSame('2032-03-01', $contract->data_snapshot['documents.tvde_certificate_expires_at']);
        $this->assertSame('BI', $contract->data_snapshot['driver.identification_type']);
        $this->assertSame(2024, (int) $contract->data_snapshot['vehicle.year']);
        $this->assertSame('2026-01-02', $contract->signed_at);
    }

    public function test_edit_keeps_archived_contract_and_updates_next_defaults(): void
    {
        $data = $this->registrationData();
        $this->register(['generate_contract' => 1] + $data);
        $driver = Driver::firstOrFail();
        $user = new class extends \App\Models\User {
            public function getIsAdminAttribute() { return true; }
        };
        $this->actingAs($user->forceFill(['id' => 1]));
        $data['nationality'] = 'Brasileira';
        $data['contract_defaults']['weekly_cedencia'] = '185';
        $data['tvde_driver_certificate_expires_at'] = '2035-02-01';
        $request = \App\Http\Requests\UpdateDriverRequest::create('/', 'PUT', $data);
        $validator = validator($data, $request->rules());
        $validator->validate();
        $request->setValidator($validator);
        app(\App\Http\Controllers\Admin\DriverController::class)->update($request, $driver);
        $defaults = app(ContractGenerationService::class)->formDefaults($driver->refresh());
        $this->assertSame('Brasileira', $driver->nationality);
        $this->assertSame('185', $defaults['weekly_cedencia']);
        $this->assertSame('2035-02-01', $defaults['document_expiries']['tvde_driver_certificate_expires_at']);
        $this->assertDatabaseCount('admin_contracts', 1);
        $this->assertSame('210,50 €', \App\Models\AdminContract::firstOrFail()->data_snapshot['driver.weekly_cedencia']);
    }

    public function test_incomplete_registration_rolls_back_driver_and_documents(): void
    {
        $data = $this->registrationData();
        unset($data['tvde_driver_certificate_expires_at']);
        try {
            $this->register(['generate_contract' => 1] + $data);
            $this->fail('Missing expiry accepted');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('contract_data', $exception->errors());
        }
        foreach (['drivers', 'documents', 'admin_contracts'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_driver_registration_cannot_bypass_contract_permissions(): void
    {
        $data = $this->registrationData();
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->register(['generate_contract' => 1] + $data, false);
    }

    public function test_registration_and_contract_accept_mixed_dates_from_ticket_110(): void
    {
        $this->withoutMiddleware();
        \Gate::before(fn (?\App\Models\User $user) => true);
        $data = $this->registrationData();
        $data['driving_license_issued_at'] = '06/28/2023';
        $data['driving_license_expires_at'] = '2037/05/24';
        $data['tvde_driver_certificate_expires_at'] = '2028/06/26';
        $data['identity_type'] = 'BI';
        $data['signed_at'] = '12/30/2026';
        $data['birth_date'] = '03/04/1985';
        $this->post('/admin/drivers', ['generate_contract'=>1] + $data)
            ->assertSessionHasNoErrors()->assertRedirect();
        $driver = Driver::firstOrFail();
        $this->assertSame('1985-03-04', $driver->getRawOriginal('birth_date'));
        $this->assertSame('2023-06-28', $driver->getRawOriginal('driving_license_issued_at'));
        $this->assertSame('2037-05-24', Document::firstOrFail()->driving_license_expires_at);
        $contract = \App\Models\AdminContract::firstOrFail();
        $this->assertSame('2028-06-26', $contract->data_snapshot['documents.tvde_certificate_expires_at']);
        $this->assertSame('2026-12-30', $contract->signed_at);
        $this->post('/admin/admin-contracts', [
            'driver_id'=>$driver->id, 'vehicle_year'=>2024, 'identification_type'=>'BI',
            'signed_at'=>'2026/12/31', 'weekly_cedencia'=>210,
            'document_expiries'=>['citizen_card_expires_at'=>'2031-02-01',
                'driving_license_expires_at'=>'05/24/2037', 'tvde_driver_certificate_expires_at'=>'26/06/2028'],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('admin_contracts', 2);
        $this->assertSame('2026-12-31', \App\Models\AdminContract::latest('id')->first()->signed_at);
    }

    public function test_invalid_dates_are_rejected_without_saving_a_driver_or_contract(): void
    {
        $this->withoutMiddleware();
        \Gate::before(fn (?\App\Models\User $user) => true);
        $data = $this->registrationData();
        $this->post('/admin/drivers', [
            'generate_contract'=>1, 'driving_license_expires_at'=>'2037/02/29',
            'tvde_driver_certificate_expires_at'=>'31/04/2028',
        ] + $data)->assertSessionHasErrors(['driving_license_expires_at','tvde_driver_certificate_expires_at']);
        $this->assertDatabaseCount('drivers', 0);
        $this->assertDatabaseCount('admin_contracts', 0);
    }
}
