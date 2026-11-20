# e-Gildia (Laravel)

Aplikacja do zarządzania zadaniami zespołu z elementami RPG. Wersja 2.2.1: backend na frameworku **Laravel** (PHP 8.2+), baza MySQL, frontend React (CDN) bez zmian.

## Uruchomienie
Potrzebne: PHP 8.2 lub nowszy (w XAMPP sprawdź `php -v`), Composer i MySQL.
1. XAMPP: uruchom MySQL. W phpMyAdmin zaimportuj `e_gildia.sql` (baza `e_gildia`).
2. W folderze projektu: `composer install`.
3. Skopiuj `.env.example` jako `.env` i wygeneruj klucz: `php artisan key:generate`.
4. Uruchom serwer: `php artisan serve` i otwórz `http://127.0.0.1:8000`.
   (Z XAMPP-em: `C:\xampp\php\php.exe artisan serve`. Przez Apache ustaw katalog główny na `public/`.)
5. Reset hasła: domyślnie (`MAIL_MODE=log` w `.env`) wiadomość z kodem zapisuje się do `storage/app/poczta.log.php` (otwórz plik w edytorze). Na serwerze z pocztą ustaw `MAIL_MODE=mail` i `MAIL_FROM=adres@twoja-domena.pl`.
6. Opcjonalnie AI: wpisz klucz w `.env` jako `LLM_KEY=`. Bez klucza używane są szablony. Klucza nie wklejaj do kodu ani na czat.

Konta testowe (opcjonalnie): zaimportuj `dane_testowe.sql` na pustą bazę, zaraz po `e_gildia.sql`. Konta: `admin` / `admin123` (Mistrz Gry), `czlonek1` i `czlonek2` / `gracz123`; kod zaproszenia gildii: `TEST-2345`. Ekran logowania podpowiada tylko te z nich, które istnieją w bazie i mają domyślne hasło. Nie importuj na serwerze publicznym i ustaw tam `EGILDIA_KONTA_TESTOWE=false` w `.env`.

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

Laravel zastąpił własny kod: router, obsługę żądań i sesji, połączenie z bazą oraz ręczne składanie obiektów (teraz robi to kontener zależności, więc usługi dostają repozytoria przez konstruktor). Zapytania do bazy zostały w SQL (bez Eloquenta), a baza powstaje z pliku `e_gildia.sql`.

## Trasy API (adres: `api/<zasób>`)
| Metoda | Zasób | Opis |
|---|---|---|
| POST / DELETE | `sesje` | logowanie / wylogowanie |
| GET | `konta-testowe` | konta do podpowiedzi na ekranie logowania (tylko istniejące z domyślnym hasłem, bez logowania) |
| POST | `uzytkownicy` | rejestracja |
| PATCH | `profil` | zmiana klasy postaci |
| PATCH | `konto` | zmiana nicku i e-maila (wymaga obecnego hasła) |
| PATCH | `konto/haslo` | zmiana hasła (wymaga obecnego hasła) |
| POST | `haslo/reset` | prośba o kod resetu hasła na e-mail (bez logowania) |
| POST | `haslo/ustaw` | ustawienie nowego hasła kodem z wiadomości (bez logowania) |
| POST | `powiadomienia/przeczytane` | oznaczenie powiadomienia (`{id}`) albo wszystkich jako przeczytane |
| GET | `dane`, `opisy` | dane aplikacji (gildie użytkownika, powiadomienia; `dane` z ETagiem i odpowiedzią 304), opisy sklepu |
| POST | `gildie` | nowa gildia |
| POST | `gildie/dolacz` | dołączenie do gildii kodem zaproszenia (`{kod, klasa_postaci}`) |
| POST | `gildie/{id}/kod` | nowy kod zaproszenia (Mistrz Gry), stary przestaje działać |
| PATCH / DELETE | `czlonkowie/{id}` | zmiana roli / usunięcie członka lub opuszczenie gildii (ostatni Mistrz Gry nie może zmienić roli ani wyjść: 409) |
| POST | `gildie/{id}/zadania` | nowe zadanie |
| PATCH / DELETE | `zadania/{id}` | edycja / usunięcie zadania |
| PATCH | `zadania/{id}/status` | zmiana statusu |
| PATCH | `zadania/{id}/przypisania/{member}` | status obowiązku członka |
| POST | `zadania/{id}/zatwierdzenie` | zatwierdzenie misji (XP i złoto) |
| POST | `zadania/{id}/archiwum`, `gildie/{id}/archiwum` | archiwizacja |
| POST | `zadania/{id}/komentarze` | nowy komentarz |
| DELETE | `komentarze/{id}` | usunięcie komentarza |
| GET | `ranking` | zakładka Ranking: sezon, ranking gildii, gracze tygodnia i wszech czasów, odznaki, poprzedni i wcześniejsze sezony |
| POST | `sezony` | start sezonu (Mistrz Gry), z opcjonalnym opisem |
| POST | `sezony/opis` | opis sezonu napisany przez AI na podstawie nazwy (Mistrz Gry) |
| POST | `sezony/{id}/zakonczenie` | zakończenie sezonu (założyciel), nagrody i odznaki |
| POST | `gildie/{id}/zakupy` | zakup / założenie nagrody |
| DELETE | `gildie/{id}/zakupy` | zdjęcie wszystkich nagród (ustawienia domyślne) |
| POST | `gildie/{id}/fabula`, `gildie/{id}/opisy` | opis zadania od AI, odświeżenie opisów sklepu |

## Zmiany w wersji 2.2.1
- **Konta testowe działają od razu:** nowy plik `dane_testowe.sql` (import po `e_gildia.sql`, na pustej bazie) zakłada konta `admin` / `admin123` (Mistrz Gry), `czlonek1` i `czlonek2` / `gracz123`, gildię „Gildia Testowa” (kod `TEST-2345`), zadania w każdym statusie (także po terminie i w archiwum), komentarze, historię punktów oraz zakończony sezon z odznakami. Ekran logowania podpowiada tylko konta, które istnieją w bazie i mają jeszcze domyślne hasło (po zmianie hasła podpowiedź znika). Na serwerze publicznym wyłącz podpowiedź: `EGILDIA_KONTA_TESTOWE=false` w `.env`.
- **Opuszczanie gildii:** gildia nie może zostać bez Mistrza Gry. Ostatni Mistrz Gry nie wyjdzie i nie zmieni sobie roli na gracza, dopóki ktoś inny nie przejmie roli (przycisk jest wyłączony z wyjaśnieniem, a serwer odrzuca takie żądanie kodem 409). Zadania wychodzącego członka przechodzą na innego Mistrza Gry, jego przypisania znikają. Jedyny członek gildii, która ma zadania, nie może jej opuścić. Błąd 409 ma teraz właściwy komunikat. „Opuść gildię” i „Usuń” członka pytają o potwierdzenie.
- **Lżejsze odświeżanie:** `GET dane` zwraca ETag. Gdy nic się nie zmieniło, serwer odpowiada 304 bez treści, a aplikacja nie przerysowuje widoku. Po nieudanych odświeżeniach odstęp rośnie (60 s, 120 s, 240 s) i wraca do 30 s po pierwszym udanym.
- **Okna dialogowe:** Escape zamyka okno, Tab krąży po jego elementach, po zamknięciu fokus wraca na przycisk, który je otworzył, a strona pod spodem się nie przewija. Formularz zadania z niezapisanymi zmianami pyta przed zamknięciem. Okno usuwania zaczyna od przycisku „Anuluj”.

## Zmiany w wersji 2.2.0
- **Przenoszenie zadań bez myszki:** na karcie zadania jest lista „Przenieś do…”, więc tablicę da się obsłużyć na telefonie i z klawiatury (przeciąganie nadal działa). Gracz nie zobaczy kolumny „Zakończone” (zatwierdza ją tylko Mistrz Gry).
- **Limit prób logowania:** po 5 błędnych hasłach dla jednego loginu z tego samego adresu IP (albo 30 błędach z jednego IP) logowanie jest blokowane na 10 minut (odpowiedź 429 z czasem oczekiwania). Ten sam mechanizm chroni zmianę hasła, kody resetu (10 prób) i kody zaproszeń (10 prób).
- **Dołączanie do gildii kodem:** każda gildia ma kod zaproszenia (np. `K7M2-9QXA`). Widzi go i może wygenerować nowy tylko Mistrz Gry (stary przestaje działać). Lista wszystkich gildii nie jest już pokazywana, a trasa dołączania po numerze gildii została usunięta.
- **Konto:** w zakładce Profil można zmienić nick, e-mail (po podaniu hasła) i hasło. Na ekranie logowania jest „Nie pamiętasz hasła?”: kod resetu (ważny 30 minut, jednorazowy, w bazie tylko jego skrót) przychodzi e-mailem. Hasło musi mieć co najmniej 8 znaków, a rejestracja sprawdza format e-maila.
- **Wyszukiwarka i filtry tablicy:** szukanie po tytule, opisie i osobach oraz filtry: osoba (w tym „Moje zadania”), priorytet, termin (po terminie, w ciągu 7 dni, bez terminu). Działają też w archiwum.
- **Odświeżanie danych:** dane odświeżają się same co 30 s (gdy karta jest widoczna i nie edytujesz zadania) oraz po powrocie na kartę. Przycisk ↻ w nagłówku odświeża od razu.
- **Powiadomienia:** dzwonek w nagłówku z licznikiem nieprzeczytanych. Dostajesz powiadomienia o przypisaniu do zadania, zatwierdzeniu misji (z XP i złotem), zbliżającym się lub minionym terminie (do 2 dni przed i do 14 dni po), końcu sezonu (też przypomnienie na 2 dni przed) i nowej odznace. Kliknięcie otwiera zadanie, ranking lub profil.
- **Historia sezonów:** w Rankingu pod poprzednim sezonem jest lista wcześniejszych (do 12) z wynikami gildii, opisem i MVP.
- **Baza:** nowa kolumna `gildie.kod_zaproszenia` oraz tabele `proby_logowania`, `resety_hasel`, `powiadomienia`.

## Zmiany w wersji 2.1.0
- **Wygląd:** motyw zadania (Standardowy, Biznesowy, Fantasy, Sci-Fi) nie zmienia już szablonu całej strony. Zmienia się tylko kolor logo e-Gildii (kolor nazwy w nagłówku też). Strona tytułowa i motyw Standardowy mają logo główne.
- **Ranking:** zasady punktacji i nagród są pod przyciskiem „Pokaż zasady punktacji” i rozwijają się dopiero po kliknięciu.
- **Opis sezonu:** Mistrz Gry może wpisać opis sezonu albo wygenerować go przyciskiem „Generuj opis AI” na podstawie nazwy (tak jak opisy zadań i sklepu; bez klucza API lub przy błędzie użyty zostaje szablon). Opis widać przy aktywnym i poprzednim sezonie.
- **Baza:** nowa kolumna `sezony.opis`.

## Zmiany w wersji 2.0.0
- **Style zadań:** do wyboru Standardowy, Biznesowy, Fantasy i Sci-Fi. Styl Biznesowy zamienia opis zadania na rzeczowe zlecenie (kontekst, cel, oczekiwany rezultat) i ma własne nazwy stanowisk (np. „Programista backend”).
- **Grywalizacja:** nowa zakładka *Ranking*. Sezony konkursu między gildiami (Mistrz Gry startuje sezon na 7-90 dni), ranking gildii (punkty XP na członka), ranking graczy tygodnia i wszech czasów, nagrody na koniec sezonu (złoto dla podium i MVP) oraz odznaki sezonowe w profilu. W gildii ranking pokazuje medale i ile XP brakuje do wyższego miejsca.
- **Framework:** backend przeniesiony na Laravel 12 (trasy, middleware, kontener zależności, sesja, warstwa bazy, obsługa błędów).
- **Wersja** aplikacji (2.1.0) widoczna na stronie tytułowej (ekran logowania).
- **Baza:** nowe tabele `historia_xp`, `sezony`, `wyniki_sezonu`, `odznaki`.
