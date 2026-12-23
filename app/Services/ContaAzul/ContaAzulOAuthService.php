<?php

namespace App\Services\ContaAzul;

use App\Models\Company;
use App\Models\ContaAzulConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ContaAzulOAuthService
{
    public function buildAuthorizationUrl(Company $company, int $userId): string
    {
        $state = Str::random(48);

        Cache::put($this->stateCacheKey($state), [
            'company_id' => $company->id,
            'user_id' => $userId,
        ], now()->addMinutes(config('conta_azul.state_ttl_minutes', 10)));

        return config('conta_azul.authorization_url') . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => config('conta_azul.client_id'),
            'redirect_uri' => $this->resolveRedirectUri(),
            'state' => $state,
            'scope' => config('conta_azul.scope'),
        ]);
    }

    public function exchangeAuthorizationCode(string $code, string $state): ContaAzulConnection
    {
        $statePayload = Cache::pull($this->stateCacheKey($state));

        if (! is_array($statePayload) || empty($statePayload['company_id'])) {
            throw new \RuntimeException('Estado OAuth invalido ou expirado.');
        }

        $company = Company::findOrFail((int) $statePayload['company_id']);
        $response = $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->resolveRedirectUri(),
        ]);

        return $this->persistTokenResponse($company, $response->json(), ContaAzulConnection::STATUS_CONNECTED, [
            'last_grant_type' => 'authorization_code',
            'authorized_user_id' => $statePayload['user_id'] ?? null,
        ]);
    }

    public function refresh(ContaAzulConnection $connection): ContaAzulConnection
    {
        if (! $connection->exists) {
            return $this->renew($connection);
        }

        // A refresh token may be rotated by another request while we wait.
        return Cache::lock('conta-azul-refresh:' . $connection->getKey(), 45)->block(10, function () use ($connection) {
            $current = $connection->fresh('company');
            if (! $current || ! $current->refresh_token) {
                throw new \RuntimeException('Volte a ligar a Conta Azul nas definições da empresa.');
            }
            if ($current->access_token && $current->access_token !== $connection->access_token
                && $current->expires_at?->isFuture()) {
                return $current;
            }

            return $this->renew($current);
        });
    }

    private function renew(ContaAzulConnection $connection): ContaAzulConnection
    {
        if (! $connection->refresh_token) {
            throw new \RuntimeException('A ligacao Conta Azul nao tem refresh token guardado.');
        }

        $response = $this->tokenRequest([
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
        ]);

        return $this->persistTokenResponse($connection->company, $response->json(), ContaAzulConnection::STATUS_CONNECTED, [
            'last_grant_type' => 'refresh_token',
        ], $connection);
    }

    public function disconnect(ContaAzulConnection $connection): void
    {
        $connection->update([
            'status' => ContaAzulConnection::STATUS_DISCONNECTED,
            'access_token' => null,
            'refresh_token' => null,
            'token_type' => null,
            'scope' => null,
            'expires_at' => null,
            'last_error' => null,
            'token_payload' => null,
            'oauth_meta' => array_merge($connection->oauth_meta ?? [], [
                'disconnected_at' => now()->toDateTimeString(),
            ]),
        ]);
    }

    public function isConfigured(): bool
    {
        return filled(config('conta_azul.client_id'))
            && filled(config('conta_azul.client_secret'))
            && filled($this->resolveRedirectUri());
    }

    public function resolveRedirectUri(): ?string
    {
        return config('conta_azul.redirect_uri') ?: route('admin.conta-azul.callback');
    }

    private function forbiddenMessage(Response $response, string $grant): string
    {
        // Only report known response signatures. A gateway may echo confidential inputs.
        $body = strtolower(substr($response->body(), 0, 8192));
        $type = match (true) {
            (bool) $response->header('cf-ray') => 'Cloudflare',
            (bool) $response->header('x-amz-cf-id'), str_contains($body, 'cloudfront') => 'CloudFront',
            str_contains($body, 'mod_security'), str_contains($body, 'modsecurity') => 'ModSecurity',
            str_contains($body, 'access denied') => 'acesso recusado',
            in_array($response->json('error'), ['access_denied', 'unauthorized_client', 'invalid_scope'], true)
                => 'OAuth ' . $response->json('error'),
            is_array($response->json()) => 'JSON',
            str_contains($body, '<html') => 'HTML',
            trim($body) === '' => 'resposta vazia',
            default => 'texto',
        };
        $endpoint = config('conta_azul.token_url') === 'https://api-v2.contaazul.com/oauth/token'
            ? 'API v2' : 'URL personalizada';
        $step = $grant === 'refresh_token' ? 'renovação' : 'autorização';

        return "Autenticação recusada (HTTP 403, {$endpoint}, {$step}, {$type}). "
            . now('UTC')->format('Y-m-d H:i:s') . ' UTC.';
    }

    protected function tokenRequest(array $payload): Response
    {
        $response = Http::asForm()
            ->acceptJson()
            ->withUserAgent('Movvi/1.0 (+https://movvi.com.pt)')
            ->withoutRedirecting()
            ->timeout(20)
            ->withBasicAuth((string) config('conta_azul.client_id'), (string) config('conta_azul.client_secret'))
            ->post(config('conta_azul.token_url'), $payload);

        if (! $response->successful()) {
            $message = match (true) {
                in_array('invalid_client', [$response->json('error_subtype'), $response->json('error')], true) => 'A Conta Azul rejeitou as credenciais da integração. Contacte o suporte do Movvi.',
                $response->json('error') === 'invalid_grant' && $payload['grant_type'] === 'refresh_token' => 'A ligação à Conta Azul precisa de ser autorizada novamente nas definições da empresa.',
                $response->status() === 403 => $this->forbiddenMessage($response, $payload['grant_type']),
                default => 'Não foi possível autenticar na Conta Azul (HTTP ' . $response->status() . ').',
            };

            $reference = $response->header('x-request-id') ?: $response->header('x-amzn-requestid') ?: $response->header('cf-ray') ?: $response->header('x-amz-cf-id');
            if (is_string($reference) && preg_match('/^[a-zA-Z0-9._:=-]{6,120}$/D', $reference)) {
                $message .= ' Referência ' . $reference . '.';
            }
            if ($response->status() === 403) {
                throw new ContaAzulForbiddenException($message, $response);
            }
            throw new \RuntimeException($message);
        }

        if (! is_string($response->json('access_token')) || blank($response->json('access_token'))) {
            throw new \RuntimeException('A Conta Azul não devolveu um token de acesso válido.');
        }

        return $response;
    }

    protected function persistTokenResponse(
        Company $company,
        array $payload,
        string $status,
        array $oauthMeta = [],
        ?ContaAzulConnection $connection = null
    ): ContaAzulConnection {
        $connection ??= ContaAzulConnection::firstOrNew([
            'company_id' => $company->id,
        ]);

        $expiresIn = (int) ($payload['expires_in'] ?? 3600);
        $connection->fill([
            'status' => $status,
            'access_token' => $payload['access_token'] ?? null,
            'refresh_token' => $payload['refresh_token'] ?? (($oauthMeta['last_grant_type'] ?? '') === 'refresh_token' ? $connection->refresh_token : null),
            'token_type' => $payload['token_type'] ?? 'Bearer',
            'scope' => $payload['scope'] ?? config('conta_azul.scope'),
            'expires_at' => Carbon::now()->addSeconds($expiresIn),
            'connected_at' => $connection->connected_at ?? now(),
            'last_refreshed_at' => now(),
            'last_error' => null,
            'token_payload' => $payload,
            'oauth_meta' => array_merge($connection->oauth_meta ?? [], $oauthMeta),
        ]);
        $connection->save();

        return $connection->fresh('company');
    }

    protected function stateCacheKey(string $state): string
    {
        return 'conta_azul_oauth_state:' . $state;
    }
}
