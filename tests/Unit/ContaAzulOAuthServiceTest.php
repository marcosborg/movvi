<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\ContaAzulConnection;
use App\Services\ContaAzul\ContaAzulOAuthService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContaAzulOAuthServiceTest extends TestCase
{
    public function test_authorization_and_refresh_use_the_current_oauth_endpoints(): void
    {
        config(['cache.default' => 'array', 'conta_azul.client_id' => 'test-client']);
        $service = app(ContaAzulOAuthService::class);
        $company = new Company;
        $company->id = 1;
        $this->assertStringStartsWith(
            'https://login.contaazul.com/#/oauth/authorize?response_type=code&client_id=test-client',
            $service->buildAuthorizationUrl($company, 1)
        );

        Http::fake(['*' => Http::response('<html>Blocked</html>', 403, ['x-request-id' => 'example-123'])]);
        $connection = new ContaAzulConnection(['refresh_token' => 'test-refresh-token']);
        try {
            $service->refresh($connection);
            $this->fail('A blocked refresh must fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'A Conta Azul recusou a autenticação (HTTP 403). Contacte o suporte com a hora da tentativa. Referência example-123.',
                $exception->getMessage()
            );
        }

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api-v2.contaazul.com/oauth/token'
            && $request['grant_type'] === 'refresh_token');
    }

    public function test_refresh_rotates_once_and_reuses_the_current_token_for_stale_requests(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array']);
        \Illuminate\Support\Facades\DB::purge('sqlite');
        \Illuminate\Support\Facades\Schema::create('companies', function ($table) {
            $table->id();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_03_17_150000_create_conta_azul_connections_table.php'))->up();
        \Illuminate\Support\Facades\DB::table('companies')->insert(['id' => 1]);
        $old = ContaAzulConnection::create(['company_id' => 1, 'access_token' => 'old', 'refresh_token' => 'first', 'expires_at' => now()->subHour()]);
        Http::fakeSequence()->push(['access_token' => 'new', 'refresh_token' => 'second'])->push(['access_token' => 'later']);
        $service = app(ContaAzulOAuthService::class);
        $this->assertSame('second', $service->refresh($old)->refresh_token);
        $this->assertSame('new', $service->refresh($old)->access_token);
        Http::assertSentCount(1);
        $this->assertSame('second', $service->refresh($old->fresh())->refresh_token);
        Http::assertSentCount(2);
    }

    public function test_invalid_success_response_does_not_replace_credentials(): void
    {
        Http::fake(['*' => Http::response('<html>error</html>', 200)]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('token de acesso válido');
        app(ContaAzulOAuthService::class)->refresh(new ContaAzulConnection(['refresh_token' => 'test']));
    }
}
