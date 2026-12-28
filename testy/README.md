# Instrukcja uruchomienia testów

Zawartość folderu `testy`:
- `testy_api.php` – testy API: funkcjonalne (TF), integracyjne (TI), bezpieczeństwa (TB) i struktury kodu (TS), 44 przypadki.
- `testy_limity.php` – testy limitów prób z jednego adresu IP (TB-06, TF-33), 2 przypadki.
- `selenium_ide/e-Gildia.side` – testy interfejsu użytkownika (TU) i wprowadzania danych (TD) w Selenium IDE, 23 przypadki.
- `atrapa.php` – atrapa usługi LLM, która podczas testów zastępuje GroqCloud.
- `.env` – konfiguracja testowa: zamiast prawdziwej usługi LLM ustawia atrapę i testowy klucz API.

Testy muszą być wykonywane na czystej bazie danych.

## Przygotowanie
1. W panelu XAMPP uruchom Apache i MySQL.
2. Zrób kopię swojego `.env` z głównego folderu aplikacji (`C:\xampp\htdocs\e_gildia\.env`), a potem podmień go na `.env` z folderu `testy`.
3. Wyczyść bazę: w phpMyAdmin usuń bazę `e_gildia`, utwórz ją ponownie (kodowanie `utf8mb4_unicode_ci`) i zaimportuj plik `e_gildia.sql`.

## Atrapa LLM
1. Otwórz terminal i przejdź do folderu testy:
   ```
   cd C:\xampp\htdocs\e_gildia\testy
   ```
2. Wpisz w terminalu:
   ```
   C:\xampp\php\php.exe -S 127.0.0.1:8081 atrapa.php
   ```
3. Nie zamykaj tego terminala. Atrapę zatrzymuje się klawiszami Ctrl+C.

## Testy API (PHP)
1. Otwórz drugi terminal i przejdź do folderu testy.
2. Wpisz w terminalu:
   ```
   C:\xampp\php\php.exe testy_api.php http://localhost/e_gildia/public 
   ```
3. Poczekaj na koniec testów.
4. Szczegółowe wyniki zapisują się do pliku `wyniki_testow.json`.

## Testy limitów (PHP)
1. Atrapa LLM musi działać.
2. W drugim terminalu, w folderze testy, wpisz:
   ```
   C:\xampp\php\php.exe testy_limity.php http://localhost/e_gildia/public 
   ```
3. Poczekaj na koniec testów.
4. Szczegółowe wyniki zapisują się do pliku `wyniki_limitow.json`.

Test można uruchomić na czystej bazie albo zaraz po `testy_api.php`.

## Testy interfejsu (Selenium IDE)
1. Wyczyść bazę.
2. Uruchom Selenium IDE i otwórz projekt `selenium_ide/e-Gildia.side`. Testy otwierają aplikację pod adresem `http://localhost/e_gildia/public/`.
3. Wybierz zestaw `Wszystkie testy (pusta baza)` i uruchom wszystkie testy z zestawu.
