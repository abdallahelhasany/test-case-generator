<?php

return [
    /*
    | Which TestCaseGenerator implementation the app uses: "local" (deterministic, no network)
    | or "openai" (HTTP adapter for an OpenAI-compatible chat endpoint).
    */
    'driver' => env('TESTCASE_DRIVER', 'local'),

    'openai' => [
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 60),
    ],

    'max_fields' => 40,
];
