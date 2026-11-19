<?php

declare(strict_types=1);

use App\Exceptions\ApiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(ApiException::class);

        $json = static fn (string $message, int $status, array $extra = []) => response()->json(['success' => false, 'error' => $message] + $extra, $status, [], JSON_UNESCAPED_UNICODE);

        $exceptions->render(fn (ApiException $e, Request $request) => $json($e->getMessage(), $e->status, $e->extra));
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*') ? $json('Nie znaleziono zasobu.', 404) : null);
        $exceptions->render(fn (MethodNotAllowedHttpException $e, Request $request) => $request->is('api/*') ? $json('Niedozwolona metoda.', 405) : null);
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') ? $json('Błąd serwera. Sprawdź połączenie z bazą w pliku .env i czy baza została utworzona z pliku e_gildia.sql.', 500) : null);
    })
    ->create();
