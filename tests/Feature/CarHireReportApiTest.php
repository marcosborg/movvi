<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthGates;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CarHireReportApiTest extends TestCase
{
    public function test_company_administrator_can_list_only_its_own_cedencias(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->withoutMiddleware(AuthGates::class);

        DB::unprepared(<<<'SQL'
            CREATE TABLE companies (id INTEGER PRIMARY KEY, user_id INTEGER, deleted_at DATETIME);
            CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, deleted_at DATETIME);
            CREATE TABLE car_hires (id INTEGER PRIMARY KEY, driver_id INTEGER, amount DECIMAL, start_date DATE, end_date DATE, deleted_at DATETIME);
            CREATE TABLE roles (id INTEGER PRIMARY KEY, title TEXT, deleted_at DATETIME);
            CREATE TABLE role_user (role_id INTEGER, user_id INTEGER);
            INSERT INTO companies (id, user_id) VALUES (1, 10), (2, 20);
            INSERT INTO drivers (id, company_id) VALUES (3, 1), (4, 2);
            INSERT INTO car_hires VALUES
                (5, 3, 240, '2026-11-24', '2026-12-09', NULL),
                (6, 3, 250, '2026-12-10', NULL, NULL),
                (7, 4, 310, '2026-11-24', NULL, NULL);
            INSERT INTO roles (id, title) VALUES (1, 'Admin');
            INSERT INTO role_user VALUES (1, 10);
            SQL);

        $owner = new User;
        $owner->id = 10;
        Sanctum::actingAs($owner);

        $path = '/api/v1/company-reports/car-hires';
        $this->getJson($path.'?company_id=2')->assertForbidden();
        $this->getJson($path.'?driver_id=4')->assertOk()->assertJsonCount(0, 'data');
        $first = $this->getJson($path.'?per_page=1&driver_id=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.driver_id', 3)
            ->assertJsonPath('last_page', 2);
        $this->getJson($first->json('next_page_url'))
            ->assertOk()
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('data.0.id', 6)
            ->assertJsonPath('next_page_url', null);
        $this->assertStringContainsString('driver_id=3', $first->json('next_page_url'));
        $this->getJson($path.'?active_on=2026-12-09')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', 240)
            ->assertJsonPath('data.0.end_date', '2026-12-09');
    }
}
