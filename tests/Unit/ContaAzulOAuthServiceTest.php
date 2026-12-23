<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\ContaAzulConnection;
use App\Services\ContaAzul\ContaAzulForbiddenException;
use App\Services\ContaAzul\ContaAzulOAuthService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContaAzulOAuthServiceTest extends TestCase
{
    public function test_authorization_and_refresh_use_the_current_oauth_endpoints(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 16)->setTime(10, 0));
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
                'Autenticação recusada (HTTP 403, API v2, renovação, HTML). 2026-12-16 10:00:00 UTC. Referência example-123.',
                $exception->getMessage()
            );
        }

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api-v2.contaazul.com/oauth/token'
            && $request['grant_type'] === 'refresh_token');
    }

    public function test_gateway_failure_reports_reference_without_echoing_body(): void
    {
        Http::fake(['*' => Http::response('confidential response', 403, ['x-amz-cf-id' => 'example-123='])]);
        try {
            app(ContaAzulOAuthService::class)->refresh(new ContaAzulConnection(['refresh_token' => 'test']));
            $this->fail('A blocked refresh must fail.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('CloudFront', $exception->getMessage());
            $this->assertStringContainsString('example-123=', $exception->getMessage());
            $this->assertStringNotContainsString('confidential', $exception->getMessage());
        }
    }

    public function test_html_diagnostics_are_separate_from_the_error_and_never_include_raw_html(): void
    {
        Http::fakeSequence()
            ->push('<html>Reference ID: <b>Ab12-3456</b><br>Client IP: 8.8.8.8<p>private-value</p></html>', 403)
            ->push('<html>Reference ID: private-value<br>Client IP: 10.1.1.2</html>', 403);
        foreach ([['Reference ID' => 'Ab12-3456', 'Client IP indicado pela resposta' => '8.8.8.8'], []] as $expected) {
            try {
                app(ContaAzulOAuthService::class)->refresh(new ContaAzulConnection(['refresh_token' => 'private-value']));
                $this->fail('A blocked refresh must fail.');
            } catch (ContaAzulForbiddenException $e) {
                $this->assertSame($expected, $e->diagnostics());
                $this->assertStringNotContainsString('private-value', $e->getMessage());
                $this->assertStringNotContainsString('8.8.8.8', $e->getMessage());
            }
        }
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
