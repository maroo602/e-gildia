<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class ApiController
{
    protected function ok(array $data = [], int $status = 200): JsonResponse
    {
        return response()->json($data + ['success' => true], $status, [], JSON_UNESCAPED_UNICODE);
    }
}
