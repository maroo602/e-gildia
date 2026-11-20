<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use Illuminate\Database\QueryException;

final class AccountService
{
    public function __construct(private UserRepository $users, private PasswordResetRepository $resets, private Mailer $mailer, private AttemptLimiter $limiter)
    {
    }

    private function confirm(int $uid, string $pass): void
    {
        $this->limiter->guard('haslo', (string)$uid, LOGIN_MAX_FAILS, LOGIN_MAX_FAILS_IP);
        $user = $this->users->find($uid) ?? throw new ApiException('Nie znaleziono konta.', 404);
        if ($pass === '' || !password_verify($pass, (string)$user['haslo_hash'])) {
            $this->limiter->record('haslo', (string)$uid);
            usleep(300000);
            throw new ApiException('Obecne hasło jest nieprawidłowe.', 403);
        }
        $this->limiter->clear('haslo', (string)$uid);
    }

    public function updateProfile(int $uid, string $name, string $email, string $pass): array
    {
        $name !== '' || throw new ApiException('Podaj nazwę użytkownika.');
        filter_var($email, FILTER_VALIDATE_EMAIL) !== false || throw new ApiException('Podaj poprawny adres e-mail.');
        $this->confirm($uid, $pass);
        try {
            $this->users->updateProfile($uid, $name, $email);
        } catch (QueryException $e) {
            throw ($e->errorInfo[1] ?? 0) === 1062 ? new ApiException('Ten email jest już zajęty.', 409) : $e;
        }
        return ['id_uzytkownika' => $uid, 'nazwa_uzytkownika' => $name, 'email' => $email];
    }

    public function changePassword(int $uid, string $current, string $new): void
    {
        AuthService::checkPassword($new);
        $this->confirm($uid, $current);
        $this->users->updateHash($uid, password_hash($new, PASSWORD_DEFAULT));
    }

    public function requestReset(string $email): void
    {
        $this->limiter->guard('reset-prosba', '', 5, 5);
        $this->limiter->record('reset-prosba', '');
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $this->users->findByEmail($email) : null;
        if ($user === null) {
            return;
        }
        $code = Codes::random(10, 5);
        $this->resets->replace((int)$user['id_uzytkownika'], hash('sha256', $code), date('Y-m-d H:i:s', time() + RESET_CODE_MINUTES * 60));
        $this->mailer->send((string)$user['email'], 'e-Gildia: kod resetu hasła',
            "Cześć {$user['nazwa_uzytkownika']},\n\nTwój kod do ustawienia nowego hasła w e-Gildii: $code\nKod jest ważny " . RESET_CODE_MINUTES . " minut i działa jednorazowo.\nJeśli to nie Ty prosiłeś o reset, zignoruj tę wiadomość.");
    }

    public function resetPassword(string $code, string $new): void
    {
        $this->limiter->guard('reset-kod', '', CODE_MAX_FAILS_IP, CODE_MAX_FAILS_IP);
        AuthService::checkPassword($new);
        $uid = $this->resets->userFor(hash('sha256', Codes::normalize($code, 5)), date('Y-m-d H:i:s'));
        if ($uid === null) {
            $this->limiter->record('reset-kod', '');
            usleep(300000);
            throw new ApiException('Kod jest nieprawidłowy lub wygasł.');
        }
        $this->users->updateHash($uid, password_hash($new, PASSWORD_DEFAULT));
        $this->resets->deleteFor($uid);
        $this->limiter->clear('reset-kod', '');
    }
}
