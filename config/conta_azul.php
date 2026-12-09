<?php

return [
    'enabled' => filter_var(env('CONTA_AZUL_ENABLED', true), FILTER_VALIDATE_BOOL),
    'disabled_message' => env('CONTA_AZUL_DISABLED_MESSAGE', 'Integracao Conta Azul desativada neste ambiente.'),
    'api_base_url' => env('CONTA_AZUL_API_BASE_URL', 'https://api-v2.contaazul.com'),
    'authorization_url' => env('CONTA_AZUL_AUTHORIZATION_URL', 'https://login.contaazul.com/#/oauth/authorize'),
    'token_url' => env('CONTA_AZUL_TOKEN_URL', 'https://api-v2.contaazul.com/oauth/token'),
    'client_id' => env('CONTA_AZUL_CLIENT_ID'),
    'client_secret' => env('CONTA_AZUL_CLIENT_SECRET'),
    'scope' => env('CONTA_AZUL_SCOPE', 'openid profile aws.cognito.signin.user.admin'),
    'redirect_uri' => env('CONTA_AZUL_REDIRECT_URI'),
    'state_ttl_minutes' => (int) env('CONTA_AZUL_STATE_TTL_MINUTES', 10),
    'refresh_leeway_minutes' => (int) env('CONTA_AZUL_REFRESH_LEEWAY_MINUTES', 5),
];
