<?php

namespace App\Services\ContaAzul;

use Illuminate\Http\Client\Response;
use RuntimeException;

final class ContaAzulForbiddenException extends RuntimeException
{
    // Keep diagnostics out of the exception message, logs and persisted connection state.
    private array $diagnostics;

    public function __construct(string $message, Response $response)
    {
        parent::__construct($message);
        $plain = html_entity_decode(strip_tags(str_replace('<', ' <', substr($response->body(), 0, 65536))), ENT_QUOTES | ENT_HTML5);
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? '';
        $this->diagnostics = [];
        if (preg_match('/\bReference(?:\s+ID)?\s*[:#]\s*([a-f0-9.-]{6,120})(?=\s|$)/i', $plain, $match)) {
            $this->diagnostics['Reference ID'] = $match[1];
        }
        if (preg_match('/\bClient IP\s*:\s*([a-f0-9.:]+)(?=\s|$)/i', $plain, $match)) {
            $this->addPublicIp('Client IP indicado pela resposta', $match[1]);
        }
        $this->addPublicIp('IP local da ligação (pode existir NAT)', $response->handlerStats()['local_ip'] ?? '');
    }

    private function addPublicIp(string $label, string $ip): void
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $this->diagnostics[$label] = $ip;
        }
    }

    public function diagnostics(): array
    {
        return $this->diagnostics;
    }
}
