
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `uzytkownicy` (`id_uzytkownika`, `nazwa_uzytkownika`, `email`, `haslo_hash`) VALUES
(1, 'admin',    'admin@egildia.test',    '$2y$10$OA8RTQFYU3NyW5F1pYC5a.pMpAoWNNaVMnCACstn4oHeJ7U24uGEu'),
(2, 'czlonek1', 'czlonek1@egildia.test', '$2y$10$.As46dZ/0I5pjAsI1aalTOI753vQTJBNhdre/C3K47lLLdC7GJfZ2'),
(3, 'czlonek2', 'czlonek2@egildia.test', '$2y$10$bUB/GHi/2OW9RLYOJGeoE.kG0PEilqiatZ10WgrFces0J8.4wV8H.');

INSERT INTO `gildie` (`id_gildii`, `nazwa`, `opis`, `kod_zaproszenia`, `avatar_gildii`, `tlo_szablonu`) VALUES
(1, 'Gildia Testowa', 'Gildia demonstracyjna z przykładowymi zadaniami, rankingiem i historią sezonu.', 'TEST-2345', 'shield', '');

INSERT INTO `czlonkowie_gildii` (`id_czlonka`, `id_uzytkownika`, `id_gildii`, `rola`, `klasa_postaci`, `punkty_xp`, `wirtualna_waluta`, `zakupione_nagrody`) VALUES
(1, 1, 1, 'MISTRZ_GRY', 'Rycerz Kodu (Backend) | Pilot Serwera (Backend)',           0, 250, '[]'),
(2, 2, 1, 'GRACZ',      'Mag Frontendu (UI) | Inżynier Interfejsów (UI)',            130, 246, '[]'),
(3, 3, 1, 'GRACZ',      'Łowca Bugów (QA) | Łowca Błędów (QA)',                      135, 346, '[]');

INSERT INTO `zadania` (`id_zadania`, `id_gildii`, `utworzone_przez`, `tytul`, `opis_podstawowy`, `opis_fabularny_ai`, `status`, `nagroda_xp`, `nagroda_waluta`, `theme`, `data_utworzenia`, `data_zakonczenia`, `zarchiwizowane`, `data_archiwizacji`, `termin`, `priorytet`, `data_oddania`) VALUES
(1, 1, 1, 'Przygotować makietę ekranu logowania', 'Makieta w wersji na telefon i komputer wraz z komunikatami błędów.', NULL,
    'DO_ZROBIENIA', 50, 20, 'DEFAULT', NOW() - INTERVAL 2 DAY, NULL, 0, NULL, CURDATE() + INTERVAL 3 DAY, 'WYSOKI', NULL),
(2, 1, 1, 'Zaprojektować schemat bazy danych', 'Diagram ERD, klucze obce i indeksy dla tabel zadań i członków.', 'Mag Danych musi spleść runy tabel tak, by żaden klucz nie zerwał się w boju.',
    'W_TRAKCIE', 120, 40, 'FANTASY', NOW() - INTERVAL 5 DAY, NULL, 0, NULL, CURDATE() + INTERVAL 1 DAY, 'KRYTYCZNY', NULL),
(3, 1, 1, 'Napisać testy jednostkowe', 'Pokryć testami serwisy zadań i gildii.', NULL,
    'DO_WERYFIKACJI', 80, 30, 'DEFAULT', NOW() - INTERVAL 6 DAY, NULL, 0, NULL, CURDATE() - INTERVAL 1 DAY, 'SREDNI', NOW() - INTERVAL 1 DAY),
(4, 1, 1, 'Skonfigurować środowisko deweloperskie', 'XAMPP, import bazy i konfiguracja połączenia.', NULL,
    'ZAKONCZONE', 30, 10, 'DEFAULT', NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 6 DAY, 0, NULL, NULL, 'NISKI', NOW() - INTERVAL 7 DAY),
(5, 1, 1, 'Opisać API w dokumentacji', 'Lista endpointów z przykładami zapytań i odpowiedzi.', 'Archiwum stacji musi poznać każdy kanał łączności, zanim wyruszy załoga.',
    'ZAKONCZONE', 60, 25, 'SCIFI', NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 8 DAY, 0, NULL, CURDATE() - INTERVAL 9 DAY, 'WYSOKI', NOW() - INTERVAL 10 DAY),
(6, 1, 1, 'Poprawić responsywność tablicy Kanban', 'Sprawdzić widok na wąskich ekranach telefonu.', NULL,
    'DO_ZROBIENIA', 25, 10, 'DEFAULT', NOW() - INTERVAL 1 DAY, NULL, 0, NULL, NULL, 'NISKI', NULL),
(7, 1, 1, 'Stary prototyp interfejsu', 'Zadanie z archiwum: pierwszy prototyp kafelków.', NULL,
    'ZAKONCZONE', 20, 5, 'DEFAULT', NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 25 DAY, 1, NOW() - INTERVAL 20 DAY, NULL, 'SREDNI', NOW() - INTERVAL 26 DAY),
(8, 1, 1, 'Poprawić widok profilu', 'Zadanie po terminie, żeby zobaczyć oznaczenie przeterminowanych.', NULL,
    'W_TRAKCIE', 40, 15, 'BUSINESS', NOW() - INTERVAL 9 DAY, NULL, 0, NULL, CURDATE() - INTERVAL 2 DAY, 'WYSOKI', NULL);

INSERT INTO `przypisanie_zadan` (`id_czlonka`, `id_zadania`, `czynnosc`, `status_zad`) VALUES
(2, 1, 'Makieta ekranu',        'DO_ZROBIENIA'),
(2, 2, 'Zapytania i indeksy',   'DO_ZROBIENIA'),
(3, 2, 'Diagram ERD',           'W_TRAKCIE'),
(3, 3, 'Testy jednostkowe',     'ZAKONCZONE'),
(2, 4, 'Konfiguracja środowiska', 'ZAKONCZONE'),
(2, 5, 'Opis endpointów',       'ZAKONCZONE'),
(3, 5, 'Przykłady zapytań',     'ZAKONCZONE'),
(3, 7, 'Prototyp kafelków',     'ZAKONCZONE'),
(2, 8, 'Poprawki widoku',       'W_TRAKCIE');

INSERT INTO `komentarze` (`id_zadania`, `id_czlonka`, `tresc`, `data_utworzenia`) VALUES
(2, 3, 'Diagram ERD jest gotowy do przeglądu, proszę o uwagi.', NOW() - INTERVAL 2 DAY),
(2, 1, 'Dodaj jeszcze tabelę powiadomień i klucze obce.', NOW() - INTERVAL 1 DAY),
(3, 3, 'Testy przechodzą, czekam na zatwierdzenie.', NOW() - INTERVAL 1 DAY);

INSERT INTO `historia_xp` (`id_czlonka`, `id_gildii`, `id_zadania`, `xp`, `waluta`, `data`) VALUES
(2, 1, 4,    30, 10, NOW() - INTERVAL 6 DAY),
(2, 1, 5,    75, 31, NOW() - INTERVAL 8 DAY),
(3, 1, 5,    75, 31, NOW() - INTERVAL 8 DAY),
(3, 1, 7,    20,  5, NOW() - INTERVAL 25 DAY),
(2, 1, NULL, 25,  5, NOW() - INTERVAL 50 DAY),
(3, 1, NULL, 40, 10, NOW() - INTERVAL 45 DAY);

INSERT INTO `sezony` (`id_sezonu`, `nazwa`, `opis`, `data_start`, `data_koniec`, `status`, `utworzony_przez`, `mvp_nazwa`, `mvp_gildia`, `mvp_xp`) VALUES
(1, 'Sezon próbny', 'Pierwszy, testowy sezon.', CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 31 DAY, 'ZAKONCZONY', 1, 'czlonek2', 'Gildia Testowa', 40);

INSERT INTO `wyniki_sezonu` (`id_sezonu`, `id_gildii`, `miejsce`, `punkty`, `czlonkowie`, `wynik`) VALUES
(1, 1, 1, 65, 3, 21.7);

INSERT INTO `odznaki` (`id_czlonka`, `id_sezonu`, `typ`, `nazwa`) VALUES
(1, 1, 'MISTRZ', 'Mistrz sezonu: Sezon próbny'),
(2, 1, 'MISTRZ', 'Mistrz sezonu: Sezon próbny'),
(3, 1, 'MISTRZ', 'Mistrz sezonu: Sezon próbny'),
(3, 1, 'MVP',     'MVP sezonu: Sezon próbny');

COMMIT;
