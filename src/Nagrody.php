<?php
declare(strict_types=1);

final class Reward
{
    private const CATEGORIES = [
        'kolor' => 'Kolor Nicku',
    ];
    private const PLAYER_COLUMNS = ['kolor' => 'kolor_nicku'];

    public function __construct(
        public readonly int $id, public readonly string $theme, public readonly string $type, public readonly string $name,
        public readonly string $value, public readonly int $cost, public readonly string $description,
    ) {
    }

    public function column(): string
    {
        return self::PLAYER_COLUMNS[$this->type];
    }

    public function toArray(): array
    {
        return [
            'id_nagrody' => $this->id, 'motyw' => $this->theme, 'typ' => $this->type, 'kategoria' => self::CATEGORIES[$this->type],
            'nazwa' => $this->name, 'wartosc' => $this->value,
            'koszt' => $this->cost, 'opis' => $this->description,
        ];
    }
}

final class RewardCatalog
{
    private static ?array $items = null;

    public static function all(): array
    {
        if (self::$items === null) {
            $rows = [
                [1,  'FANTASY', 'kolor', 'Złoty Nick', 'text-amber-500 font-extrabold', 40, 'Twoje imię wyryte w płynnym złocie.'],
                [16, 'FANTASY', 'kolor', 'Królewski Nick', 'text-violet-500 font-extrabold', 60, 'Purpura zarezerwowana dla rodów władców.'],
                [2,  'SCIFI', 'kolor', 'Neonowy Nick', 'text-cyan-500 font-extrabold', 40, 'Twoje ID świeci w sieci jak neon.'],
                [36, 'SCIFI', 'kolor', 'Ultrafioletowy Nick', 'text-violet-500 font-extrabold', 60, 'Widmo poza zakresem ludzkiego oka.'],
            ];
            self::$items = [];
            foreach ($rows as $r) {
                self::$items[$r[0]] = new Reward(...$r);
            }
        }
        return self::$items;
    }

    public static function find(int $id): ?Reward
    {
        return self::all()[$id] ?? null;
    }

    public static function toArray(): array
    {
        return array_values(array_map(static fn (Reward $r): array => $r->toArray(), self::all()));
    }
}
