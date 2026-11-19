<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;

final class Access
{
    public function __construct(private GuildRepository $guilds)
    {
    }

    public function member(int $uid, int $guildId): array
    {
        return $this->guilds->member($uid, $guildId) ?? throw new ApiException('Nie należysz do tej gildii.', 403);
    }

    public function master(int $uid, int $guildId): array
    {
        $m = $this->member($uid, $guildId);
        return $m['rola'] === 'MISTRZ_GRY' ? $m : throw new ApiException('Ta akcja wymaga roli Mistrza Gry.', 403);
    }
}
