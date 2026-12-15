SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;

CREATE TABLE `uzytkownicy` (
  `id_uzytkownika` int(11) NOT NULL,
  `nazwa_uzytkownika` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `haslo_hash` varchar(255) NOT NULL,
  `data_utworzenia` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `gildie` (
  `id_gildii` int(11) NOT NULL,
  `nazwa` varchar(100) NOT NULL,
  `opis` text DEFAULT NULL,
  `kod_zaproszenia` varchar(12) NOT NULL,
  `avatar_gildii` varchar(50) DEFAULT 'shield',
  `tlo_szablonu` varchar(255) DEFAULT '',
  `data_utworzenia` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `czlonkowie_gildii` (
  `id_czlonka` int(11) NOT NULL,
  `id_uzytkownika` int(11) NOT NULL,
  `id_gildii` int(11) NOT NULL,
  `rola` enum('MISTRZ_GRY','GRACZ') DEFAULT 'GRACZ',
  `klasa_postaci` varchar(100) DEFAULT 'Nowicjusz',
  `punkty_xp` int(11) DEFAULT 0,
  `wirtualna_waluta` int(11) DEFAULT 0,
  `kolor_nicku` varchar(100) DEFAULT '',
  `avatar_ikona` varchar(50) DEFAULT 'user',
  `ramka_profilu` varchar(100) DEFAULT '',
  `tytul_kosmetyczny` varchar(100) DEFAULT '',
  `zakupione_nagrody` text DEFAULT NULL,
  `data_dolaczenia` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `zadania` (
  `id_zadania` int(11) NOT NULL,
  `id_gildii` int(11) NOT NULL,
  `utworzone_przez` int(11) NOT NULL,
  `tytul` varchar(150) NOT NULL,
  `opis_podstawowy` text DEFAULT NULL,
  `opis_fabularny_ai` text DEFAULT NULL,
  `status` enum('DO_ZROBIENIA','W_TRAKCIE','DO_WERYFIKACJI','ZAKONCZONE') DEFAULT 'DO_ZROBIENIA',
  `nagroda_xp` int(11) DEFAULT 10,
  `nagroda_waluta` int(11) DEFAULT 5,
  `theme` varchar(50) DEFAULT 'DEFAULT',
  `data_utworzenia` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_zakonczenia` timestamp NULL DEFAULT NULL,
  `zarchiwizowane` tinyint(1) NOT NULL DEFAULT 0,
  `data_archiwizacji` timestamp NULL DEFAULT NULL,
  `termin` date DEFAULT NULL,
  `priorytet` enum('NISKI','SREDNI','WYSOKI','KRYTYCZNY') NOT NULL DEFAULT 'SREDNI',
  `data_oddania` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `przypisanie_zadan` (
  `id_czlonka` int(11) NOT NULL,
  `id_zadania` int(11) NOT NULL,
  `czynnosc` varchar(150) DEFAULT NULL,
  `status_zad` enum('DO_ZROBIENIA','W_TRAKCIE','ZAKONCZONE') DEFAULT 'DO_ZROBIENIA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$
CREATE TRIGGER `sprawdz_ukonczenie_zadania` AFTER UPDATE ON `przypisanie_zadan` FOR EACH ROW BEGIN
    DECLARE liczba_wszystkich INT;
    DECLARE liczba_zakonczonych INT;
    DECLARE aktualny_status_glownego VARCHAR(50);

    IF NEW.status_zad != OLD.status_zad THEN

        SELECT COUNT(*) INTO liczba_wszystkich
        FROM przypisanie_zadan
        WHERE id_zadania = NEW.id_zadania;

        SELECT COUNT(*) INTO liczba_zakonczonych
        FROM przypisanie_zadan
        WHERE id_zadania = NEW.id_zadania AND status_zad = 'ZAKONCZONE';
        
        SELECT status INTO aktualny_status_glownego
        FROM zadania 
        WHERE id_zadania = NEW.id_zadania;

        IF liczba_wszystkich > 0 AND liczba_wszystkich = liczba_zakonczonych THEN
            UPDATE zadania
            SET status = 'DO_WERYFIKACJI'
            WHERE id_zadania = NEW.id_zadania;
            
        ELSEIF NEW.status_zad = 'W_TRAKCIE' AND aktualny_status_glownego = 'DO_ZROBIENIA' THEN
            UPDATE zadania
            SET status = 'W_TRAKCIE'
            WHERE id_zadania = NEW.id_zadania;
        END IF;

    END IF;
END
$$
DELIMITER ;

ALTER TABLE `uzytkownicy`
  ADD PRIMARY KEY (`id_uzytkownika`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `nazwa_uzytkownika` (`nazwa_uzytkownika`);

ALTER TABLE `gildie`
  ADD PRIMARY KEY (`id_gildii`),
  ADD UNIQUE KEY `kod_zaproszenia` (`kod_zaproszenia`);

ALTER TABLE `czlonkowie_gildii`
  ADD PRIMARY KEY (`id_czlonka`),
  ADD UNIQUE KEY `uniq_uzytkownik_gildia` (`id_uzytkownika`,`id_gildii`),
  ADD KEY `id_uzytkownika` (`id_uzytkownika`),
  ADD KEY `id_gildii` (`id_gildii`);

ALTER TABLE `zadania`
  ADD PRIMARY KEY (`id_zadania`),
  ADD KEY `id_gildii` (`id_gildii`),
  ADD KEY `utworzone_przez` (`utworzone_przez`),
  ADD KEY `idx_gildia_archiwum` (`id_gildii`,`zarchiwizowane`);

ALTER TABLE `przypisanie_zadan`
  ADD PRIMARY KEY (`id_czlonka`,`id_zadania`),
  ADD KEY `id_zadania` (`id_zadania`);

ALTER TABLE `uzytkownicy` MODIFY `id_uzytkownika` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `gildie` MODIFY `id_gildii` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `czlonkowie_gildii` MODIFY `id_czlonka` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `zadania` MODIFY `id_zadania` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `czlonkowie_gildii`
  ADD CONSTRAINT `czlonkowie_gildii_ibfk_1` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`),
  ADD CONSTRAINT `czlonkowie_gildii_ibfk_2` FOREIGN KEY (`id_gildii`) REFERENCES `gildie` (`id_gildii`);

ALTER TABLE `zadania`
  ADD CONSTRAINT `zadania_ibfk_1` FOREIGN KEY (`id_gildii`) REFERENCES `gildie` (`id_gildii`),
  ADD CONSTRAINT `zadania_ibfk_2` FOREIGN KEY (`utworzone_przez`) REFERENCES `czlonkowie_gildii` (`id_czlonka`);

ALTER TABLE `przypisanie_zadan`
  ADD CONSTRAINT `przypisanie_zadan_ibfk_1` FOREIGN KEY (`id_czlonka`) REFERENCES `czlonkowie_gildii` (`id_czlonka`),
  ADD CONSTRAINT `przypisanie_zadan_ibfk_2` FOREIGN KEY (`id_zadania`) REFERENCES `zadania` (`id_zadania`);

CREATE TABLE `komentarze` (
  `id_komentarza` int(11) NOT NULL AUTO_INCREMENT,
  `id_zadania` int(11) NOT NULL,
  `id_czlonka` int(11) DEFAULT NULL,
  `tresc` text NOT NULL,
  `data_utworzenia` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_komentarza`),
  KEY `idx_komentarz_zadanie` (`id_zadania`),
  KEY `idx_komentarz_czlonek` (`id_czlonka`),
  CONSTRAINT `komentarze_ibfk_1` FOREIGN KEY (`id_zadania`) REFERENCES `zadania` (`id_zadania`) ON DELETE CASCADE,
  CONSTRAINT `komentarze_ibfk_2` FOREIGN KEY (`id_czlonka`) REFERENCES `czlonkowie_gildii` (`id_czlonka`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `opisy_generowane` (
  `rodzaj` varchar(20) NOT NULL,
  `klucz` varchar(40) NOT NULL,
  `opis` text NOT NULL,
  `data_generacji` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`rodzaj`,`klucz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `historia_xp` (
  `id_wpisu` int(11) NOT NULL AUTO_INCREMENT,
  `id_czlonka` int(11) DEFAULT NULL,
  `id_gildii` int(11) NOT NULL,
  `id_zadania` int(11) DEFAULT NULL,
  `xp` int(11) NOT NULL,
  `waluta` int(11) NOT NULL DEFAULT 0,
  `data` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_wpisu`),
  KEY `idx_historia_data` (`data`),
  KEY `idx_historia_czlonek` (`id_czlonka`),
  KEY `idx_historia_gildia` (`id_gildii`),
  CONSTRAINT `historia_xp_ibfk_1` FOREIGN KEY (`id_czlonka`) REFERENCES `czlonkowie_gildii` (`id_czlonka`) ON DELETE SET NULL,
  CONSTRAINT `historia_xp_ibfk_2` FOREIGN KEY (`id_gildii`) REFERENCES `gildie` (`id_gildii`),
  CONSTRAINT `historia_xp_ibfk_3` FOREIGN KEY (`id_zadania`) REFERENCES `zadania` (`id_zadania`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sezony` (
  `id_sezonu` int(11) NOT NULL AUTO_INCREMENT,
  `nazwa` varchar(100) NOT NULL,
  `opis` varchar(400) NOT NULL DEFAULT '',
  `data_start` date NOT NULL,
  `data_koniec` date NOT NULL,
  `status` enum('AKTYWNY','ZAKONCZONY') NOT NULL DEFAULT 'AKTYWNY',
  `utworzony_przez` int(11) NOT NULL,
  `mvp_nazwa` varchar(50) DEFAULT NULL,
  `mvp_gildia` varchar(100) DEFAULT NULL,
  `mvp_xp` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_sezonu`),
  CONSTRAINT `sezony_ibfk_1` FOREIGN KEY (`utworzony_przez`) REFERENCES `uzytkownicy` (`id_uzytkownika`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `wyniki_sezonu` (
  `id_sezonu` int(11) NOT NULL,
  `id_gildii` int(11) NOT NULL,
  `miejsce` int(11) NOT NULL,
  `punkty` int(11) NOT NULL,
  `czlonkowie` int(11) NOT NULL,
  `wynik` decimal(10,1) NOT NULL,
  PRIMARY KEY (`id_sezonu`,`id_gildii`),
  CONSTRAINT `wyniki_sezonu_ibfk_1` FOREIGN KEY (`id_sezonu`) REFERENCES `sezony` (`id_sezonu`) ON DELETE CASCADE,
  CONSTRAINT `wyniki_sezonu_ibfk_2` FOREIGN KEY (`id_gildii`) REFERENCES `gildie` (`id_gildii`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `odznaki` (
  `id_odznaki` int(11) NOT NULL AUTO_INCREMENT,
  `id_czlonka` int(11) NOT NULL,
  `id_sezonu` int(11) NOT NULL,
  `typ` enum('MISTRZ','PODIUM','MVP') NOT NULL,
  `nazwa` varchar(150) NOT NULL,
  `data_przyznania` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_odznaki`),
  KEY `idx_odznaki_czlonek` (`id_czlonka`),
  CONSTRAINT `odznaki_ibfk_1` FOREIGN KEY (`id_czlonka`) REFERENCES `czlonkowie_gildii` (`id_czlonka`) ON DELETE CASCADE,
  CONSTRAINT `odznaki_ibfk_2` FOREIGN KEY (`id_sezonu`) REFERENCES `sezony` (`id_sezonu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `proby_logowania` (
  `id_proby` bigint(20) NOT NULL AUTO_INCREMENT,
  `zakres` varchar(20) NOT NULL,
  `klucz` varchar(100) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `data` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_proby`),
  KEY `idx_proby_klucz` (`zakres`,`klucz`,`ip`,`data`),
  KEY `idx_proby_ip` (`zakres`,`ip`,`data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `resety_hasel` (
  `id_resetu` int(11) NOT NULL AUTO_INCREMENT,
  `id_uzytkownika` int(11) NOT NULL,
  `kod_hash` char(64) NOT NULL,
  `wygasa` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_resetu`),
  UNIQUE KEY `kod_hash` (`kod_hash`),
  KEY `idx_reset_uzytkownik` (`id_uzytkownika`),
  CONSTRAINT `resety_hasel_ibfk_1` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `powiadomienia` (
  `id_powiadomienia` int(11) NOT NULL AUTO_INCREMENT,
  `id_uzytkownika` int(11) NOT NULL,
  `typ` enum('PRZYPISANIE','ZATWIERDZENIE','TERMIN','SEZON','ODZNAKA') NOT NULL,
  `tresc` varchar(255) NOT NULL,
  `id_obiektu` int(11) NOT NULL DEFAULT 0,
  `klucz` varchar(40) NOT NULL DEFAULT '',
  `przeczytane` tinyint(1) NOT NULL DEFAULT 0,
  `data` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_powiadomienia`),
  UNIQUE KEY `uniq_powiadomienie` (`id_uzytkownika`,`typ`,`id_obiektu`,`klucz`),
  KEY `idx_powiadomienia_uzytkownik` (`id_uzytkownika`,`przeczytane`),
  CONSTRAINT `powiadomienia_ibfk_1` FOREIGN KEY (`id_uzytkownika`) REFERENCES `uzytkownicy` (`id_uzytkownika`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
