# e-Gildia

Aplikacja do zarządzania zadaniami zespołu z elementami RPG (PHP + MySQL + React).

## Uruchomienie
1. XAMPP: uruchom Apache i MySQL, skopiuj folder do `htdocs/`.
2. phpMyAdmin: zaimportuj `e_gildia.sql` (baza `e_gildia`).
3. Opcjonalnie AI: skopiuj `config.local.php.example` jako `config.local.php` i wpisz klucz API (bez klucza używane są szablony).
4. Otwórz `http://localhost/<folder>/e-gildia.php`.

## Architektura
- `e-gildia.php` – strona (React), `api.php` – API REST (JSON), MySQL.
- `src/Http.php` – żądanie, sesja, router tras. `src/Kontrolery.php` – kontrolery.
- `src/Uslugi.php` – logika (usługi). `src/Repozytoria.php` – dostęp do bazy (wzorzec Repository).
- `src/Style.php` – style opisów AI (wzorzec Strategy). `src/Nagrody.php` – katalog nagród (wzorzec Factory).
- `api.php` składa obiekty ręcznie (wstrzykiwanie zależności).

## Trasy API (adres: `api.php/<zasób>`)
| Metoda | Zasób | Opis |
|---|---|---|
| POST / DELETE | `sesje` | logowanie / wylogowanie |
| POST | `uzytkownicy` | rejestracja |
| GET | `dane`, `opisy` | dane aplikacji, opisy sklepu |
| POST | `gildie` | nowa gildia |
| POST | `gildie/{id}/czlonkowie` | dołączenie do gildii |
| PATCH / DELETE | `czlonkowie/{id}` | zmiana roli / usunięcie członka |
| POST | `gildie/{id}/zadania` | nowe zadanie |
| PATCH / DELETE | `zadania/{id}` | edycja / usunięcie zadania |
| PATCH | `zadania/{id}/status` | zmiana statusu |
| PATCH | `zadania/{id}/przypisania/{id}` | status obowiązku członka |
| POST | `zadania/{id}/zatwierdzenie` | zatwierdzenie misji (XP i złoto) |
| POST | `zadania/{id}/archiwum`, `gildie/{id}/archiwum` | archiwizacja |
| POST | `gildie/{id}/zakupy` | zakup / założenie nagrody |
| POST | `gildie/{id}/fabula`, `gildie/{id}/opisy` | opis zadania od AI, odświeżenie opisów sklepu |
