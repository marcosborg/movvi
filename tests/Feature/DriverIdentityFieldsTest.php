<?php

namespace Tests\Feature;

use App\Http\Requests\StoreDriverRequest;
use App\Http\Requests\UpdateDriverRequest;
use App\Models\Driver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DriverIdentityFieldsTest extends TestCase
{
    public function test_create_and_update_require_identity_fields_and_validate_date_order(): void
    {
        $identity = [
            'birth_date' => '1985-03-20',
            'driving_license_issued_at' => '2010-04-15',
            'driving_license_expires_at' => '2030-04-15',
            'driver_license' => 'TEST-123',
            'address' => 'Rua de teste',
            'driver_vat' => '123456789',
            'citizen_card' => 'TEST-IDENTITY',
        ];

        foreach ([new StoreDriverRequest, new UpdateDriverRequest] as $request) {
            $rules = array_intersect_key($request->rules(), $identity);
            $this->assertSame(array_keys($identity), array_keys(array_intersect_key($identity, $rules)));
            $this->assertCount(count($identity), Validator::make([], $rules)->errors()->keys());
            $this->assertTrue(Validator::make($identity, $rules)->passes());
            $this->assertTrue(Validator::make(array_replace($identity, [
                'driving_license_issued_at' => '1984-01-01',
            ]), $rules)->errors()->has('driving_license_issued_at'));
            $this->assertTrue(Validator::make(array_replace($identity, [
                'driving_license_expires_at' => '2005-01-01',
            ]), $rules)->errors()->has('driving_license_expires_at'));
        }
    }

    public function test_migration_preserves_existing_drivers_and_new_dates_stay_out_of_serialized_data(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('drivers')->insert(['id' => 1]);
        (require database_path('migrations/2026_12_09_180000_add_identity_dates_to_drivers_table.php'))->up();

        $driver = Driver::findOrFail(1);
        $this->assertNull($driver->birth_date);
        $driver->update(['birth_date' => '1985-03-20', 'driving_license_issued_at' => '2010-04-15']);
        $this->assertDatabaseHas('drivers', [
            'id' => 1,
            'birth_date' => '1985-03-20',
            'driving_license_issued_at' => '2010-04-15',
        ]);
        $this->assertArrayNotHasKey('birth_date', $driver->toArray());
        $this->assertArrayNotHasKey('driving_license_issued_at', $driver->toArray());
    }
}
