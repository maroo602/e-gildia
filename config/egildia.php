<?php

return [
    'llm_key' => env('LLM_KEY', ''),
    'llm_model' => env('LLM_MODEL', 'gpt-4o-mini'),
    'llm_base' => env('LLM_BASE', 'https://api.openai.com/v1'),

    'konta_testowe' => (bool)env('EGILDIA_KONTA_TESTOWE', true),

    'mail_mode' => env('MAIL_MODE', 'log'),
    'mail_from' => env('MAIL_FROM', 'e-gildia@localhost'),
    'mail_log' => storage_path('app/poczta.log.php'),
];
