<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;
use App\Repositories\SeasonRepository;
use App\Repositories\TaskRepository;
use App\Support\Database;
use Illuminate\Database\QueryException;

final class GuildService
{
    public function __construct(private GuildRepository $guilds, private TaskRepository $tasks, private Database $db, private Access $access, private AttemptLimiter $limiter, private SeasonRepository $seasons)
    {
    }

    private function freeCode(): string
    {
        do {
            $code = Codes::random(8, 4);
        } while ($this->guilds->findByCode($code) !== null);
        return $code;
    }

    public function create(int $uid, string $name, string $desc, string $class): int
    {
        $name !== '' || throw new ApiException('Podaj nazwę gildii.');
        return $this->db->transaction(function () use ($uid, $name, $desc, $class) {
            $id = $this->guilds->create($name, $desc, $this->freeCode());
            $this->guilds->addMember($uid, $id, 'MISTRZ_GRY', $class, 100);
            return $id;
        });
    }

    public function joinByCode(int $uid, string $code, string $class): int
    {
        $this->limiter->guard('kod', '', CODE_MAX_FAILS_IP, CODE_MAX_FAILS_IP);
        $guild = $this->guilds->findByCode(Codes::normalize($code, 4));
        if ($guild === null) {
            $this->limiter->record('kod', '');
            throw new ApiException('Nieprawidłowy kod zaproszenia.', 404);
        }
        $guildId = (int)$guild['id_gildii'];
        try {
            $this->db->transaction(function () use ($uid, $guildId, $class) {
                $role = $this->guilds->countMembers($guildId) === 0 ? 'MISTRZ_GRY' : 'GRACZ';
                $this->guilds->member($uid, $guildId) === null || throw new ApiException('Już należysz do tej gildii.', 409);
                $this->guilds->addMember($uid, $guildId, $role, $class, 50);
            });
        } catch (QueryException $e) {
            throw ($e->errorInfo[1] ?? 0) === 1062 ? new ApiException('Już należysz do tej gildii.', 409) : $e;
        }
        $this->limiter->clear('kod', '');
        return $guildId;
    }

    public function newCode(int $uid, int $guildId): string
    {
        $this->access->master($uid, $guildId);
        $code = $this->freeCode();
        $this->guilds->setCode($guildId, $code);
        return $code;
    }

    public function changeRole(int $uid, int $memberId, string $role): void
    {
        $target = $this->guilds->memberById($memberId) ?? throw new ApiException('Nie znaleziono członka.', 404);
        $this->access->master($uid, (int)$target['id_gildii']);
        if ($role === 'GRACZ' && $target['rola'] === 'MISTRZ_GRY' && $this->guilds->countMasters((int)$target['id_gildii']) <= 1) {
            throw new ApiException('Gildia musi mieć przynajmniej jednego Mistrza Gry.', 409);
        }
        $this->guilds->setRole($memberId, $role);
    }

    public function removeMember(int $uid, int $memberId): void
    {
        $target = $this->guilds->memberById($memberId) ?? throw new ApiException('Nie znaleziono członka.', 404);
        $guildId = (int)$target['id_gildii'];
        $self = (int)$target['id_uzytkownika'] === $uid;
        if (!$self) {
            $this->access->master($uid, $guildId);
            $this->seasons->active() === null || throw new ApiException('W trakcie sezonu Mistrz Gry nie może usuwać członków. Zrób to po jego zakończeniu.', 409);
        }
        $this->db->transaction(function () use ($memberId, $guildId, $target, $self) {
            $members = $this->guilds->countMembers($guildId);
            $authored = $this->tasks->countAuthored($memberId);
            if ($members <= 1) {
                $authored === 0 || throw new ApiException('Jesteś jedynym członkiem gildii, która ma zadania — nie możesz jej opuścić.', 409);
            } else {
                if ($target['rola'] === 'MISTRZ_GRY' && $this->guilds->countMasters($guildId) <= 1) {
                    throw new ApiException($self
                        ? 'Jesteś ostatnim Mistrzem Gry — najpierw nadaj tę rolę innemu członkowi.'
                        : 'Gildia musi mieć przynajmniej jednego Mistrza Gry.', 409);
                }
                if ($authored > 0) {
                    $successor = $this->guilds->successorMaster($guildId, $memberId)
                        ?? throw new ApiException('Brak innego Mistrza Gry, który mógłby przejąć zadania tego członka.', 409);
                    $this->tasks->reassignAuthor($memberId, $successor);
                }
            }
            $this->guilds->removeMember($memberId);
        });
    }
}
