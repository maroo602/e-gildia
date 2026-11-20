<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\ApiRequest;
use App\Services\GuildService;
use Illuminate\Http\JsonResponse;

final class GuildController extends ApiController
{
    public function __construct(private GuildService $guilds)
    {
    }

    private function className(ApiRequest $r): string
    {
        $class = $r->text('klasa_postaci', 100);
        $parts = explode(' | ', $class);
        return in_array($parts[0], FANTASY_CLASSES, true) && in_array($parts[1] ?? '', SCIFI_CLASSES, true) ? $class : FANTASY_CLASSES[0] . ' | ' . SCIFI_CLASSES[0];
    }

    public function create(ApiRequest $r): JsonResponse
    {
        return $this->ok(['id_gildii' => $this->guilds->create($r->uid(), $r->text('nazwa', 100), $r->text('opis', 2000), $this->className($r))], 201);
    }

    public function join(ApiRequest $r): JsonResponse
    {
        return $this->ok(['id_gildii' => $this->guilds->joinByCode($r->uid(), $r->text('kod', 20), $this->className($r))], 201);
    }

    public function newCode(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok(['kod_zaproszenia' => $this->guilds->newCode($r->uid(), $id)]);
    }

    public function changeRole(ApiRequest $r, int $id): JsonResponse
    {
        $role = $r->oneOf('rola', ['GRACZ', 'MISTRZ_GRY'], '');
        $role !== '' || throw new ApiException('Nieprawidłowa rola.');
        $this->guilds->changeRole($r->uid(), $id, $role);
        return $this->ok();
    }

    public function removeMember(ApiRequest $r, int $id): JsonResponse
    {
        $this->guilds->removeMember($r->uid(), $id);
        return $this->ok();
    }
}
