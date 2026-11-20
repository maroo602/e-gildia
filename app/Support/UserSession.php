<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\ApiException;

final class UserSession
{
    public function userId(): ?int
    {
        $id = session('uid');
        return $id === null ? null : (int)$id;
    }

    public function ip(): string
    {
        return substr((string)request()->ip(), 0, 45);
    }

    public function login(int $uid): void
    {
        session()->regenerate();
        session()->put('uid', $uid);
    }

    public function logout(): void
    {
        session()->invalidate();
    }

    public function throttle(string $name, int $max, int $window, int $minGap): void
    {
        $now = time();
        $calls = array_values(array_filter(session($name, []), static fn ($t) => $now - $t < $window));
        if ($calls && $now - end($calls) < $minGap) {
            throw new ApiException('Zbyt szybko. Odczekaj chwilę.', 429);
        }
        if (count($calls) >= $max) {
            throw new ApiException('Limit generowań wyczerpany. Spróbuj za kilka minut.', 429);
        }
        session()->put($name, [...$calls, $now]);
    }

    public function close(): void
    {
        session()->save();
    }
}
