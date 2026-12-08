<?php

return [
    'session' => [
        'cookie' => env('CENTRAL_SESSION_COOKIE', 'orgsphere_central_session'),
    ],

    'auth' => [
        'login_max_attempts' => (int) env('CENTRAL_LOGIN_MAX_ATTEMPTS', 5),
        'login_decay_seconds' => (int) env('CENTRAL_LOGIN_DECAY_SECONDS', 60),
        'reverification_ttl_seconds' => (int) env('CENTRAL_REVERIFICATION_TTL_SECONDS', 300),
    ],

    'webauthn' => [
        'rp_name' => env('WEBAUTHN_RP_NAME', 'OrgSphere Platform'),
        'rp_id' => env('WEBAUTHN_RP_ID', 'localhost'),
        'allowed_origins' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('WEBAUTHN_ALLOWED_ORIGINS', 'https://localhost,http://localhost'))
        ))),
        'challenge_ttl_seconds' => (int) env('WEBAUTHN_CHALLENGE_TTL_SECONDS', 300),
        'max_attempts' => (int) env('WEBAUTHN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('WEBAUTHN_DECAY_SECONDS', 60),
    ],
];
