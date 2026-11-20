<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

final class NotificationController extends ApiController
{
    public function __construct(private NotificationService $notes)
    {
    }

    public function markRead(ApiRequest $r): JsonResponse
    {
        $id = $r->int('id');
        $this->notes->markRead($r->uid(), $id > 0 ? $id : null);
        return $this->ok($this->notes->overview($r->uid()));
    }
}
