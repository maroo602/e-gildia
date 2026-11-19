<?php

declare(strict_types=1);

namespace App\Rewards;

final class Reward
{
    private const CATEGORIES = [
        'kolor' => 'Kolor Nicku', 'avatar' => 'Awatar', 'ramka' => 'Ramka Profilu', 'tytul' => 'Tytuł',
        'gildia_avatar' => 'Awatar Gildii', 'gildia_tlo' => 'Tło Gildii',
    ];
    private const PLAYER_COLUMNS = ['kolor' => 'kolor_nicku', 'avatar' => 'avatar_ikona', 'ramka' => 'ramka_profilu', 'tytul' => 'tytul_kosmetyczny'];
    private const GUILD_COLUMNS = ['gildia_avatar' => 'avatar_gildii', 'gildia_tlo' => 'tlo_szablonu'];

    public function __construct(
        public readonly int $id, public readonly string $theme, public readonly string $type, public readonly string $name,
        public readonly string $value, public readonly int $cost, public readonly string $description, public readonly ?string $requires = null,
    ) {
    }

    public function forGuild(): bool
    {
        return isset(self::GUILD_COLUMNS[$this->type]);
    }

    public function column(): string
    {
        return self::GUILD_COLUMNS[$this->type] ?? self::PLAYER_COLUMNS[$this->type];
    }

    public function toArray(): array
    {
        return [
            'id_nagrody' => $this->id, 'motyw' => $this->theme, 'typ' => $this->type, 'kategoria' => self::CATEGORIES[$this->type],
            'cel' => $this->forGuild() ? 'GILDIA' : 'GRACZ', 'nazwa' => $this->name, 'wartosc' => $this->value,
            'koszt' => $this->cost, 'opis' => $this->description, 'wymaga' => $this->requires,
        ];
    }
}
