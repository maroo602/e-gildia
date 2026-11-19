<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('uid') === null) {
            throw new ApiException('Sesja wygasła. Zaloguj się ponownie.', 401, ['code' => 'AUTH']);
        }
        return $next($request);
    }
}
