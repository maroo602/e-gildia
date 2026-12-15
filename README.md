# e-Gildia

Projekt i implementacja aplikacji webowej wspierającej organizację pracy zespołowej na przykładzie menedżera zadań e-Gildia. Wersja 3.0.0 (Laravel 12, PHP 8.2+, MySQL, React).

## Opis

W wyniku realizacji prac powstała aplikacja internetowa e-Gildia. Zadania są w niej misjami, a członkowie zespołu postaciami w gildii, które zdobywają punkty doświadczenia (XP), złoto, poziomy i osiągnięcia. Gildię można założyć lub dołączyć do istniejącej za pomocą kodu zaproszenia. W gildii obowiązują role: Mistrz Gry, który zakłada zadania i zatwierdza ich wykonanie, oraz gracz. System obejmuje część serwerową, kliencką i bazę danych, a opisy zadań generuje zewnętrzny model językowy.

Użytkownicy zdobywają punkty doświadczenia (XP), złoto (wirtualną walutę), poziomy i osiągnięcia, a złoto wydają w sklepie nagród na elementy wyglądu postaci i gildii. Aplikacja umożliwia bezpieczną rejestrację (hasła przechowywane jako skróty, limit nieudanych prób logowania, jednorazowy kod do odzyskania hasła) i zarządzanie kontem oraz profilem zespołu, a także obsługę tablicy zadań z mechanizmem Drag & Drop, wyszukiwaniem i filtrami. Zadania mają terminy i priorytety, można je komentować i archiwizować.

Rywalizację zapewniają rankingi graczy i gildii razem z sezonowym konkursem między zespołami z nagrodami i odznakami. Powiadomienia informują o przypisanych zadaniach, ich zatwierdzeniu, terminach, wynikach sezonu i nowych odznakach. Zewnętrzny model językowy generuje opisy zadań w wybranym stylu (standardowym, biznesowym, fantasy lub sci-fi), a także opisy sezonów i nagród w sklepie. Efektem pracy jest działający system informatyczny, obejmujący część serwerową, kliencką i bazę danych.

## Wymagania

- PHP 8.2 lub nowszy z rozszerzeniami wymaganymi przez Laravela. 
- Composer 2.
- MySQL 8 lub MariaDB 10.4+.
- Przeglądarka z dostępem do internetu: React, Tailwind CSS, Babel i czcionka są ładowane z zewnętrznych serwerów (CDN).

## Instalacja

1. **Rozpakuj paczkę** do folderu `C:\xampp\htdocs\`. Powstanie folder `C:\xampp\htdocs\e_gildia`.
2. **Uruchom serwery.** W XAMPP Control Panel kliknij *Start* przy **Apache** i przy **MySQL**.
3. **Utwórz bazę danych.** Otwórz `http://localhost/phpmyadmin`, kliknij *Nowa*, wpisz nazwę `e_gildia`, wybierz porównywanie `utf8mb4_unicode_ci` i kliknij *Utwórz*. Potem otwórz zakładkę *Import*, wybierz plik `e_gildia.sql` z folderu projektu i kliknij *Wykonaj*. Plik zawiera strukturę 14 tabel oraz wyzwalacz, nie zawiera żadnych danych.
4. **Zainstaluj zależności.** Otwórz folder projektu w terminalu (w Eksploratorze plików: prawy przycisk myszy w folderze, *Otwórz w terminalu*) i wpisz:
   ```
   composer install
   ```
   Poczekaj do końca. W folderze pojawi się katalog `vendor`.
5. **Otwórz aplikację** w przeglądarce: `http://localhost/e_gildia/public/`

## Pierwsze kroki

Aplikacja startuje z pustą bazą, bez gotowych kont.

1. Na ekranie logowania wybierz *Rejestracja*, podaj nazwę użytkownika (unikalną), e-mail i hasło (co najmniej 8 znaków) oraz klasy postaci. Pierwsze zarejestrowane konto ma numer 1 i jest administratorem, więc zarejestruj je jako pierwsze.
2. Po zalogowaniu w zakładce *Gildia* załóż gildię. Zostajesz w niej Mistrzem Gry: zakładasz zadania, przypisujesz je członkom i zatwierdzasz ich wykonanie (wtedy członkowie dostają XP i złoto).
3. Kod zaproszenia widoczny w zakładce *Gildia* przekaż zespołowi. Pozostałe osoby rejestrują się i wpisują ten kod w polu *Dołącz kodem zaproszenia*.
4. Sezon konkursu między gildiami rozpoczyna i kończy administrator aplikacji w zakładce *Ranking*. Administratorem jest konto z numeru podanego w `EGILDIA_ADMINS` w pliku `.env` (domyślnie `1`, czyli pierwsze założone konto). Do rankingów (gildii w sezonie, graczy tygodnia i wszech czasów) liczą się tylko gildie, które mają co najmniej 2 członków. W trakcie sezonu Mistrz Gry nie może usuwać członków gildii. Złoto członkowie wydają w zakładce *Sklep*.

## Konfiguracja (`.env`)

| Zmienna | Znaczenie |
|---|---|
| `APP_URL` | adres aplikacji (domyślnie `localhost\e_gildia\public`) |
| `APP_DEBUG` | `false`; szczegóły błędów trafiają do `storage/logs/laravel.log` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | połączenie z bazą MySQL |
| `LLM_KEY` | klucz API modelu językowego |
| `LLM_MODEL`, `LLM_BASE` | model (domyślnie `openai/gpt-oss-120b`) i adres API zgodnego z OpenAI (domyślnie `https://api.groq.com/openai/v1`) |
| `EGILDIA_ADMINS` | numery kont administratorów (kolumna `id_uzytkownika` w tabeli `uzytkownicy`), oddzielone przecinkami, np. `1,4`; tylko oni rozpoczynają i kończą sezony (domyślnie `1`) |
| `MAIL_MODE` | `log` (domyślnie): wiadomości, w tym kody resetu hasła, zapisują się w pliku `storage/app/poczta.log.php`; `mail`: wysyłka funkcją `mail()` PHP |
| `MAIL_FROM` | adres nadawcy przy `MAIL_MODE=mail` |


## Architektura

| Warstwa | Gdzie | Co robi |
|---|---|---|
| Trasy | `routes/web.php` | strona (`/`) i API REST pod `api/...` (34 trasy API) |
| Middleware | `app/Http/Middleware` | `EnsureLoggedIn` (401, kod AUTH), `RequireJson` (415) |
| Żądanie | `app/Http/ApiRequest.php` | JSON z ciała i walidatory pól (`int`, `text`, `day`, `oneOf`, `items`) |
| Kontrolery | `app/Http/Controllers` | cienka warstwa: żądanie, usługa, odpowiedź JSON |
| Usługi | `app/Services` | logika biznesowa (zadania, gildie, konta, powiadomienia, limit prób, sklep, sezony, AI) |
| Repozytoria | `app/Repositories` | zapytania SQL (wzorzec Repository) |
| Strategia | `app/Styles` | style opisów zadań: Standardowy, Biznesowy, Fantasy, Sci-Fi |
| Fabryka | `app/Rewards` | katalog nagród sklepu |
| Pomocnicze | `app/Support` | `Database` (nakładka na DB Laravela), `UserSession`, `Config`, stałe gry |
| Błędy | `bootstrap/app.php` | błędy API zawsze jako JSON `{success:false, error}` |
| Widok | `resources/views/app.blade.php` | szkielet strony (Tailwind, React, Babel z CDN) |
| Frontend | `public/materialy/app.jsx` | cała aplikacja React |
