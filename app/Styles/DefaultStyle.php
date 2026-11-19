<?php

declare(strict_types=1);

namespace App\Styles;

final class DefaultStyle implements StoryStyle
{
    public function persona(): string
    {
        return 'Jesteś narratorem gry RPG w aplikacji do zarządzania zadaniami zespołu. Zamieniasz suchy opis zadania w krótką, immersyjną misję po polsku';
    }

    public function prompt(): string
    {
        return 'neutralny, profesjonalny ton biznesowy, zwięzłe i motywujące sformułowanie misji';
    }

    public function template(string $title): string
    {
        return "Nowa misja zespołu: \"$title\". Wspólnie doprowadźcie ją do końca.";
    }
}
