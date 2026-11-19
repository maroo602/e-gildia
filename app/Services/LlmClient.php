<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;

final class LlmClient
{
    public function chat(string $system, string $user, int $maxTokens = 1500, int $timeout = 20): array
    {
        if (Config::get('llm_key') === '') {
            return ['text' => null, 'reason' => 'brak klucza API'];
        }
        if (!function_exists('curl_init')) {
            return ['text' => null, 'reason' => 'serwer nie ma rozszerzenia cURL'];
        }
        $model = Config::get('llm_model');
        $ch = curl_init(rtrim(Config::get('llm_base'), '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . Config::get('llm_key')],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model, 'max_tokens' => $maxTokens, 'temperature' => 0.9,
                'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
            ] + (stripos($model, 'gpt-oss') !== false ? ['reasoning_effort' => 'low'] : []), JSON_UNESCAPED_UNICODE),
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            error_log("[e-Gildia] LLM HTTP $code $err " . (is_string($raw) ? mb_substr($raw, 0, 300) : ''));
            return ['text' => null, 'reason' => match (true) {
                $code === 401 => 'klucz API został odrzucony (401)',
                $code === 429 => 'brak środków lub przekroczony limit (429)',
                $code === 404 => 'nie znaleziono modelu albo adresu API (404), sprawdź llm_model i llm_base',
                $code === 0 && stripos($err, 'ssl') !== false => 'błąd certyfikatu SSL w cURL, ustaw curl.cainfo w php.ini',
                $code === 0 => 'brak połączenia z API: ' . $err,
                default => "API zwróciło błąd HTTP $code",
            }];
        }
        $text = json_decode((string)$raw, true)['choices'][0]['message']['content'] ?? '';
        $text = trim(is_string($text) ? $text : '');
        return $text === '' ? ['text' => null, 'reason' => 'model zwrócił pustą odpowiedź'] : ['text' => $text, 'reason' => null];
    }
}
