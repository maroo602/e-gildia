<?php
declare(strict_types=1);

const REWARD_CATEGORIES = [
    'kolor' => 'Kolor Nicku', 'avatar' => 'Awatar', 'ramka' => 'Ramka Profilu', 'tytul' => 'Tytuł',
    'gildia_avatar' => 'Awatar Gildii', 'gildia_tlo' => 'Tło Szablonu',
];

function reward(int $id, string $motyw, string $typ, string $nazwa, string $wartosc, int $koszt, string $opis, ?string $wymaga = null): array
{
    return [
        'id_nagrody' => $id, 'motyw' => $motyw, 'cel' => strncmp($typ, 'gildia_', 7) === 0 ? 'GILDIA' : 'GRACZ',
        'nazwa' => $nazwa, 'kategoria' => REWARD_CATEGORIES[$typ], 'typ' => $typ, 'wartosc' => $wartosc, 'koszt' => $koszt, 'opis' => $opis, 'wymaga' => $wymaga,
    ];
}

function rewards(): array
{
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }
    $F = 'FANTASY';
    $C = 'CYBERPUNK';
    $list = [
        reward(1,  $F, 'kolor',  'Złoty Nick',          'text-amber-500 font-extrabold',   40, 'Twoje imię wyryte w płynnym złocie. Niech cały gród wie, kto wraca z wypraw z pełnymi sakwami.'),
        reward(14, $F, 'kolor',  'Szkarłatny Nick',     'text-rose-500 font-extrabold',    40, 'Barwa sztandarów wojennych. Nick płonie jak zachód słońca nad polem bitwy.'),
        reward(15, $F, 'kolor',  'Leśny Nick',          'text-emerald-500 font-extrabold', 45, 'Zieleń starych puszcz i elfich ostępów. Szepcze, zanim ktokolwiek go zauważy.'),
        reward(16, $F, 'kolor',  'Królewski Nick',      'text-violet-500 font-extrabold',  60, 'Purpura zarezerwowana dla rodów władców i arcymagów. Skłoń głowę, czytelniku.'),
        reward(3,  $F, 'avatar', 'Awatar: Korona',      'crown',    60, 'Diadem znaleziony w skarbcu zapomnianego króla. Lekki w noszeniu, choć waży tyle, co cała odpowiedzialność.'),
        reward(4,  $F, 'avatar', 'Awatar: Miecz',       'sword',    50, 'Dobrze wyważone ostrze krasnoludzkiej roboty. Lśni, nawet gdy nikt na nie nie patrzy.'),
        reward(17, $F, 'avatar', 'Awatar: Czaszka',     'skull',    70, 'Pamiątka po pokonanym licho z podziemi. Przypomina, że nawet najgorszy bug ma swój koniec.'),
        reward(18, $F, 'avatar', 'Awatar: Smocze Tchnienie', 'flame', 70, 'Iskra z paszczy prastarego smoka, zamknięta w znaku przy Twoim imieniu.'),
        reward(19, $F, 'avatar', 'Awatar: Klejnot',     'gem',      80, 'Szlifowany szafir z głębi kopalni. Ponoć kryje jedno życzenie, lecz nikt nie wie, które.'),
        reward(20, $F, 'avatar', 'Awatar: Gwiazda Wędrowca', 'star', 55, 'Wskazuje drogę tym, którzy zabłądzili w labiryncie zaległych zadań.'),
        reward(21, $F, 'avatar', 'Awatar: Księżyc',     'moon',     55, 'Znak nocnych straży i tych, którzy kończą misje o północy, przy świetle świecy.'),
        reward(22, $F, 'avatar', 'Awatar: Różdżka',     'wand',     60, 'Cis i żyłka smoczego serca. To różdżka wybiera maga, nigdy odwrotnie.'),
        reward(23, $F, 'ramka',  'Złota Obwódka',       'ring-2 ring-amber-500',   80, 'Kuta przez mistrza złotnika. Otacza portret blaskiem zasłużonej chwały.'),
        reward(24, $F, 'ramka',  'Szkarłatna Obwódka',  'ring-2 ring-rose-500',    80, 'Barwiona krwią smoka (przynajmniej tak twierdzi sprzedawca). Budzi respekt w każdej karczmie.'),
        reward(25, $F, 'ramka',  'Mchowa Obwódka',      'ring-2 ring-emerald-600', 80, 'Porośnięta mchem ze starożytnych ruin. Natura zawsze dopisuje swój rozdział.'),
        reward(26, $F, 'tytul',  'Pogromca Smoków',     'Pogromca Smoków',     120, 'Tytuł dla tych, którzy zamknęli najstarsze zgłoszenia, te, których bali się nawet weterani.'),
        reward(27, $F, 'tytul',  'Strażnik Pergaminów', 'Strażnik Pergaminów', 100, 'Dla pilnujących, by żaden zwój dokumentacji nie przepadł w mroku archiwów.'),
        reward(28, $F, 'tytul',  'Czarodziej Commitów', 'Czarodziej Commitów', 110, 'Jedno zaklęcie, dziesięć zmian i ani jednego konfliktu. Prawdziwa sztuka.'),
        reward(7,  $F, 'gildia_avatar', 'Herb Gildii: Korona Królewska', 'crown', 80,  'Nad bramą Waszej siedziby zawisa królewski znak. Wrogowie szepczą, sojusznicy się prostują.'),
        reward(29, $F, 'gildia_avatar', 'Herb Gildii: Skrzyżowane Ostrza', 'sword', 80, 'Dwa ostrza na tarczy to obietnica, że gildia nie cofnie się przed żadnym zleceniem.'),
        reward(30, $F, 'gildia_avatar', 'Herb Gildii: Smok', 'flame', 90, 'Wasz sztandar trzepocze cieniem skrzydeł. Zleceniodawcy zniżają głos.'),
        reward(31, $F, 'gildia_avatar', 'Herb Gildii: Klejnot', 'gem', 100, 'Symbol bogactwa i czystej roboty. Taki herb wisi w komnatach najszlachetniejszych domów.'),
        reward(10, $F, 'gildia_tlo', 'Tło Gildii: Burgundowy Dwór',  'burgund',  100, 'Ciężkie aksamity w kolorze starego wina. Sala narad, w której zapadają losy królestw.'),
        reward(13, $F, 'gildia_tlo', 'Tło Gildii: Leśna Twierdza',   'las',      100, 'Mroczna zieleń i omszałe mury. Siedziba gildii ukryta głęboko w puszczy.'),
        reward(32, $F, 'gildia_tlo', 'Tło Gildii: Zimowa Warownia',  'warownia', 100, 'Chłodny granit i stalowe niebo północy. Pracuje się tu w skupieniu, a ogień płonie tylko w kominku.'),
        reward(33, $F, 'gildia_tlo', 'Tło Gildii: Lochy Zamkowe',    'lochy',    100, 'Ciemne sklepienia i echo kroków. Dobre miejsce na plany, o których nie musi wiedzieć nikt poza Radą.'),
        reward(2,  $C, 'kolor',  'Neonowy Nick',        'text-cyan-500 font-extrabold',    40, 'Impuls w kolorze elektrycznego błękitu. Twoje ID świeci w sieci jak szyld nad zaułkiem.'),
        reward(34, $C, 'kolor',  'Fuksjowy Nick',       'text-fuchsia-500 font-extrabold', 45, 'Różowy neon z dzielnicy klubów. Widać Cię z drugiego końca arkologii.'),
        reward(35, $C, 'kolor',  'Toksyczny Nick',      'text-lime-500 font-extrabold',    45, 'Zielona poświata skażonego sygnału. Pachnie ozonem i ryzykiem.'),
        reward(36, $C, 'kolor',  'Ultrafioletowy Nick', 'text-violet-500 font-extrabold',  50, 'Widmo poza zakresem ludzkiego oka, ale Twój terminal je widzi.'),
        reward(5,  $C, 'avatar', 'Awatar: Rakieta',     'rocket',   50, 'Orbitalny wahadłowiec ze złomowiska. Ma więcej łat niż silników, ale dolatuje.'),
        reward(37, $C, 'avatar', 'Awatar: Procesor',    'cpu',      60, 'Rdzeń o sześćdziesięciu czterech wątkach, podkręcony poza specyfikację. Lekko się grzeje.'),
        reward(38, $C, 'avatar', 'Awatar: Android',     'bot',      65, 'Jednostka po wyczyszczeniu pamięci, z drugiej ręki. Mówi, że nic nie widziała. Wszyscy wiedzą, że widziała.'),
        reward(39, $C, 'avatar', 'Awatar: Oko Sieci',   'eye',      70, 'Implant optyczny podpięty do miejskiej kamery. Nic Ci nie umknie, zwłaszcza deadline.'),
        reward(40, $C, 'avatar', 'Awatar: Terminal',    'terminal', 55, 'Czarny ekran i migający kursor. Dla tych, którzy wolą wiersz poleceń od ludzkich słów.'),
        reward(41, $C, 'avatar', 'Awatar: Wyładowanie', 'zap',      55, 'Przeskok napięcia przez cały korpus. Budzi serwery i niecierpliwych współpracowników.'),
        reward(42, $C, 'ramka',  'Neonowa Obwódka',     'ring-2 ring-cyan-400 shadow-[0_0_10px_rgba(34,211,238,0.7)]',   90, 'Pętla światła owinięta wokół profilu. Trochę prądu, dużo stylu.'),
        reward(43, $C, 'ramka',  'Magentowa Poświata',  'ring-2 ring-fuchsia-500 shadow-[0_0_10px_rgba(217,70,239,0.7)]', 90, 'Szyld z zaułka nocnej dzielnicy. Przyciąga wzrok i podejrzane propozycje.'),
        reward(44, $C, 'ramka',  'Toksyczny Blask',     'ring-2 ring-lime-500 shadow-[0_0_10px_rgba(132,204,22,0.7)]',   90, 'Poświata przegrzanego reaktora. Zalecane noszenie z filtrem.'),
        reward(45, $C, 'tytul',  'Duch w Sieci',        'Duch w Sieci',        120, 'Nikt Cię nie widział i nikt nie wie, kto zamknął ten ticket. Ale jest zrobione.'),
        reward(46, $C, 'tytul',  'Łowca Zero-Dayów',    'Łowca Zero-Dayów',    120, 'Znajdujesz luki, zanim dotrą do nich wrogie korporacje.'),
        reward(47, $C, 'tytul',  'Pogromca Firewalli',  'Pogromca Firewalli',  130, 'Dla tych, którzy każdą zaporę traktują jak zaproszenie. Oczywiście w ramach testów penetracyjnych.'),
        reward(9,  $C, 'gildia_avatar', 'Herb Gildii: Statek', 'rocket', 80, 'Wasz okręt flagowy na każdym ekranie. Dokowanie zawsze o czasie.'),
        reward(48, $C, 'gildia_avatar', 'Herb Gildii: Oko Sieci', 'eye', 90, 'Logo, które patrzy na każdego, kto wchodzi do kanału. Czujne i odrobinę niepokojące.'),
        reward(49, $C, 'gildia_avatar', 'Herb Gildii: Rdzeń', 'cpu', 100, 'Jądro korporacji w jednym symbolu. Reszta to tylko peryferia.'),
        reward(50, $C, 'gildia_avatar', 'Herb Gildii: Piorun', 'zap', 90, 'Znak wyładowania w ciemności. Gildia, która uderza szybko i bez ostrzeżenia.'),
        reward(11, $C, 'gildia_tlo', 'Tło Gildii: Fioletowa Mgławica',  'mglawica', 100, 'Fioletowa poświata dalekiej mgławicy za oknem stacji. Cisza kosmosu i szum chłodzenia.'),
        reward(51, $C, 'gildia_tlo', 'Tło Gildii: Czarny Blok',         'blok',     100, 'Gładki beton, przygaszone światła i jeden terminal w rogu. Minimalizm podziemnej kryjówki.'),
        reward(52, $C, 'gildia_tlo', 'Tło Gildii: Rdzawe Przedmieścia', 'rdza',     100, 'Pomarańczowy smog nad opuszczoną dzielnicą przemysłową. Pracuje się tu po godzinach, gdy miasto śpi.'),
        reward(70, $F, 'tytul', 'Weteran Wypraw',      'Weteran Wypraw',      50,  'Blizny, które mówią więcej niż pergamin z odznaczeniami. Dla tych, którzy wrócili z dziesięciu misji.', 'weteran'),
        reward(71, $C, 'tytul', 'Weteran Sieci',       'Weteran Sieci',       50,  'Dziesięć zleceń, dziesięć wyjść z pułapki. Twój profil ma już swoją legendę w podziemiu.', 'weteran'),
        reward(72, $F, 'tytul', 'Żywa Legenda',        'Żywa Legenda',        100, 'Bardowie układają o Tobie pieśni, choć nie zawsze poprawnie. Dwadzieścia pięć misji za Tobą.', 'legenda'),
        reward(73, $C, 'tytul', 'Legenda Podziemia',   'Legenda Podziemia',   100, 'Imię, które szepcze się na kanałach bez logów. Dwadzieścia pięć zleceń wykonanych bez śladu.', 'legenda'),
        reward(74, $F, 'tytul', 'Pan Terminów',        'Pan Terminów',        60,  'Zegary w całym grodzie bije się według Twoich dostaw. Pięć misji oddanych przed czasem.', 'punktualny'),
        reward(75, $C, 'tytul', 'Zero Opóźnień',       'Zero Opóźnień',       60,  'Pakiety docierają, zanim ktoś zdąży zapytać o status. Pięć zleceń w terminie.', 'punktualny'),
        reward(76, $F, 'tytul', 'Głos Gildii',         'Głos Gildii',         40,  'Kiedy Ty zabierasz głos w karczmie, nawet bardowie milkną. Dziesięć komentarzy to nie przypadek.', 'gadula'),
        reward(77, $C, 'tytul', 'Szept w Eterze',      'Szept w Eterze',      40,  'Twoje wiadomości krążą w sieci szybciej niż pogłoski. Dziesięć komentarzy za Tobą.', 'gadula'),
        reward(78, $F, 'ramka', 'Ogniste Obramowanie', 'ring-2 ring-orange-500 shadow-[0_0_8px_rgba(249,115,22,0.6)]', 80, 'Płomień, który nie gaśnie, bo Ty nie przerywasz serii. Pięć dni z rzędu przy zadaniach.', 'passa'),
        reward(79, $C, 'ramka', 'Plazmowy Płomień',    'ring-2 ring-orange-400 shadow-[0_0_10px_rgba(251,146,60,0.7)]', 80, 'Rozgrzana plazma wokół Twojego awatara. Pięć dni pracy bez przerwy i bez awarii chłodzenia.', 'passa'),
        reward(80, $F, 'tytul', 'Zaprawiony w Boju',   'Zaprawiony w Boju',   60,  'Piąty poziom to dopiero początek, ale już nikt nie nazwie Cię nowicjuszem.', 'poziom5'),
        reward(81, $C, 'tytul', 'Doświadczony Netrunner', 'Doświadczony Netrunner', 60, 'Piąty poziom i stabilne połączenie. Sieć zna już Twój podpis.', 'poziom5'),
    ];
    $catalog = [];
    foreach ($list as $r) {
        $catalog[$r['id_nagrody']] = $r;
    }
    return $catalog;
}

const PLAYER_REWARD_COLUMNS = [
    'kolor'  => 'kolor_nicku',
    'avatar' => 'avatar_ikona',
    'ramka'  => 'ramka_profilu',
    'tytul'  => 'tytul_kosmetyczny',
];
const GUILD_REWARD_COLUMNS = [
    'gildia_avatar' => 'avatar_gildii',
    'gildia_tlo'    => 'tlo_szablonu',
];
