<?php
declare(strict_types=1);

final class HttpException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400, public readonly array $extra = [])
    {
        parent::__construct($message);
    }
}

final class Request
{
    public function __construct(public readonly string $method, public readonly string $path, public readonly array $body)
    {
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $_SERVER['PATH_INFO'] ?? (string)preg_replace('#^.*?api\.php#', '', strtok($_SERVER['REQUEST_URI'] ?? '', '?'));
        $body = [];
        if ($method !== 'GET') {
            if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
                throw new HttpException('Nieobsługiwany typ zawartości.', 415);
            }
            $raw = file_get_contents('php://input') ?: '';
            $body = $raw === '' ? [] : json_decode($raw, true);
            if (!is_array($body)) {
                throw new HttpException('Nieprawidłowe żądanie.');
            }
        }
        return new self($method, '/' . trim($path, '/'), $body);
    }

    public function int(string $key, int $min = 0, int $max = PHP_INT_MAX): int
    {
        $v = filter_var($this->body[$key] ?? 0, FILTER_VALIDATE_INT);
        return max($min, min($max, $v === false ? 0 : $v));
    }

    public function str(string $key, int $maxLen): string
    {
        $v = $this->body[$key] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $maxLen) : '';
    }

    public function date(string $key): ?string
    {
        $v = $this->body[$key] ?? null;
        if (!is_string($v) || $v === '') {
            return null;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    public function oneOf(string $key, array $allowed, string $default): string
    {
        $v = $this->body[$key] ?? '';
        return is_string($v) && in_array($v, $allowed, true) ? $v : $default;
    }

    public function list(string $key): array
    {
        return is_array($this->body[$key] ?? null) ? $this->body[$key] : [];
    }
}

final class Session
{
    public function start(): void
    {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
        session_start();
    }

    public function userId(): ?int
    {
        return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
    }

    public function requireLogin(): int
    {
        return $this->userId() ?? throw new HttpException('Sesja wygasła. Zaloguj się ponownie.', 401, ['code' => 'AUTH']);
    }

    public function login(int $uid): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function throttle(string $name, int $max, int $window, int $minGap): void
    {
        $now = time();
        $calls = array_values(array_filter($_SESSION[$name] ?? [], static fn ($t) => $now - $t < $window));
        if ($calls && $now - end($calls) < $minGap) {
            throw new HttpException('Zbyt szybko. Odczekaj chwilę.', 429);
        }
        if (count($calls) >= $max) {
            throw new HttpException('Limit generowań wyczerpany. Spróbuj za kilka minut.', 429);
        }
        $_SESSION[$name] = [...$calls, $now];
    }

    public function close(): void
    {
        session_write_close();
    }
}

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler, bool $public = false): void
    {
        $regex = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $public];
    }

    public function dispatch(Request $request, Session $session): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler, $public]) {
            if (!preg_match($regex, $request->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $request->method) {
                continue;
            }
            $uid = $public ? 0 : $session->requireLogin();
            $result = $handler($request, array_map('intval', array_slice($m, 1)), $uid);
            $status = $result['status'] ?? 200;
            unset($result['status']);
            self::send($result + ['success' => true], $status);
        }
        throw new HttpException($pathMatched ? 'Niedozwolona metoda.' : 'Nie znaleziono zasobu.', $pathMatched ? 405 : 404);
    }

    public static function send(array $payload, int $status): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
