<?php

declare(strict_types=1);

namespace App\Styles;

final class StoryStyles
{
    public static function for(string $theme): StoryStyle
    {
        return match ($theme) {
            'FANTASY' => new FantasyStyle(),
            'SCIFI' => new SciFiStyle(),
            'BUSINESS' => new BusinessStyle(),
            default => new DefaultStyle(),
        };
    }
}
