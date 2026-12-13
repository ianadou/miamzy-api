<?php

return [

    'currency' => env('MIAMZY_CURRENCY', 'EUR'),

    'problem_base_uri' => env('MIAMZY_PROBLEM_BASE_URI', 'https://miamzy.example/problems/'),

    'idempotency_ttl_hours' => (int) env('MIAMZY_IDEMPOTENCY_TTL_HOURS', 24),

    'courier_position_ttl_seconds' => (int) env('MIAMZY_COURIER_POSITION_TTL_SECONDS', 120),

    'login' => [
        'max_failures' => (int) env('MIAMZY_LOGIN_MAX_FAILURES', 5),
        'lockout_seconds' => (int) env('MIAMZY_LOGIN_LOCKOUT_SECONDS', 900),
    ],

    'rate_limit' => [
        'reads' => (int) env('MIAMZY_RATE_LIMIT_READS', 120),
        'writes' => (int) env('MIAMZY_RATE_LIMIT_WRITES', 20),
        'positions' => (int) env('MIAMZY_RATE_LIMIT_POSITIONS', 30),
    ],

    'jwt' => [
        'secret' => env('JWT_SECRET'),
        'ttl_seconds' => (int) env('MIAMZY_JWT_TTL_SECONDS', 900),
    ],

    'demo_password' => env('MIAMZY_DEMO_PASSWORD'),

    'seed' => [
        'restaurants' => 20,
        'dishes_per_restaurant' => 10,
        'users' => 200,
        'orders' => 5000,
        'couriers' => 10,
    ],

];
