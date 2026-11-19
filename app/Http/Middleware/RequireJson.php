<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireJson
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethod('GET') && stripos((string)$request->header('Content-Type'), 'application/json') === false) {
            throw new ApiException('Nieobsługiwany typ zawartości.', 415);
        }
        return $next($request);
    }
}
