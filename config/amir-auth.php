<?php

return [
    'api_url' => env('AMIR_CORE_URL'),
    'user_endpoint' => env('AMIR_AUTH_USER_ENDPOINT', '/api/current-user'),
    'timeout' => (int) env('AMIR_AUTH_TIMEOUT', 5),
    'cache' => [
        'enabled' => (bool) env('AMIR_AUTH_CACHE_ENABLED', false),
        'ttl' => (int) env('AMIR_AUTH_CACHE_TTL', 60),
    ],
    'ssl_verify' => (bool) env('AMIR_AUTH_SSL_VERIFY', true),
    // Map local user fields to dot-notation paths in the central API response.
    'user_fields' => [
        'id' => 'data.id',
        'name' => 'data.name',
        'mobile' => 'data.mobile',
        'email' => 'data.email',
    ],
];
