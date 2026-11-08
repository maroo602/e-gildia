<?php
declare(strict_types=1);

function app_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $cfg = [
        'db_host' => 'localhost', 'db_user' => 'root', 'db_pass' => '', 'db_name' => 'e_gildia',
        'llm_key' => '', 'llm_model' => 'gpt-4o-mini', 'llm_base' => 'https://api.openai.com/v1',
    ];
    $env = [
        'db_host' => 'EGILDIA_DB_HOST', 'db_user' => 'EGILDIA_DB_USER', 'db_pass' => 'EGILDIA_DB_PASS', 'db_name' => 'EGILDIA_DB_NAME',
        'llm_key' => 'OPENAI_API_KEY', 'llm_model' => 'EGILDIA_LLM_MODEL', 'llm_base' => 'EGILDIA_LLM_BASE',
    ];
    foreach ($env as $key => $name) {
        $v = getenv($name);
        if ($v !== false) {
            $cfg[$key] = $v;
        }
    }
    $file = dirname(__DIR__) . '/config.local.php';
    if (is_file($file)) {
        $local = require $file;
        if (is_array($local)) {
            $cfg = array_merge($cfg, $local);
        }
    }
    return $cfg;
}
