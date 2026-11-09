<?php
declare(strict_types=1);

interface StoryStyle
{
    public function prompt(): string;

    public function template(string $title): string;
}

final class FantasyStyle implements StoryStyle
{
    public function prompt(): string
    {
        return 'high fantasy / średniowieczny klimat: gildie, wyprawy, smoki, rady starszych, archaiczny, podniosły ton';
    }

    public function template(string $title): string
    {
        return "Wielka Rada Gildii ogłasza wyprawę: \"$title\". Chwała i złoto czekają na śmiałków!";
    }
}

final class SciFiStyle implements StoryStyle
{
    public function prompt(): string
    {
        return 'science fiction: statki kosmiczne, stacje orbitalne, korporacje, sieć, protokoły, techniczny żargon';
    }

    public function template(string $title): string
    {
        return "Protokół \"$title\" aktywowany. Załoga musi zakończyć misję przed upływem czasu.";
    }
}

final class DefaultStyle implements StoryStyle
{
    public function prompt(): string
    {
        return 'neutralny, profesjonalny ton biznesowy, zwięzłe i motywujące sformułowanie misji';
    }

    public function template(string $title): string
    {
        return "Nowa misja zespołu: \"$title\". Wspólnie doprowadźcie ją do końca.";
    }
}

final class StoryStyles
{
    public static function for(string $theme): StoryStyle
    {
        return match ($theme) {
            'FANTASY' => new FantasyStyle(),
            'SCIFI' => new SciFiStyle(),
            default => new DefaultStyle(),
        };
    }
}
