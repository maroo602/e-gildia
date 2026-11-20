<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;

final class Mailer
{
    public function send(string $to, string $subject, string $body): void
    {
        if (preg_match('/[\r\n]/', $to)) {
            return;
        }
        if (Config::get('mail_mode') === 'mail') {
            @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, 'From: ' . Config::get('mail_from') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8");
            return;
        }
        $file = Config::get('mail_log');
        $head = is_file($file) ? '' : "<?php http_response_code(404); exit; ?>\n";
        @file_put_contents($file, $head . '[' . date('Y-m-d H:i:s') . "] Do: $to | $subject\n$body\n\n", FILE_APPEND | LOCK_EX);
    }
}
