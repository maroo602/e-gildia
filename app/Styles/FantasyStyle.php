<?php

declare(strict_types=1);

namespace App\Styles;

final class FantasyStyle implements StoryStyle
{
    public function persona(): string
    {
        return 'Jesteś narratorem gry RPG w aplikacji do zarządzania zadaniami zespołu. Zamieniasz suchy opis zadania w krótką, immersyjną misję po polsku';
    }

    public function prompt(): string
    {
        return 'high fantasy / średniowieczny klimat: gildie, wyprawy, smoki, rady starszych, archaiczny, podniosły ton';
    }

    public function template(string $title): string
    {
        return "Wielka Rada Gildii ogłasza wyprawę: \"$title\". Chwała i złoto czekają na śmiałków!";
    }
}
