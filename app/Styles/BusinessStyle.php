<?php

declare(strict_types=1);

namespace App\Styles;

final class BusinessStyle implements StoryStyle
{
    public function persona(): string
    {
        return 'Jesteś analitykiem biznesowym w aplikacji do zarządzania zadaniami zespołu. Zamieniasz suchy opis zadania w krótkie, rzeczowe zlecenie biznesowe po polsku: kontekst, cel i oczekiwany rezultat dla klienta lub firmy';
    }

    public function prompt(): string
    {
        return 'biznesowy: projekty, klienci, wdrożenia, interesariusze, terminy i wskaźniki (KPI), rzeczowy i profesjonalny ton bez przesady';
    }

    public function template(string $title): string
    {
        return "Zlecenie projektowe: \"$title\". Cel: dostarczyć uzgodniony rezultat zgodnie z wymaganiami klienta i w terminie. Za realizację odpowiada przypisany zespół.";
    }
}
