<?php

$levels = json_decode(file_get_contents(base_path('../ai-service/levels.json')), true, flags: JSON_THROW_ON_ERROR);

return [
    'provider' => env('AI_PROVIDER', 'local'),
    'local_model' => env('LOCAL_MODEL', '3b'),
    'local_models' => json_decode(file_get_contents(base_path('../ai-service/models.json')), true, flags: JSON_THROW_ON_ERROR),
    'node' => env('LOCAL_NODE_BINARY', 'node'),
    'key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),
    'modes' => ['Natural', 'Academic', 'Professional', 'Formal', 'Casual', 'Conversational', 'Technical', 'Business', 'Creative', 'Simplified', 'Custom'],
    'levels' => $levels,
    'intensities' => array_keys($levels),
    'inference' => [
        'gpu' => env('LOCAL_GPU', false),
        'threads' => (int) env('LOCAL_THREADS', 4),
        'contextSize' => (int) env('LOCAL_CONTEXT', 3072),
        'paragraphTokens' => (int) env('LOCAL_PARAGRAPH_TOKENS', 600),
        'attempts' => (int) env('LOCAL_ATTEMPTS', 3),
        'seconds' => (int) env('LOCAL_SECONDS', 100),
    ],
];
