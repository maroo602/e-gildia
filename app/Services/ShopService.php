<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;
use App\Rewards\RewardCatalog;
use App\Support\Database;

final class ShopService
{
    public function __construct(private GuildRepository $guilds, private AchievementService $achievements, private Database $db, private Access $access)
    {
    }

    public function buy(int $uid, int $guildId, int $rewardId): void
    {
        $reward = RewardCatalog::find($rewardId) ?? throw new ApiException('Nie ma takiej nagrody.', 404);
        $member = $reward->forGuild() ? $this->access->master($uid, $guildId) : $this->access->member($uid, $guildId);
        $memberId = (int)$member['id_czlonka'];

        $this->db->transaction(function () use ($reward, $guildId, $member, $memberId) {
            $wallet = $this->guilds->wallet($memberId);
            $owned = $wallet['zakupione_nagrody'] ? (json_decode($wallet['zakupione_nagrody'], true) ?: []) : [];
            if (!in_array($reward->id, $owned, true)) {
                if ($reward->requires !== null && !in_array($reward->requires, $this->achievements->unlocked($this->achievements->stats($member)), true)) {
                    $name = array_column(ACHIEVEMENTS, 'nazwa', 'id')[$reward->requires] ?? $reward->requires;
                    throw new ApiException("Najpierw odblokuj osiągnięcie: $name.", 403);
                }
                (int)$wallet['wirtualna_waluta'] >= $reward->cost || throw new ApiException('Nie masz wystarczającej ilości złota.');
                $owned[] = $reward->id;
                $this->guilds->spend($memberId, $reward->cost, json_encode($owned));
            }
            $reward->forGuild() ? $this->guilds->setColumn($reward->column(), $reward->value, $guildId) : $this->guilds->equip($reward->column(), $reward->value, $memberId);
        });
    }

    public function reset(int $uid, int $guildId): void
    {
        $member = $this->access->member($uid, $guildId);
        $this->guilds->unequipAll((int)$member['id_czlonka']);
        if ($member['rola'] === 'MISTRZ_GRY') {
            $this->guilds->setColumn('avatar_gildii', 'shield', $guildId);
            $this->guilds->setColumn('tlo_szablonu', '', $guildId);
        }
    }
}
