<?php

declare(strict_types=1);

namespace App\Services;

final class Codes
{
    public static function random(int $length, int $group): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= CODE_ALPHABET[random_int(0, strlen(CODE_ALPHABET) - 1)];
        }
        return implode('-', str_split($out, $group));
    }

    public static function normalize(string $code, int $group): string
    {
        return implode('-', str_split(strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $code)), $group));
    }
}
