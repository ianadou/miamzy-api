<?php

return [

    'currency' => env('MIAMZY_CURRENCY', 'EUR'),

    'problem_base_uri' => env('MIAMZY_PROBLEM_BASE_URI', 'https://miamzy.example/problems/'),

    'idempotency_ttl_hours' => (int) env('MIAMZY_IDEMPOTENCY_TTL_HOURS', 24),

    'rate_limit' => [
        'reads' => (int) env('MIAMZY_RATE_LIMIT_READS', 120),
        'writes' => (int) env('MIAMZY_RATE_LIMIT_WRITES', 20),
    ],

    'seed' => [
        'restaurants' => 20,
        'dishes_per_restaurant' => 10,
        'users' => 200,
        'orders' => 5000,
    ],

];
