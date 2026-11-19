<?php

declare(strict_types=1);

namespace App\Support;

final class Config
{
    public static function get(string $key): string
    {
        return (string)config('egildia.' . $key, '');
    }
}
