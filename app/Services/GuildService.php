<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;
use App\Support\Database;
use Illuminate\Database\QueryException;

final class GuildService
{
    public function __construct(private GuildRepository $guilds, private Database $db, private Access $access)
    {
    }

    public function create(int $uid, string $name, string $desc, string $class): int
    {
        $name !== '' || throw new ApiException('Podaj nazwę gildii.');
        return $this->db->transaction(function () use ($uid, $name, $desc, $class) {
            $id = $this->guilds->create($name, $desc);
            $this->guilds->addMember($uid, $id, 'MISTRZ_GRY', $class, 100);
            return $id;
        });
    }

    public function join(int $uid, int $guildId, string $class): void
    {
        $this->guilds->exists($guildId) || throw new ApiException('Nie znaleziono gildii.', 404);
        $this->guilds->member($uid, $guildId) === null || throw new ApiException('Już należysz do tej gildii.', 409);
        $this->db->transaction(function () use ($uid, $guildId, $class) {
            $role = $this->guilds->countMembers($guildId) === 0 ? 'MISTRZ_GRY' : 'GRACZ';
            $this->guilds->addMember($uid, $guildId, $role, $class, 50);
        });
    }

    public function changeRole(int $uid, int $memberId, string $role): void
    {
        $target = $this->guilds->memberById($memberId) ?? throw new ApiException('Nie znaleziono członka.', 404);
        $this->access->master($uid, (int)$target['id_gildii']);
        if ($role === 'GRACZ' && $target['rola'] === 'MISTRZ_GRY' && $this->guilds->countMasters((int)$target['id_gildii']) <= 1) {
            throw new ApiException('Gildia musi mieć przynajmniej jednego Mistrza Gry.');
        }
        $this->guilds->setRole($memberId, $role);
    }

    public function removeMember(int $uid, int $memberId): void
    {
        $target = $this->guilds->memberById($memberId) ?? throw new ApiException('Nie znaleziono członka.', 404);
        if ((int)$target['id_uzytkownika'] !== $uid) {
            $this->access->master($uid, (int)$target['id_gildii']);
        }
        try {
            $this->db->transaction(fn () => $this->guilds->removeMember($memberId));
        } catch (QueryException $e) {
            throw ($e->errorInfo[1] ?? 0) === 1451 ? new ApiException('Nie można usunąć członka, który utworzył zadania w tej gildii.', 409) : $e;
        }
    }
}
