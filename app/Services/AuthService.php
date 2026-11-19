<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\UserRepository;
use App\Support\UserSession;
use Illuminate\Database\QueryException;

final class AuthService
{
    public function __construct(private UserRepository $users, private UserSession $session)
    {
    }

    public function login(string $ident, string $pass): int
    {
        foreach ($ident !== '' && $pass !== '' ? $this->users->findByIdentifier($ident) : [] as $u) {
            $stored = (string)$u['haslo_hash'];
            $isHash = preg_match('/^\$(2y|argon2id?)\$/', $stored) === 1;
            if (!($isHash ? password_verify($pass, $stored) : hash_equals($stored, $pass))) {
                continue;
            }
            if (!$isHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                $this->users->updateHash((int)$u['id_uzytkownika'], password_hash($pass, PASSWORD_DEFAULT));
            }
            $this->session->login((int)$u['id_uzytkownika']);
            return (int)$u['id_uzytkownika'];
        }
        usleep(300000);
        throw new ApiException('Nieprawidłowe dane logowania.', 401);
    }

    public function register(string $name, string $email, string $pass): int
    {
        if ($name === '' || $email === '' || $pass === '') {
            throw new ApiException('Uzupełnij wszystkie pola.');
        }
        try {
            $id = $this->users->create($name, $email, password_hash($pass, PASSWORD_DEFAULT));
        } catch (QueryException $e) {
            throw ($e->errorInfo[1] ?? 0) === 1062 ? new ApiException('Ten email jest już zajęty.', 409) : $e;
        }
        $this->session->login($id);
        return $id;
    }
}
