<?php

declare(strict_types=1);

namespace App\Styles;

interface StoryStyle
{
    public function persona(): string;

    public function prompt(): string;

    public function template(string $title): string;
}
