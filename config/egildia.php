<?php

return [
    'llm_key' => env('LLM_KEY', ''),
    'llm_model' => env('LLM_MODEL', 'openai/gpt-oss-120b'),
    'llm_base' => env('LLM_BASE', 'https://api.groq.com/openai/v1'),

    'admins' => env('EGILDIA_ADMINS', ''),

    'mail_mode' => env('MAIL_MODE', 'log'),
    'mail_from' => env('MAIL_FROM', 'e-gildia@localhost'),
    'mail_log' => storage_path('app/poczta.log.php'),
];
