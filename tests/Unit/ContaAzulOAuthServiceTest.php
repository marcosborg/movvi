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

        Http::fake(['*' => Http::response('<html>Blocked</html>', 403)]);
        $connection = new ContaAzulConnection(['refresh_token' => 'test-refresh-token']);
        try {
            $service->refresh($connection);
            $this->fail('A blocked refresh must fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'A Conta Azul recusou a autenticação (HTTP 403). Tente novamente mais tarde.',
                $exception->getMessage()
            );
        }

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api-v2.contaazul.com/oauth/token'
            && $request['grant_type'] === 'refresh_token');
    }
}
