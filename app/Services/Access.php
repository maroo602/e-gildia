<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;
use App\Support\Config;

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

    public function isAdmin(int $uid): bool
    {
        $ids = array_filter(array_map('intval', explode(',', Config::get('admins'))), static fn (int $id): bool => $id > 0);
        return in_array($uid, $ids, true);
    }

    public function admin(int $uid): void
    {
        $this->isAdmin($uid) || throw new ApiException('Tę akcję może wykonać tylko administrator aplikacji.', 403);
    }
}
