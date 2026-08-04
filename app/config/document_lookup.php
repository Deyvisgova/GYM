<?php

/**
 * ApiPeru.dev document lookup provider.
 *
 * The production token can be supplied as APIPERU_API_TOKEN. For local
 * development it may also live in document_lookup.local.php, which is ignored
 * by Git and must never be published.
 */
$localConfigFile = __DIR__ . '/document_lookup.local.php';
$localConfig = is_file($localConfigFile) ? require $localConfigFile : [];
$apiToken = trim((string) ($localConfig['token'] ?? getenv('APIPERU_API_TOKEN')));

return [
    'dni' => [
        'name' => 'ApiPeru.dev',
        'url' => 'https://apiperu.dev/api/dni',
        'token' => $apiToken,
        'method' => 'POST',
        'body_key' => 'dni',
        'timeout' => 6,
    ],
    'ruc' => [
        'name' => 'ApiPeru.dev',
        'url' => 'https://apiperu.dev/api/ruc',
        'token' => $apiToken,
        'method' => 'POST',
        'body_key' => 'ruc',
        'timeout' => 6,
    ],
];
