<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\UserRepository;
use App\Support\Config;
use App\Support\UserSession;
use Illuminate\Database\QueryException;

final class AuthService
{
    public function __construct(private UserRepository $users, private UserSession $session, private AttemptLimiter $limiter)
    {
    }

    public static function checkPassword(string $pass): void
    {
        mb_strlen($pass) >= PASSWORD_MIN_LENGTH || throw new ApiException('Hasło musi mieć co najmniej ' . PASSWORD_MIN_LENGTH . ' znaków.');
        strlen($pass) <= 72 || throw new ApiException('Hasło może mieć najwyżej 72 bajty.');
    }

    private static function matches(string $stored, string $pass): bool
    {
        return preg_match('/^\$(2y|argon2id?)\$/', $stored) === 1 ? password_verify($pass, $stored) : hash_equals($stored, $pass);
    }

    public function testAccounts(): array
    {
        if (Config::get('konta_testowe') !== '1') {
            return [];
        }
        $out = [];
        foreach (TEST_ACCOUNTS as [$login, $pass, $label]) {
            foreach ($this->users->findByIdentifier($login) as $u) {
                if (self::matches((string)$u['haslo_hash'], $pass)) {
                    $out[] = [$login, $pass, $label];
                    break;
                }
            }
        }
        return $out;
    }

    public function login(string $ident, string $pass): int
    {
        $this->limiter->guard('login', $ident, LOGIN_MAX_FAILS, LOGIN_MAX_FAILS_IP);
        foreach ($ident !== '' && $pass !== '' ? $this->users->findByIdentifier($ident) : [] as $u) {
            $stored = (string)$u['haslo_hash'];
            $isHash = preg_match('/^\$(2y|argon2id?)\$/', $stored) === 1;
            if (!self::matches($stored, $pass)) {
                continue;
            }
            if (!$isHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                $this->users->updateHash((int)$u['id_uzytkownika'], password_hash($pass, PASSWORD_DEFAULT));
            }
            $this->limiter->clear('login', $ident);
            $this->session->login((int)$u['id_uzytkownika']);
            return (int)$u['id_uzytkownika'];
        }
        $this->limiter->record('login', $ident);
        usleep(300000);
        throw new ApiException('Nieprawidłowe dane logowania.', 401);
    }

    public function register(string $name, string $email, string $pass): int
    {
        if ($name === '' || $email === '' || $pass === '') {
            throw new ApiException('Uzupełnij wszystkie pola.');
        }
        filter_var($email, FILTER_VALIDATE_EMAIL) !== false || throw new ApiException('Podaj poprawny adres e-mail.');
        self::checkPassword($pass);
        try {
            $id = $this->users->create($name, $email, password_hash($pass, PASSWORD_DEFAULT));
        } catch (QueryException $e) {
            throw ($e->errorInfo[1] ?? 0) === 1062 ? new ApiException('Ten email jest już zajęty.', 409) : $e;
        }
        $this->session->login($id);
        return $id;
    }
}
