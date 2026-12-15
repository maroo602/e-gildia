<?php

declare(strict_types=1);

namespace App\Services;

final class TaskFlow
{
    private static function allDone(array $subs): bool
    {
        return $subs !== [] && array_diff($subs, ['ZAKONCZONE']) === [];
    }

    private static function noneStarted(array $subs): bool
    {
        return array_diff($subs, ['DO_ZROBIENIA']) === [];
    }

    public static function moveError(string $from, string $to, array $subs): ?string
    {
        if ($from === 'ZAKONCZONE') {
            return 'Zakończone zadanie można jedynie przenieść do archiwum.';
        }
        if ($to === 'ZAKONCZONE') {
            return 'Zadanie kończy dopiero zatwierdzenie przez Mistrza Gry.';
        }
        if ($to === 'DO_WERYFIKACJI') {
            if ($subs === []) {
                return 'Przypisz do zadania co najmniej jedną osobę, zanim trafi do weryfikacji.';
            }
            if (!self::allDone($subs)) {
                return 'Do weryfikacji trafia zadanie, w którym wszyscy wykonawcy zakończyli swoją część.';
            }
        }
        if ($to === 'DO_ZROBIENIA' && !self::noneStarted($subs)) {
            return 'Ktoś już pracuje nad tym zadaniem, więc nie wróci do kolumny „Do zrobienia”.';
        }
        return null;
    }

    public static function approveError(string $status, array $subs): ?string
    {
        if ($status !== 'DO_WERYFIKACJI') {
            return 'Zatwierdzić można tylko zadanie z kolumny „Do weryfikacji”.';
        }
        return $subs === [] ? 'Zadanie bez wykonawców nie ma komu przyznać nagrody.' : null;
    }

    public static function reopens(string $from, string $to): bool
    {
        return $from === 'DO_WERYFIKACJI' && $to !== 'DO_WERYFIKACJI';
    }

    public static function afterSubtasks(string $current, array $subs): string
    {
        if ($current === 'ZAKONCZONE') {
            return $current;
        }
        if (self::allDone($subs)) {
            return 'DO_WERYFIKACJI';
        }
        if ($current === 'DO_WERYFIKACJI') {
            return 'W_TRAKCIE';
        }
        if ($current === 'DO_ZROBIENIA' && !self::noneStarted($subs)) {
            return 'W_TRAKCIE';
        }
        return $current;
    }
}
