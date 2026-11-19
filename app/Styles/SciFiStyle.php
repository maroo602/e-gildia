<?php

declare(strict_types=1);

namespace App\Styles;

final class SciFiStyle implements StoryStyle
{
    public function persona(): string
    {
        return 'Jesteś narratorem gry RPG w aplikacji do zarządzania zadaniami zespołu. Zamieniasz suchy opis zadania w krótką, immersyjną misję po polsku';
    }

    public function prompt(): string
    {
        return 'science fiction: statki kosmiczne, stacje orbitalne, korporacje, sieć, protokoły, techniczny żargon';
    }

    public function template(string $title): string
    {
        return "Protokół \"$title\" aktywowany. Załoga musi zakończyć misję przed upływem czasu.";
    }
}
