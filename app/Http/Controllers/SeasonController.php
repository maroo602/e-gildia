<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\SeasonService;
use App\Services\SeasonTextService;
use Illuminate\Http\JsonResponse;

final class SeasonController extends ApiController
{
    public function __construct(private SeasonService $seasons, private SeasonTextService $texts)
    {
    }

    public function overview(ApiRequest $r): JsonResponse
    {
        return $this->ok($this->seasons->overview($r->uid()));
    }

    public function start(ApiRequest $r): JsonResponse
    {
        $days = $r->int('dni', 0, SEASON_MAX_DAYS) ?: SEASON_DEFAULT_DAYS;
        return $this->ok(['id_sezonu' => $this->seasons->start($r->uid(), $r->text('nazwa', 100), $r->text('opis', 400), $days)], 201);
    }

    public function describe(ApiRequest $r): JsonResponse
    {
        return $this->ok($this->texts->generate($r->uid(), $r->text('nazwa', 100)));
    }

    public function finish(ApiRequest $r, int $id): JsonResponse
    {
        $this->seasons->finish($r->uid(), $id);
        return $this->ok();
    }
}
