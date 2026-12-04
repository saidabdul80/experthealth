<?php

return [

    'enabled' => (bool) env('OPENAI_ENABLED', true),

    'key' => env('OPENAI_API_KEY'),

    'model' => env('OPENAI_MODEL'),

    'endpoint' => 'https://api.openai.com/v1/responses',

    'timeout' => (int) env('OPENAI_TIMEOUT', 30),

    'connect_timeout' => 5,

    'max_attempts' => 2,

    // A longer Retry-After than this fails fast instead of holding the request open.
    'max_retry_wait_seconds' => 5,

    'max_output_tokens' => (int) env('OPENAI_MAX_OUTPUT_TOKENS', 3000),

    // Lower is faster. Set it to an empty value for a model that does not accept it.
    'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low'),

    'requests_per_minute' => (int) env('OPENAI_REQUESTS_PER_MINUTE', 12),

    'requests_per_day' => (int) env('OPENAI_REQUESTS_PER_DAY', 200),

    'daily_output_tokens_per_user' => (int) env('OPENAI_DAILY_OUTPUT_TOKENS', 150000),

];
