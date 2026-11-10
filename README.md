# e-Gildia

Aplikacja do zarządzania zadaniami zespołu z elementami RPG.

## Instrukcja uruchomienia
1. XAMPP: uruchom Apache i MySQL, skopiuj folder do `htdocs/`.
2. phpMyAdmin: zaimportuj `e_gildia.sql` (baza `e_gildia`). 
3. Otwórz `http://localhost/<folder>/e-gildia.php`.

## Architektura
- `e-gildia.php` – strona (React), `api.php` – API REST (JSON), MySQL.
- `src/Http.php` – żądanie, sesja, router tras. `src/Kontrolery.php` – kontrolery.
- `src/Uslugi.php` – logika. `src/Repozytoria.php` – dostęp do bazy.
- `src/Style.php` – style opisów AI. `src/Nagrody.php` – katalog nagród.
- `api.php` składa obiekty ręcznie.

## Trasy API
| Metoda | Zasób | Opis |
|---|---|---|
| POST / DELETE | `sesje` | logowanie / wylogowanie |
| POST | `uzytkownicy` | rejestracja |
| PATCH | `profil` | zmiana klasy postaci |
| GET | `dane`, `opisy` | dane aplikacji, opisy sklepu |
| POST | `gildie` | nowa gildia |
| POST | `gildie/{id}/czlonkowie` | dołączenie do gildii |
| PATCH / DELETE | `czlonkowie/{id}` | zmiana roli / usunięcie członka |
| POST | `gildie/{id}/zadania` | nowe zadanie |
| PATCH / DELETE | `zadania/{id}` | edycja / usunięcie zadania |
| PATCH | `zadania/{id}/status` | zmiana statusu |
| PATCH | `zadania/{id}/przypisania/{id}` | status czynności członka |
| POST | `zadania/{id}/zatwierdzenie` | zatwierdzenie misji |
| POST | `zadania/{id}/archiwum`, `gildie/{id}/archiwum` | archiwizacja |
| POST | `zadania/{id}/komentarze` | nowy komentarz |
| DELETE | `komentarze/{id}` | usunięcie komentarza |
| POST | `gildie/{id}/zakupy` | zakup / założenie nagrody |
| DELETE | `gildie/{id}/zakupy` | ustawienia domyślne wyglądu profilu |
| POST | `gildie/{id}/fabula`, `gildie/{id}/opisy` | opis zadania od AI, odświeżenie opisów sklepu |
