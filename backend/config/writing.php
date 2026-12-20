<?php

return [
    'provider' => env('AI_PROVIDER', 'local'),
    'local_model' => env('LOCAL_MODEL', '3b'),
    'local_models' => json_decode(file_get_contents(base_path('../ai-service/models.json')), true, flags: JSON_THROW_ON_ERROR),
    'node' => env('LOCAL_NODE_BINARY', 'node'),
    'key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),
    'modes' => ['Natural', 'Academic', 'Professional', 'Formal', 'Casual', 'Conversational', 'Technical', 'Business', 'Creative', 'Simplified', 'Custom'],
    'intensities' => ['Light' => "Correct only spelling, grammar and punctuation mistakes. Keep the writer's own words, sentence order and tone. Return correct sentences unchanged.", 'Balanced' => 'Improve flow and clarity while maintaining the original voice.', 'Advanced' => 'Restructure paragraphs for coherence.'],
];
