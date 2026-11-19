<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\DescriptionService;
use App\Services\ShopService;
use App\Services\StoryService;
use Illuminate\Http\JsonResponse;

final class ShopController extends ApiController
{
    public function __construct(private ShopService $shop, private DescriptionService $descriptions, private StoryService $stories)
    {
    }

    public function buy(ApiRequest $r, int $id): JsonResponse
    {
        $this->shop->buy($r->uid(), $id, $r->int('id_nagrody'));
        return $this->ok([], 201);
    }

    public function resetLook(ApiRequest $r, int $id): JsonResponse
    {
        $this->shop->reset($r->uid(), $id);
        return $this->ok();
    }

    public function refreshDescriptions(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok($this->descriptions->refresh($r->uid(), $id));
    }

    public function story(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok($this->stories->generate($r->uid(), $id, $r->text('tytul', 150), $r->text('opis', 1000), $r->oneOf('theme', TASK_THEMES, 'DEFAULT')));
    }
}
