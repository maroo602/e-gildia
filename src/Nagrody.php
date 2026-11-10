<?php
declare(strict_types=1);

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

final class RewardCatalog
{
    private static ?array $items = null;

    public static function all(): array
    {
        if (self::$items === null) {
            $rows = [
                [1,  'FANTASY', 'kolor', 'Złoty Nick', 'text-amber-500 font-extrabold', 40, 'Twoje imię wyryte w płynnym złocie.'],
                [16, 'FANTASY', 'kolor', 'Królewski Nick', 'text-violet-500 font-extrabold', 60, 'Purpura zarezerwowana dla rodów władców.', 'pierwsza_misja'],
                [3,  'FANTASY', 'avatar', 'Awatar: Korona', 'crown', 60, 'Diadem ze skarbca zapomnianego króla.'],
                [4,  'FANTASY', 'avatar', 'Awatar: Miecz', 'sword', 80, 'Dobrze wyważone ostrze krasnoludzkiej roboty.', 'weteran'],
                [23, 'FANTASY', 'ramka', 'Złota Obwódka', 'ring-2 ring-amber-500', 80, 'Kuta przez mistrza złotnika.'],
                [78, 'FANTASY', 'ramka', 'Ogniste Obramowanie', 'ring-2 ring-orange-500', 100, 'Płomień, który nie gaśnie, bo Ty nie przerywasz serii.', 'passa'],
                [26, 'FANTASY', 'tytul', 'Pogromca Smoków', 'Pogromca Smoków', 100, 'Tytuł dla tych, którzy zamknęli najstarsze zgłoszenia.'],
                [72, 'FANTASY', 'tytul', 'Żywa Legenda', 'Żywa Legenda', 100, 'Bardowie układają o Tobie pieśni.', 'legenda'],
                [7,  'FANTASY', 'gildia_avatar', 'Herb Gildii: Korona', 'crown', 80, 'Królewski znak nad bramą Waszej siedziby.'],
                [29, 'FANTASY', 'gildia_avatar', 'Herb Gildii: Miecze', 'sword', 100, 'Gildia, która nie cofnie się przed żadnym zleceniem.', 'punktualny'],
                [10, 'FANTASY', 'gildia_tlo', 'Tło: Burgundowy Dwór', 'burgund', 100, 'Ciężkie aksamity w kolorze starego wina.'],
                [13, 'FANTASY', 'gildia_tlo', 'Tło: Leśna Twierdza', 'las', 120, 'Mroczna zieleń i omszałe mury.', 'poziom5'],
                [2,  'SCIFI', 'kolor', 'Neonowy Nick', 'text-cyan-500 font-extrabold', 40, 'Twoje ID świeci w sieci jak neon.'],
                [36, 'SCIFI', 'kolor', 'Ultrafioletowy Nick', 'text-violet-500 font-extrabold', 60, 'Widmo poza zakresem ludzkiego oka.', 'pierwsza_misja'],
                [5,  'SCIFI', 'avatar', 'Awatar: Rakieta', 'rocket', 50, 'Orbitalny wahadłowiec ze złomowiska.'],
                [37, 'SCIFI', 'avatar', 'Awatar: Robot', 'cpu', 80, 'Jednostka podkręcona poza specyfikację.', 'weteran'],
                [42, 'SCIFI', 'ramka', 'Neonowa Obwódka', 'ring-2 ring-cyan-400', 90, 'Pętla światła owinięta wokół profilu.'],
                [79, 'SCIFI', 'ramka', 'Plazmowy Płomień', 'ring-2 ring-orange-400', 100, 'Rozgrzana plazma wokół awatara.', 'passa'],
                [45, 'SCIFI', 'tytul', 'Duch w Sieci', 'Duch w Sieci', 100, 'Nikt nie wie, kto zamknął ten ticket.'],
                [73, 'SCIFI', 'tytul', 'Legenda Stacji', 'Legenda Stacji', 100, 'Imię szeptane na każdym pokładzie.', 'legenda'],
                [9,  'SCIFI', 'gildia_avatar', 'Herb Gildii: Statek', 'rocket', 80, 'Wasz okręt flagowy na każdym ekranie.'],
                [49, 'SCIFI', 'gildia_avatar', 'Herb Gildii: Rdzeń', 'cpu', 100, 'Jądro korporacji w jednym symbolu.', 'punktualny'],
                [11, 'SCIFI', 'gildia_tlo', 'Tło: Fioletowa Mgławica', 'mglawica', 100, 'Poświata dalekiej mgławicy za oknem stacji.'],
                [51, 'SCIFI', 'gildia_tlo', 'Tło: Czarny Blok', 'blok', 120, 'Beton, przygaszone światła i jeden terminal.', 'poziom5'],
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
