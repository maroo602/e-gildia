<?php
declare(strict_types=1);
error_reporting(E_ALL);
set_time_limit(0);
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$envFile = $argv[2] ?? __DIR__ . '/../.env';
$only = $argv[3] ?? '';
$appDir = dirname(realpath($envFile));
$mock = 'http://127.0.0.1:8081';
$pass = 'Haslo1234';

$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    if ($l[0] !== '#' && str_contains($l, '=')) {
        [$k, $v] = explode('=', $l, 2);
        $env[trim($k)] = trim($v, " \t\"'");
    }
}
$driver = $env['DB_CONNECTION'] ?? 'mysql';
$pdo = $driver === 'sqlite'
    ? new PDO('sqlite:' . $env['DB_DATABASE'])
    : new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $env['DB_DATABASE']), $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
if ($driver === 'sqlite') {
    $pdo->exec('PRAGMA foreign_keys = ON');
}
$adminId = (int)explode(',', $env['EGILDIA_ADMINS'] ?? '1')[0];
$runId = substr(md5(uniqid('', true)), 0, 5);

function q(string $sql, array $p = []): array
{
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->columnCount() ? $st->fetchAll() : [];
}
function q1(string $sql, array $p = []): ?array
{
    return q($sql, $p)[0] ?? null;
}
function today(int $shift = 0): string
{
    return date('Y-m-d', strtotime(($shift >= 0 ? '+' : '') . $shift . ' days'));
}

final class Cl
{
    public array $last = [];
    private string $jar;
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'egj');
    }
    public function req(string $method, string $path, mixed $body = null, array $headers = ['Content-Type: application/json'], ?string $rawBody = null): array
    {
        $ch = curl_init($this->base . $path);
        $hdr = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$hdr) { $hdr[] = trim($h); return strlen($h); },
        ]);
        if ($rawBody !== null || $body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody ?? json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $raw = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $GLOBALS['clientIp'] = (string)(curl_getinfo($ch, CURLINFO_LOCAL_IP) ?: ($GLOBALS['clientIp'] ?? '127.0.0.1'));
        curl_close($ch);
        $this->last = ['code' => $code, 'headers' => $hdr, 'raw' => $raw];
        return [$code, json_decode($raw, true)];
    }
    public function get(string $p, array $h = ['Content-Type: application/json']): array { return $this->req('GET', $p, null, $h); }
    public function post(string $p, mixed $b = []): array { return $this->req('POST', $p, $b); }
    public function patch(string $p, mixed $b = []): array { return $this->req('PATCH', $p, $b); }
    public function del(string $p, mixed $b = null): array { return $this->req('DELETE', $p, $b); }
    public function header(string $name): ?string
    {
        foreach ($this->last['headers'] as $h) {
            if (stripos($h, $name . ':') === 0) { return trim(substr($h, strlen($name) + 1)); }
        }
        return null;
    }
    public function cookieHeaders(): array
    {
        return array_values(array_filter($this->last['headers'], fn ($h) => stripos($h, 'Set-Cookie:') === 0));
    }
    public function data(): array { return $this->get('/api/dane')[1]['data'] ?? []; }
}

$R = ['asserts' => 0, 'fails' => []];
$results = [];
function eq(mixed $actual, mixed $expected, string $msg): void
{
    global $R;
    $R['asserts']++;
    if ($actual !== $expected) {
        $R['fails'][] = "$msg (oczekiwano " . json_encode($expected, JSON_UNESCAPED_UNICODE) . ', otrzymano ' . json_encode($actual, JSON_UNESCAPED_UNICODE) . ')';
    }
}
function yes(mixed $cond, string $msg): void
{
    global $R;
    $R['asserts']++;
    if (!$cond) { $R['fails'][] = $msg; }
}
function has(string $hay, string $needle, string $msg): void { yes(str_contains($hay, $needle), $msg . " (brak „{$needle}”)"); }
function tc(string $id, string $area, string $req, string $title, callable $f): void
{
    global $R, $results, $only;
    if ($only !== '' && !str_starts_with($id, $only)) { return; }
    $R = ['asserts' => 0, 'fails' => []];
    $t0 = microtime(true);
    try {
        $f();
    } catch (Throwable $e) {
        $R['fails'][] = 'WYJĄTEK: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine();
    }
    $ms = (int)round((microtime(true) - $t0) * 1000);
    $ok = $R['fails'] === [];
    $results[] = ['id' => $id, 'obszar' => $area, 'wymagania' => $req, 'opis' => $title, 'wynik' => $ok ? 'ZALICZONY' : 'NIEZALICZONY', 'asercje' => $R['asserts'], 'bledy' => $R['fails'], 'ms' => $ms];
    printf("%-7s %-11s %s  [%d asercji, %d ms]\n", $id, $ok ? 'ZALICZONY' : 'NIEZALICZONY', $title, $R['asserts'], $ms);
    foreach ($R['fails'] as $f) { echo "          - $f\n"; }
}

$FANT = 'Rycerz Kodu (Backend)';
$SCI = 'Pilot Serwera (Backend)';
function user(string $tag, ?string &$name = null): array
{
    global $base, $runId, $pass;
    $name = "u{$runId}_$tag";
    $c = new Cl($base);
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => $name, 'email' => "$name@example.com", 'password' => $pass]);
    if ($s !== 201) { throw new RuntimeException("rejestracja $tag: HTTP $s " . json_encode($j)); }
    [$s] = $c->post('/api/sesje', ['identifier' => $name, 'password' => $pass]);
    if ($s !== 200) { throw new RuntimeException("logowanie $tag: HTTP $s"); }
    return [$c, (int)$j['id_uzytkownika']];
}
function guild(Cl $c, string $name = 'Gildia testowa'): array
{
    global $FANT, $SCI;
    [$s, $j] = $c->post('/api/gildie', ['nazwa' => $name, 'opis' => 'opis', 'klasa_postaci' => "$FANT | $SCI"]);
    if ($s !== 201) { throw new RuntimeException("gildia: HTTP $s " . json_encode($j)); }
    $g = (int)$j['id_gildii'];
    return [$g, (string)q1('SELECT kod_zaproszenia FROM gildie WHERE id_gildii = ?', [$g])['kod_zaproszenia']];
}
function joinGuild(Cl $c, string $code): int
{
    global $FANT, $SCI;
    [$s, $j] = $c->post('/api/gildie/dolacz', ['kod' => $code, 'klasa_postaci' => "$FANT | $SCI"]);
    if ($s !== 201) { throw new RuntimeException("dołączenie: HTTP $s " . json_encode($j)); }
    return (int)$j['id_gildii'];
}
function mem(int $uid, int $gid): int
{
    return (int)q1('SELECT id_czlonka FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$uid, $gid])['id_czlonka'];
}
function mkTask(Cl $c, int $gid, array $f = []): int
{
    [$s, $j] = $c->post("/api/gildie/$gid/zadania", $f + ['tytul' => 'Zadanie ' . uniqid(), 'xp' => 100, 'gold' => 20]);
    if ($s !== 201) { throw new RuntimeException("zadanie: HTTP $s " . json_encode($j)); }
    return (int)q1('SELECT MAX(id_zadania) AS m FROM zadania WHERE id_gildii = ?', [$gid])['m'];
}
function taskRow(int $id): array { return q1('SELECT * FROM zadania WHERE id_zadania = ?', [$id]); }
function finishTask(Cl $gm, int $tid): void
{
    foreach (q('SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = ?', [$tid]) as $a) {
        $gm->patch("/api/zadania/$tid/przypisania/{$a['id_czlonka']}", ['status_zad' => 'ZAKONCZONE']);
    }
    $gm->post("/api/zadania/$tid/zatwierdzenie");
}
function mockMode(string $m): void
{
    global $mock;
    $ch = curl_init("$mock/_mode");
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['mode' => $m, 'reset' => true]), CURLOPT_RETURNTRANSFER => true]);
    curl_exec($ch);
    curl_close($ch);
}
function mockCalls(): array
{
    global $mock;
    return json_decode((string)file_get_contents("$mock/_calls"), true) ?: [];
}
function clearLimits(): void { q('DELETE FROM proby_logowania'); }
function mailCode(): ?string
{
    global $appDir;
    $f = "$appDir/storage/app/poczta.log.php";
    if (!is_file($f)) { return null; }
    return preg_match_all('/kod do ustawienia nowego hasła w e-Gildii: ([A-Z0-9-]+)/u', (string)file_get_contents($f), $m) ? end($m[1]) : null;
}
function gap(): void { sleep(3); }

if (!q1('SELECT 1 AS x FROM uzytkownicy WHERE id_uzytkownika = ?', [$adminId])) {
    $a = new Cl($base);
    [$s, $j] = $a->post('/api/uzytkownicy', ['username' => "admin_$runId", 'email' => "admin_$runId@example.com", 'password' => $pass]);
    if ($s !== 201 || (int)$j['id_uzytkownika'] !== $adminId) { fwrite(STDERR, "Nie udało się utworzyć administratora (numer $adminId). Użyj pustej bazy.\n"); exit(2); }
}
q('UPDATE uzytkownicy SET haslo_hash = ? WHERE id_uzytkownika = ?', [password_hash($pass, PASSWORD_DEFAULT), $adminId]);
$adminName = q1('SELECT nazwa_uzytkownika AS n FROM uzytkownicy WHERE id_uzytkownika = ?', [$adminId])['n'];
$admin = new Cl($base);
$admin->post('/api/sesje', ['identifier' => $adminName, 'password' => $pass]);
q('DELETE FROM proby_logowania');
mockMode('ok');
echo "e-Gildia – testy API ($base), baza: $driver, seria $runId\n" . str_repeat('-', 78) . "\n";

tc('TF-01', 'Konto', 'WF-01, WN-01', 'Rejestracja konta i zapis hasła jako skrótu', function () use ($base, $pass, $runId) {
    $c = new Cl($base);
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => "rej_$runId", 'email' => "rej_$runId@example.com", 'password' => $pass]);
    eq($s, 201, 'kod odpowiedzi'); yes($j['success'] ?? false, 'success');
    $row = q1('SELECT * FROM uzytkownicy WHERE id_uzytkownika = ?', [$j['id_uzytkownika'] ?? 0]);
    yes($row !== null, 'konto w bazie');
    yes($row['haslo_hash'] !== $pass && password_verify($pass, $row['haslo_hash']), 'hasło zapisane jako skrót');
    yes(strlen($row['haslo_hash']) >= 60, 'długość skrótu');
});
tc('TF-02', 'Konto', 'WF-01, WN-07', 'Unikalność nazwy użytkownika i adresu e-mail', function () use ($base, $pass, $runId) {
    $c = new Cl($base);
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => "REJ_$runId", 'email' => "inny_$runId@example.com", 'password' => $pass]);
    eq($s, 409, 'zajęta nazwa (bez rozróżniania wielkości liter)'); eq($j['error'] ?? '', 'Ta nazwa użytkownika jest już zajęta.', 'komunikat nazwy');
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => "nowy_$runId", 'email' => "rej_$runId@example.com", 'password' => $pass]);
    eq($s, 409, 'zajęty e-mail'); eq($j['error'] ?? '', 'Ten email jest już zajęty.', 'komunikat e-maila');
});
tc('TF-03', 'Konto', 'WF-01, WN-04', 'Walidacja danych rejestracji po stronie serwera', function () use ($base, $pass, $runId) {
    $c = new Cl($base);
    $ok = ['username' => "wal_$runId", 'email' => "wal_$runId@example.com", 'password' => $pass];
    foreach ([['password' => 'Krotk7!'], ['password' => str_repeat('a', 73)], ['username' => ''], ['email' => 'to-nie-email'], ['email' => '']] as $i => $patch) {
        [$s] = $c->post('/api/uzytkownicy', $patch + $ok);
        eq($s, 400, 'przypadek niepoprawny nr ' . ($i + 1));
    }
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => str_repeat('x', 60), 'email' => "dl_$runId@example.com", 'password' => $pass]);
    eq($s, 201, 'zbyt długa nazwa jest obcinana');
    eq(mb_strlen(q1('SELECT nazwa_uzytkownika AS n FROM uzytkownicy WHERE id_uzytkownika = ?', [$j['id_uzytkownika']])['n']), 50, 'długość nazwy w bazie');
});
tc('TF-04', 'Konto', 'WF-02, WN-03', 'Logowanie nazwą i e-mailem, błędne dane, wylogowanie', function () use ($base, $pass, $runId) {
    clearLimits();
    $c = new Cl($base);
    [$s] = $c->get('/api/dane'); eq($s, 401, 'dostęp bez sesji');
    [$s, $j] = $c->post('/api/sesje', ['identifier' => "REJ_$runId", 'password' => $pass]); eq($s, 200, 'logowanie nazwą');
    [$s] = $c->get('/api/dane'); eq($s, 200, 'dostęp po zalogowaniu');
    $c->del('/api/sesje'); [$s, $j] = $c->get('/api/dane'); eq($s, 401, 'dostęp po wylogowaniu'); eq($j['code'] ?? '', 'AUTH', 'kod błędu AUTH');
    [$s] = $c->post('/api/sesje', ['identifier' => "rej_$runId@example.com", 'password' => $pass]); eq($s, 200, 'logowanie e-mailem');
    $c2 = new Cl($base);
    [$s, $j] = $c2->post('/api/sesje', ['identifier' => "rej_$runId", 'password' => 'zle-haslo-1']); eq($s, 401, 'błędne hasło'); eq($j['error'] ?? '', 'Nieprawidłowe dane logowania.', 'komunikat');
    [$s, $j2] = $c2->post('/api/sesje', ['identifier' => 'nie-ma-takiego', 'password' => $pass]); eq($s, 401, 'nieistniejące konto'); eq($j2['error'] ?? '', $j['error'] ?? 'x', 'ten sam komunikat dla obu przypadków');
    clearLimits();
});
tc('TF-05', 'Konto', 'WF-03, WN-05', 'Odzyskiwanie hasła jednorazowym kodem', function () use ($base, $pass, $runId) {
    clearLimits();
    $c = new Cl($base);
    [$s, $j1] = $c->post('/api/haslo/reset', ['email' => "rej_$runId@example.com"]); eq($s, 200, 'prośba dla istniejącego konta');
    [$s, $j2] = $c->post('/api/haslo/reset', ['email' => "brak_$runId@example.com"]); eq($s, 200, 'prośba dla nieistniejącego konta');
    eq($j1['message'] ?? '', $j2['message'] ?? 'x', 'identyczna odpowiedź (brak ujawniania kont)');
    $code = mailCode(); yes($code !== null, 'kod w dzienniku poczty');
    $hash = hash('sha256', (string)$code);
    yes(q1('SELECT 1 AS x FROM resety_hasel WHERE kod_hash = ?', [$hash]) !== null, 'w bazie jest skrót kodu');
    yes(q1('SELECT 1 AS x FROM resety_hasel WHERE kod_hash IN (?, ?)', [(string)$code, str_replace('-', '', (string)$code)]) === null, 'w bazie nie ma kodu jawnym tekstem');
    [$s] = $c->post('/api/haslo/ustaw', ['code' => $code, 'new_password' => 'Krotki']); eq($s, 400, 'zbyt krótkie nowe hasło');
    [$s] = $c->post('/api/haslo/ustaw', ['code' => $code, 'new_password' => 'NoweHaslo99']); eq($s, 200, 'ustawienie nowego hasła');
    [$s] = $c->post('/api/haslo/ustaw', ['code' => $code, 'new_password' => 'InneHaslo99']); eq($s, 400, 'ponowne użycie kodu');
    [$s] = $c->post('/api/sesje', ['identifier' => "rej_$runId", 'password' => 'NoweHaslo99']); eq($s, 200, 'logowanie nowym hasłem');
    [$s] = $c->post('/api/sesje', ['identifier' => "rej_$runId", 'password' => $pass]); eq($s, 401, 'stare hasło nie działa');
    $c->post('/api/haslo/reset', ['email' => "rej_$runId@example.com"]); $code2 = mailCode();
    q('UPDATE resety_hasel SET wygasa = ?', [date('Y-m-d H:i:s', time() - 60)]);
    [$s] = $c->post('/api/haslo/ustaw', ['code' => $code2, 'new_password' => 'KolejneHaslo1']); eq($s, 400, 'kod po upływie ważności');
    clearLimits();
});
tc('TF-06', 'Konto', 'WF-04, WF-05', 'Zmiana danych konta i hasła po potwierdzeniu obecnym hasłem', function () use ($base, $pass, $runId) {
    [$c, $uid] = user('konto');
    [$s] = $c->patch('/api/konto', ['username' => "nowa_$runId", 'email' => "nowa_$runId@example.com", 'password' => 'zle-haslo-1']); eq($s, 403, 'zmiana ze złym hasłem');
    [$s, $j] = $c->patch('/api/konto', ['username' => "nowa_$runId", 'email' => "nowa_$runId@example.com", 'password' => $pass]); eq($s, 200, 'zmiana z poprawnym hasłem');
    eq(q1('SELECT nazwa_uzytkownika AS n FROM uzytkownicy WHERE id_uzytkownika = ?', [$uid])['n'], "nowa_$runId", 'nowa nazwa w bazie');
    [$s] = $c->patch('/api/konto', ['username' => "rej_$runId", 'email' => "nowa_$runId@example.com", 'password' => $pass]); eq($s, 409, 'zmiana na zajętą nazwę');
    [$s] = $c->patch('/api/konto/haslo', ['password' => 'zle-haslo-1', 'new_password' => 'NoweHaslo99']); eq($s, 403, 'zmiana hasła ze złym obecnym');
    [$s] = $c->patch('/api/konto/haslo', ['password' => $pass, 'new_password' => 'NoweHaslo99']); eq($s, 200, 'zmiana hasła');
    $c2 = new Cl($base); [$s] = $c2->post('/api/sesje', ['identifier' => "nowa_$runId", 'password' => 'NoweHaslo99']); eq($s, 200, 'logowanie nowym hasłem');
});
tc('TF-07', 'Konto', 'WF-06, WF-07', 'Zmiana pary klas postaci i dane profilu', function () use ($FANT, $SCI) {
    [$c, $uid] = user('klasa');
    [$g1] = guild($c, 'Klasa A'); [$g2] = guild($c, 'Klasa B');
    [$s, $j] = $c->patch('/api/profil', ['klasa_fantasy' => 'Mag Frontendu (UI)', 'klasa_scifi' => 'Inżynier Interfejsów (UI)']); eq($s, 200, 'poprawna zmiana');
    foreach ([$g1, $g2] as $g) { eq(q1('SELECT klasa_postaci AS k FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$uid, $g])['k'], 'Mag Frontendu (UI) | Inżynier Interfejsów (UI)', "klasa w gildii $g"); }
    [$s] = $c->patch('/api/profil', ['klasa_fantasy' => 'Wymyślona klasa', 'klasa_scifi' => $SCI]); eq($s, 400, 'nieistniejąca klasa');
    $d = $c->data(); $m = $d['czlonkowie_gildii'][0] ?? [];
    foreach (['punkty_xp', 'wirtualna_waluta', 'klasa_postaci', 'rola'] as $k) { yes(array_key_exists($k, $m), "profil zawiera pole $k"); }
    yes(isset($d['statystyki'][(string)$m['id_czlonka']]), 'statystyki osiągnięć członka');
});
tc('TF-08', 'Gildie', 'WF-08, WF-34', 'Założenie gildii, rola Mistrza Gry, złoto początkowe i kod zaproszenia', function () {
    [$c, $uid] = user('mg1');
    [$s, $j] = $c->post('/api/gildie', ['nazwa' => '', 'opis' => 'x']); eq($s, 400, 'gildia bez nazwy');
    [$g, $code] = guild($c, 'Gildia założycielska');
    $m = q1('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$uid, $g]);
    eq($m['rola'], 'MISTRZ_GRY', 'rola założyciela'); eq((int)$m['wirtualna_waluta'], 100, 'złoto założyciela'); eq((int)$m['punkty_xp'], 0, 'XP początkowe');
    yes((bool)preg_match('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code), 'format kodu zaproszenia');
});
tc('TF-09', 'Gildie', 'WF-09, WF-34, WN-02', 'Dołączenie do gildii po kodzie zaproszenia', function () {
    clearLimits();
    [$m, $mu] = user('mg2'); [$p, $pu] = user('gr2'); [$g, $code] = guild($m, 'Gildia dołączanie');
    [$s, $j] = $p->post('/api/gildie/dolacz', ['kod' => 'ZZZZ-ZZZZ', 'klasa_postaci' => '']); eq($s, 404, 'błędny kod'); eq($j['error'] ?? '', 'Nieprawidłowy kod zaproszenia.', 'komunikat');
    [$s] = $p->post('/api/gildie/dolacz', ['kod' => strtolower(str_replace('-', '', $code)), 'klasa_postaci' => '']); eq($s, 201, 'kod bez myślnika i małymi literami');
    $row = q1('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$pu, $g]);
    eq($row['rola'], 'GRACZ', 'rola dołączającego'); eq((int)$row['wirtualna_waluta'], 50, 'złoto dołączającego');
    [$s, $j] = $p->post('/api/gildie/dolacz', ['kod' => $code, 'klasa_postaci' => '']); eq($s, 409, 'ponowne dołączenie');
    [$g0] = guild($m, 'Gildia pusta'); $c0 = q1('SELECT kod_zaproszenia AS k FROM gildie WHERE id_gildii = ?', [$g0])['k'];
    q('DELETE FROM czlonkowie_gildii WHERE id_gildii = ?', [$g0]);
    [$n, $nu] = user('pierwszy'); [$s] = $n->post('/api/gildie/dolacz', ['kod' => $c0, 'klasa_postaci' => '']); eq($s, 201, 'dołączenie do pustej gildii');
    eq(q1('SELECT rola FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$nu, $g0])['rola'], 'MISTRZ_GRY', 'pierwszy członek pustej gildii');
    clearLimits();
});
tc('TF-10', 'Gildie', 'WF-10', 'Przynależność do wielu gildii z osobnymi rolami, XP i złotem', function () {
    [$a, $au] = user('multi_a'); [$b, $bu] = user('multi_b');
    [$g1, $c1] = guild($a, 'Multi 1'); [$g2] = guild($b, 'Multi 2');
    $c2 = q1('SELECT kod_zaproszenia AS k FROM gildie WHERE id_gildii = ?', [$g2])['k'];
    joinGuild($a, $c2);
    $ms = q('SELECT id_gildii, rola, wirtualna_waluta FROM czlonkowie_gildii WHERE id_uzytkownika = ? ORDER BY id_gildii', [$au]);
    eq(count($ms), 2, 'liczba członkostw'); eq($ms[0]['rola'], 'MISTRZ_GRY', 'rola w gildii 1'); eq($ms[1]['rola'], 'GRACZ', 'rola w gildii 2');
    eq([(int)$ms[0]['wirtualna_waluta'], (int)$ms[1]['wirtualna_waluta']], [100, 50], 'osobne złoto');
    eq(count($a->data()['gildie'] ?? []), 2, 'obie gildie w danych użytkownika');
});
tc('TF-11', 'Gildie', 'WF-11, WN-03', 'Generowanie nowego kodu zaproszenia unieważnia poprzedni', function () {
    clearLimits();
    [$m, $mu] = user('mg3'); [$p, $pu] = user('gr3'); [$x, $xu] = user('obcy3'); [$g, $old] = guild($m, 'Kody');
    joinGuild($p, $old);
    [$s] = $p->post("/api/gildie/$g/kod"); eq($s, 403, 'gracz nie generuje kodu');
    [$s, $j] = $m->post("/api/gildie/$g/kod"); eq($s, 200, 'Mistrz Gry generuje kod'); $new = $j['kod_zaproszenia'] ?? '';
    yes($new !== '' && $new !== $old, 'nowy kod różni się od starego');
    [$s] = $x->post('/api/gildie/dolacz', ['kod' => $old, 'klasa_postaci' => '']); eq($s, 404, 'stary kod nie działa');
    [$s] = $x->post('/api/gildie/dolacz', ['kod' => $new, 'klasa_postaci' => '']); eq($s, 201, 'nowy kod działa');
    clearLimits();
});
tc('TF-12', 'Gildie', 'WF-12, WF-13, WF-15', 'Lista członków, zmiana ról i opuszczenie gildii', function () {
    [$m, $mu] = user('mg4'); [$p, $pu] = user('gr4'); [$g, $code] = guild($m, 'Role'); joinGuild($p, $code);
    $mm = mem($mu, $g); $pm = mem($pu, $g);
    $ids = array_column($p->data()['czlonkowie_gildii'], 'id_czlonka'); yes(in_array($mm, $ids) && in_array($pm, $ids), 'gracz widzi listę członków');
    [$s] = $p->patch("/api/czlonkowie/$pm", ['rola' => 'MISTRZ_GRY']); eq($s, 403, 'gracz nie zmienia ról');
    [$s] = $m->patch("/api/czlonkowie/$mm", ['rola' => 'GRACZ']); eq($s, 409, 'ostatni Mistrz Gry nie może się zdegradować');
    [$s] = $m->patch("/api/czlonkowie/$pm", ['rola' => 'ADMIN']); eq($s, 400, 'nieprawidłowa rola');
    [$s] = $m->patch("/api/czlonkowie/$pm", ['rola' => 'MISTRZ_GRY']); eq($s, 200, 'awans na Mistrza Gry');
    [$s] = $m->del("/api/czlonkowie/$mm"); eq($s, 200, 'Mistrz Gry opuszcza gildię po przekazaniu roli');
    yes(q1('SELECT 1 AS x FROM czlonkowie_gildii WHERE id_czlonka = ?', [$mm]) === null, 'członek usunięty z bazy');
    [$m2, $m2u] = user('mg4b'); [$g2, $c2] = guild($m2, 'Role 2'); [$p2, $p2u] = user('gr4b'); joinGuild($p2, $c2);
    [$s, $j] = $m2->del('/api/czlonkowie/' . mem($m2u, $g2)); eq($s, 409, 'ostatni Mistrz Gry nie opuści gildii'); has($j['error'] ?? '', 'najpierw nadaj tę rolę', 'komunikat');
    [$s] = $p2->del('/api/czlonkowie/' . mem($p2u, $g2)); eq($s, 200, 'gracz opuszcza gildię');
});
tc('TF-13', 'Gildie', 'WF-14', 'Usuwanie członka i przejęcie jego zadań przez innego Mistrza Gry', function () {
    [$m, $mu] = user('mg5'); [$m2, $m2u] = user('mg5b'); [$p, $pu] = user('gr5'); [$g, $code] = guild($m, 'Usuwanie'); joinGuild($m2, $code); joinGuild($p, $code);
    $admin = $m->patch('/api/czlonkowie/' . mem($m2u, $g), ['rola' => 'MISTRZ_GRY']); eq($admin[0], 200, 'drugi Mistrz Gry');
    $t = mkTask($m2, $g, ['tytul' => 'Zadanie autora']);
    [$s] = $p->del('/api/czlonkowie/' . mem($mu, $g)); eq($s, 403, 'gracz nie usuwa członków');
    [$s] = $m->del('/api/czlonkowie/' . mem($m2u, $g)); eq($s, 200, 'usunięcie Mistrza Gry będącego autorem zadania');
    eq((int)taskRow($t)['utworzone_przez'], mem($mu, $g), 'zadanie przejął inny Mistrz Gry');
    $m->del('/api/czlonkowie/' . mem($pu, $g));
    yes(q1('SELECT 1 AS x FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ?', [$pu, $g]) === null, 'gracz usunięty poza sezonem');
});
tc('TF-14', 'Zadania', 'WF-17, WF-18, WN-04', 'Tworzenie zadania przez Mistrza Gry i walidacja pól', function () {
    [$m, $mu] = user('mg6'); [$p, $pu] = user('gr6'); [$g, $code] = guild($m, 'Zadania'); joinGuild($p, $code);
    [$obcy] = user('obcy6'); [$og] = guild($obcy, 'Cudza gildia'); $ocz = mem((int)q1('SELECT id_uzytkownika AS u FROM czlonkowie_gildii WHERE id_gildii = ?', [$og])['u'], $og);
    [$s] = $p->post("/api/gildie/$g/zadania", ['tytul' => 'X']); eq($s, 403, 'gracz nie tworzy zadań');
    [$s] = $m->post("/api/gildie/$g/zadania", ['tytul' => '  ']); eq($s, 400, 'puste zadanie');
    [$s] = $m->post("/api/gildie/$g/zadania", ['tytul' => 'Pełne zadanie', 'opis' => 'Opis', 'opis_ai' => 'Fabuła', 'xp' => 5000, 'gold' => -4, 'theme' => 'FANTASY', 'termin' => '2026-13-45', 'priorytet' => 'WYSOKI',
        'assignments' => [['id_czlonka' => mem($pu, $g), 'czynnosc' => ''], ['id_czlonka' => $ocz, 'czynnosc' => 'Obca osoba'], ['id_czlonka' => mem($pu, $g), 'czynnosc' => 'Duplikat']]]);
    eq($s, 201, 'zadanie z danymi granicznymi');
    $t = taskRow((int)q1('SELECT MAX(id_zadania) AS m FROM zadania WHERE id_gildii = ?', [$g])['m']);
    eq((int)$t['nagroda_xp'], 1000, 'nagroda XP obcięta do 1000'); eq((int)$t['nagroda_waluta'], 0, 'ujemne złoto zastąpione zerem'); eq($t['termin'], null, 'niepoprawna data odrzucona');
    eq($t['status'], 'DO_ZROBIENIA', 'status początkowy'); eq($t['priorytet'], 'WYSOKI', 'priorytet'); eq($t['theme'], 'FANTASY', 'motyw');
    $as = q('SELECT * FROM przypisanie_zadan WHERE id_zadania = ?', [$t['id_zadania']]);
    eq(count($as), 1, 'wykonawcy tylko z tej gildii, bez duplikatów'); eq($as[0]['czynnosc'], 'Wykonywanie zadania', 'domyślna nazwa czynności');
    yes(count($p->data()['powiadomienia']['lista'] ?? []) >= 1, 'wykonawca otrzymał powiadomienie o przypisaniu');
});
tc('TF-15', 'Zadania', 'WF-20', 'Edycja i usuwanie zadania; zakończonego nie można edytować', function () {
    [$m, $mu] = user('mg7'); [$p, $pu] = user('gr7'); [$g, $code] = guild($m, 'Edycja'); joinGuild($p, $code);
    $t = mkTask($m, $g, ['tytul' => 'Do edycji', 'assignments' => [['id_czlonka' => mem($pu, $g), 'czynnosc' => 'A']]]);
    [$s] = $p->patch("/api/zadania/$t", ['tytul' => 'Hak']); eq($s, 403, 'gracz nie edytuje');
    [$s] = $m->patch("/api/zadania/$t", ['tytul' => 'Po edycji', 'xp' => 50, 'priorytet' => 'NISKI', 'assignments' => [['id_czlonka' => mem($pu, $g), 'czynnosc' => 'B']]]); eq($s, 200, 'edycja przez Mistrza Gry');
    eq(taskRow($t)['tytul'], 'Po edycji', 'zmieniony tytuł');
    finishTask($m, $t);
    [$s, $j] = $m->patch("/api/zadania/$t", ['tytul' => 'Po zakończeniu']); eq($s, 400, 'edycja zakończonego'); eq($j['error'] ?? '', 'Zakończonego zadania nie można edytować.', 'komunikat');
    $t2 = mkTask($m, $g, ['tytul' => 'Do usunięcia']); $m->post("/api/zadania/$t2/komentarze", ['tresc' => 'k']);
    [$s] = $p->del("/api/zadania/$t2"); eq($s, 403, 'gracz nie usuwa');
    [$s] = $m->del("/api/zadania/$t2"); eq($s, 200, 'usunięcie przez Mistrza Gry');
    yes(q1('SELECT 1 AS x FROM zadania WHERE id_zadania = ?', [$t2]) === null, 'zadanie usunięte'); eq((int)q1('SELECT COUNT(*) AS n FROM komentarze WHERE id_zadania = ?', [$t2])['n'], 0, 'komentarze usunięte kaskadowo');
});
tc('TF-16', 'Zadania', 'WF-22, WF-23', 'Zmiana statusu zadania i reguły przejść między kolumnami', function () {
    [$m, $mu] = user('mg8'); [$p, $pu] = user('gr8'); [$o, $ou] = user('gr8b'); [$g, $code] = guild($m, 'Statusy'); joinGuild($p, $code); joinGuild($o, $code);
    $pm = mem($pu, $g);
    $t = mkTask($m, $g, ['assignments' => [['id_czlonka' => $pm, 'czynnosc' => 'Czynność']]]);
    $st = fn (Cl $c, string $to) => $c->patch("/api/zadania/$t/status", ['status' => $to]);
    eq($st($o, 'W_TRAKCIE')[0], 403, 'nieprzypisany gracz');
    eq($st($m, 'FAŁSZYWY')[0], 400, 'nieprawidłowy status');
    eq($st($p, 'DO_WERYFIKACJI')[0], 409, 'weryfikacja przy niezakończonej czynności');
    eq($st($p, 'W_TRAKCIE')[0], 200, 'przypisany gracz przenosi do „W trakcie”'); eq(taskRow($t)['status'], 'W_TRAKCIE', 'status w bazie');
    eq($st($m, 'DO_ZROBIENIA')[0], 200, 'powrót do „Do zrobienia”, gdy nikt jeszcze nie zaczął czynności');
    $m->patch("/api/zadania/$t/przypisania/$pm", ['status_zad' => 'W_TRAKCIE']); eq(taskRow($t)['status'], 'W_TRAKCIE', 'rozpoczęcie czynności przenosi zadanie do „W trakcie”');
    eq($st($m, 'DO_ZROBIENIA')[0], 409, 'powrót do „Do zrobienia”, gdy ktoś już pracuje');
    eq($st($m, 'ZAKONCZONE')[0], 403, 'bezpośrednie zakończenie zabronione');
    $t0 = mkTask($m, $g, []);
    eq($m->patch("/api/zadania/$t0/status", ['status' => 'DO_WERYFIKACJI'])[0], 409, 'weryfikacja zadania bez wykonawców');
    $m->patch("/api/zadania/$t/przypisania/$pm", ['status_zad' => 'ZAKONCZONE']);
    eq(taskRow($t)['status'], 'DO_WERYFIKACJI', 'po zakończeniu wszystkich czynności zadanie trafia do weryfikacji');
    eq($st($m, 'W_TRAKCIE')[0], 200, 'cofnięcie z weryfikacji'); eq(q1('SELECT status_zad AS s FROM przypisanie_zadan WHERE id_zadania = ?', [$t])['s'], 'W_TRAKCIE', 'zakończone czynności wracają do „W trakcie”');
});
tc('TF-17', 'Zadania', 'WF-24, WN-07', 'Zmiana statusu czynności i automatyczna aktualizacja statusu zadania', function () {
    [$m, $mu] = user('mg9'); [$a, $au] = user('gr9a'); [$b, $bu] = user('gr9b'); [$g, $code] = guild($m, 'Czynności'); joinGuild($a, $code); joinGuild($b, $code);
    $am = mem($au, $g); $bm = mem($bu, $g);
    $t = mkTask($m, $g, ['assignments' => [['id_czlonka' => $am, 'czynnosc' => 'A'], ['id_czlonka' => $bm, 'czynnosc' => 'B']]]);
    eq($a->patch("/api/zadania/$t/przypisania/$bm", ['status_zad' => 'W_TRAKCIE'])[0], 403, 'wykonawca zmienia cudzą czynność');
    eq($a->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'NIE'])[0], 400, 'nieprawidłowy status czynności');
    eq($a->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'W_TRAKCIE'])[0], 200, 'wykonawca zmienia własną czynność');
    eq(taskRow($t)['status'], 'W_TRAKCIE', 'zadanie przechodzi do „W trakcie”');
    $a->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'ZAKONCZONE']);
    eq(taskRow($t)['status'], 'W_TRAKCIE', 'jedna czynność zakończona – zadanie nadal w toku');
    eq($m->patch("/api/zadania/$t/przypisania/$bm", ['status_zad' => 'ZAKONCZONE'])[0], 200, 'Mistrz Gry zmienia czynność innej osoby');
    eq(taskRow($t)['status'], 'DO_WERYFIKACJI', 'wszystkie czynności zakończone – zadanie do weryfikacji');
});
tc('TF-18', 'Zadania', 'WF-25, WF-31', 'Zatwierdzenie zadania i przyznanie nagród każdemu wykonawcy', function () {
    [$m, $mu] = user('mg10'); [$a, $au] = user('gr10a'); [$b, $bu] = user('gr10b'); [$g, $code] = guild($m, 'Zatwierdzenia'); joinGuild($a, $code); joinGuild($b, $code);
    $am = mem($au, $g); $bm = mem($bu, $g);
    $t = mkTask($m, $g, ['xp' => 120, 'gold' => 30, 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'A'], ['id_czlonka' => $bm, 'czynnosc' => 'B']]]);
    eq($m->post("/api/zadania/$t/zatwierdzenie")[0], 409, 'zatwierdzenie z kolumny „Do zrobienia”');
    $m->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'ZAKONCZONE']); $m->patch("/api/zadania/$t/przypisania/$bm", ['status_zad' => 'ZAKONCZONE']);
    eq($a->post("/api/zadania/$t/zatwierdzenie")[0], 403, 'gracz nie zatwierdza');
    [$s, $j] = $m->post("/api/zadania/$t/zatwierdzenie"); eq($s, 200, 'zatwierdzenie przez Mistrza Gry'); eq((int)($j['bonus'] ?? -1), 0, 'brak premii (zadanie bez terminu)');
    eq(taskRow($t)['status'], 'ZAKONCZONE', 'status końcowy'); yes(taskRow($t)['data_zakonczenia'] !== null, 'data zakończenia');
    foreach ([$am, $bm] as $id) {
        $r = q1('SELECT punkty_xp, wirtualna_waluta FROM czlonkowie_gildii WHERE id_czlonka = ?', [$id]);
        eq([(int)$r['punkty_xp'], (int)$r['wirtualna_waluta']], [120, 80], "nagroda członka $id (XP, złoto 50+30)");
        eq((int)q1('SELECT COUNT(*) AS n FROM historia_xp WHERE id_czlonka = ? AND id_zadania = ?', [$id, $t])['n'], 1, "wpis w historii XP członka $id");
    }
    [$s, $j] = $m->post("/api/zadania/$t/zatwierdzenie"); eq([$s, (int)($j['bonus'] ?? -1)], [200, 0], 'ponowne zatwierdzenie nie zmienia stanu');
    eq((int)q1('SELECT punkty_xp AS x FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am])['x'], 120, 'nagroda nie została naliczona drugi raz');
    $n = $a->data()['powiadomienia']; yes(count(array_filter($n['lista'], fn ($x) => $x['typ'] === 'ZATWIERDZENIE')) === 1, 'jedno powiadomienie o zatwierdzeniu');
});
tc('TF-19', 'Zadania', 'WF-32', 'Premia za terminowość (+25% XP i złota)', function () {
    [$m, $mu] = user('mg11'); [$a, $au] = user('gr11'); [$g, $code] = guild($m, 'Terminy'); joinGuild($a, $code); $am = mem($au, $g);
    $mk = function (?string $deadline) use ($m, $g, $am) { return mkTask($m, $g, ['xp' => 100, 'gold' => 20, 'termin' => $deadline, 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'X']]]); };
    $res = [];
    foreach (['w terminie' => today(1), 'po terminie' => today(-1), 'bez terminu' => null] as $label => $d) {
        $t = $mk($d); $m->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'ZAKONCZONE']);
        $before = q1('SELECT punkty_xp x, wirtualna_waluta w FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am]);
        [$s, $j] = $m->post("/api/zadania/$t/zatwierdzenie");
        $after = q1('SELECT punkty_xp x, wirtualna_waluta w FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am]);
        $res[$label] = [(int)($j['bonus'] ?? -1), (int)$after['x'] - (int)$before['x'], (int)$after['w'] - (int)$before['w']];
    }
    eq($res['w terminie'], [25, 125, 25], 'zadanie oddane w terminie');
    eq($res['po terminie'], [0, 100, 20], 'zadanie po terminie');
    eq($res['bez terminu'], [0, 100, 20], 'zadanie bez terminu');
    $t = $mk(today(0)); $m->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'ZAKONCZONE']); eq((int)($m->post("/api/zadania/$t/zatwierdzenie")[1]['bonus'] ?? -1), 25, 'termin w dniu oddania');
});
tc('TF-20', 'Zadania', 'WF-26', 'Archiwizacja zakończonych zadań', function () {
    [$m, $mu] = user('mg12'); [$a, $au] = user('gr12'); [$g, $code] = guild($m, 'Archiwum'); joinGuild($a, $code); $am = mem($au, $g);
    $t1 = mkTask($m, $g, ['assignments' => [['id_czlonka' => $am, 'czynnosc' => 'x']]]); $t2 = mkTask($m, $g, ['assignments' => [['id_czlonka' => $am, 'czynnosc' => 'x']]]); $t3 = mkTask($m, $g);
    eq($m->post("/api/zadania/$t3/archiwum")[0], 409, 'archiwizacja niezakończonego');
    finishTask($m, $t1); finishTask($m, $t2);
    eq($a->post("/api/zadania/$t1/archiwum")[0], 403, 'gracz nie archiwizuje');
    eq($m->post("/api/zadania/$t1/archiwum")[0], 200, 'archiwizacja pojedyncza'); eq((int)taskRow($t1)['zarchiwizowane'], 1, 'flaga archiwum');
    [$s, $j] = $m->post("/api/gildie/$g/archiwum"); eq([$s, (int)($j['liczba'] ?? -1)], [200, 1], 'archiwizacja zbiorcza zwraca liczbę zadań');
    eq($m->post("/api/zadania/$t1/komentarze", ['tresc' => 'po'])[0], 409, 'komentarz w archiwum zamknięty');
    yes(taskRow($t3)['zarchiwizowane'] == 0, 'zadanie w toku nie trafia do archiwum');
});
tc('TF-21', 'Zadania', 'WF-29, WF-30', 'Komentarze: dodawanie, limit długości i usuwanie', function () {
    [$m, $mu] = user('mg13'); [$a, $au] = user('gr13a'); [$b, $bu] = user('gr13b'); [$x, $xu] = user('obcy13'); [$g, $code] = guild($m, 'Komentarze'); joinGuild($a, $code); joinGuild($b, $code); guild($x, 'Inna');
    $t = mkTask($m, $g);
    eq($a->post("/api/zadania/$t/komentarze", ['tresc' => '   '])[0], 400, 'pusty komentarz');
    eq($x->post("/api/zadania/$t/komentarze", ['tresc' => 'obcy'])[0], 403, 'komentarz osoby spoza gildii');
    [$s, $j] = $a->post("/api/zadania/$t/komentarze", ['tresc' => str_repeat('k', 1500)]); eq($s, 201, 'dodanie komentarza');
    eq(mb_strlen(q1('SELECT tresc FROM komentarze WHERE id_komentarza = ?', [$j['id_komentarza']])['tresc']), 1000, 'komentarz obcięty do 1000 znaków');
    eq($b->del('/api/komentarze/' . $j['id_komentarza'])[0], 403, 'gracz nie usuwa cudzego komentarza');
    eq($a->del('/api/komentarze/' . $j['id_komentarza'])[0], 200, 'autor usuwa własny komentarz');
    [$s, $j2] = $a->post("/api/zadania/$t/komentarze", ['tresc' => 'drugi']); eq($m->del('/api/komentarze/' . $j2['id_komentarza'])[0], 200, 'Mistrz Gry usuwa cudzy komentarz');
    yes(q1('SELECT 1 AS x FROM komentarze WHERE id_komentarza = ?', [$j2['id_komentarza']]) === null, 'komentarz usunięty z bazy');
});
tc('TF-22', 'Grywalizacja', 'WF-35, WF-41', 'Osiągnięcia: statystyki i odblokowanie nagród w sklepie', function () {
    [$m, $mu] = user('mg14'); [$a, $au] = user('gr14'); [$g, $code] = guild($m, 'Osiągnięcia'); joinGuild($a, $code); $am = mem($au, $g);
    $buy = fn (int $rid) => $a->post("/api/gildie/$g/zakupy", ['id_nagrody' => $rid]);
    q('UPDATE czlonkowie_gildii SET wirtualna_waluta = 5000 WHERE id_czlonka = ?', [$am]);
    [$s, $j] = $buy(16); eq($s, 403, 'nagroda wymagająca osiągnięcia „Pierwsza krew”'); has($j['error'] ?? '', 'Najpierw odblokuj osiągnięcie: Pierwsza krew', 'komunikat');
    for ($i = 1; $i <= 10; $i++) {
        $t = mkTask($m, $g, ['xp' => 10, 'gold' => 0, 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'x']]]); finishTask($m, $t);
        if ($i === 1) { eq($buy(16)[0], 201, 'po pierwszym zadaniu nagroda dostępna'); eq($buy(4)[0], 403, 'nagroda „Weteran wypraw” jeszcze zablokowana'); }
    }
    eq($buy(4)[0], 201, 'po 10 zadaniach nagroda „Weteran wypraw” dostępna');
    $stats = $a->data()['statystyki'][(string)$am] ?? []; eq((int)($stats['ukonczone'] ?? -1), 10, 'statystyka ukończonych zadań');
    eq($buy(78)[0], 403, 'nagroda za passę (5 kolejnych dni) zablokowana');
    $t = mkTask($m, $g, ['xp' => 1000, 'gold' => 0, 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'x']]]); finishTask($m, $t);
    eq((int)q1('SELECT punkty_xp AS x FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am])['x'], 1100, 'suma XP');
    $mk = mkTask($m, $g, []); $m->post("/api/zadania/$mk/komentarze", ['tresc' => 'a']);
    eq((int)($a->data()['statystyki'][(string)$am]['xp'] ?? -1), 1100, 'statystyka XP używana przez osiągnięcie „Zaprawiony w boju”');
});
tc('TF-23', 'Sklep', 'WF-39', 'Katalog nagród: 24 pozycje w sześciu kategoriach', function () use ($base) {
    $html = (string)file_get_contents($base . '/');
    yes((bool)preg_match('/window\.REWARDS_CATALOG = (\[.*?\]);\n/s', $html, $m), 'katalog w kodzie strony');
    $cat = json_decode($m[1] ?? '[]', true) ?: [];
    eq(count($cat), 24, 'liczba nagród'); eq(count(array_unique(array_column($cat, 'typ'))), 6, 'liczba kategorii');
    eq(count(array_unique(array_column($cat, 'motyw'))), 2, 'motywy nagród (fantasy, sci-fi)');
});
tc('TF-24', 'Sklep', 'WF-40, WF-42, WF-43, WN-07', 'Zakup nagrody: uprawnienia, saldo złota, założenie i zdjęcie nagród', function () {
    [$m, $mu] = user('mg15'); [$a, $au] = user('gr15'); [$g, $code] = guild($m, 'Sklep'); joinGuild($a, $code); $am = mem($au, $g); $mm = mem($mu, $g);
    $wallet = fn (int $id) => (int)q1('SELECT wirtualna_waluta AS w FROM czlonkowie_gildii WHERE id_czlonka = ?', [$id])['w'];
    eq($a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 9999])[0], 404, 'nieistniejąca nagroda');
    eq($a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 7])[0], 403, 'gracz nie kupuje nagrody gildii');
    [$s, $j] = $a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 23]); eq($s, 400, 'za mało złota (80 > 50)'); eq($j['error'] ?? '', 'Nie masz wystarczającej ilości złota.', 'komunikat'); eq($wallet($am), 50, 'saldo bez zmian po odmowie');
    eq($a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 1])[0], 201, 'zakup nagrody osobistej (40 zł)'); eq($wallet($am), 10, 'saldo po zakupie');
    eq(q1('SELECT kolor_nicku AS k FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am])['k'], 'text-amber-500 font-extrabold', 'nagroda założona');
    eq($a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 2])[0], 400, 'brak złota na kolejny zakup (40 > 10)');
    q('UPDATE czlonkowie_gildii SET kolor_nicku = ? WHERE id_czlonka = ?', ['', $am]);
    eq($a->post("/api/gildie/$g/zakupy", ['id_nagrody' => 1])[0], 201, 'ponowne założenie kupionej nagrody'); eq($wallet($am), 10, 'bez dodatkowej opłaty');
    eq($m->post("/api/gildie/$g/zakupy", ['id_nagrody' => 7])[0], 201, 'Mistrz Gry kupuje nagrodę gildii (80 zł)'); eq($wallet($mm), 20, 'saldo Mistrza Gry');
    eq(q1('SELECT avatar_gildii AS a FROM gildie WHERE id_gildii = ?', [$g])['a'], 'crown', 'herb gildii zmieniony');
    eq($a->del("/api/gildie/$g/zakupy")[0], 200, 'przywrócenie ustawień domyślnych');
    eq(q1('SELECT kolor_nicku AS k FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am])['k'], '', 'nagrody zdjęte');
    eq($m->del("/api/gildie/$g/zakupy")[0], 200, 'reset Mistrza Gry'); eq(q1('SELECT avatar_gildii AS a FROM gildie WHERE id_gildii = ?', [$g])['a'], 'shield', 'herb gildii przywrócony');
});
tc('TF-25', 'Powiadomienia', 'WF-51, WF-52', 'Powiadomienia o zadaniach i terminach, licznik i oznaczanie jako przeczytane', function () {
    [$m, $mu] = user('mg16'); [$a, $au] = user('gr16'); [$g, $code] = guild($m, 'Powiadomienia'); joinGuild($a, $code); $am = mem($au, $g);
    foreach ([[today(2), 'blisko'], [today(0), 'dzis'], [today(-3), 'po']] as [$d, $st]) { mkTask($m, $g, ['termin' => $d, 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'x']]]); }
    $n = $a->data()['powiadomienia']; $types = array_count_values(array_column($n['lista'], 'typ'));
    eq($types['PRZYPISANIE'] ?? 0, 3, 'powiadomienia o przypisaniu'); eq($types['TERMIN'] ?? 0, 3, 'przypomnienia: zbliżający się, dzisiejszy i minięty termin');
    eq((int)$n['nieprzeczytane'], 6, 'licznik nieprzeczytanych');
    $a->data(); $n = $a->data()['powiadomienia']; eq((int)$n['nieprzeczytane'], 6, 'ponowne odczytanie nie powiela przypomnień');
    [$s, $j] = $a->post('/api/powiadomienia/przeczytane', ['id' => $n['lista'][0]['id_powiadomienia']]); eq([$s, (int)$j['nieprzeczytane']], [200, 5], 'oznaczenie jednego');
    [$s, $j] = $a->post('/api/powiadomienia/przeczytane', []); eq([$s, (int)$j['nieprzeczytane']], [200, 0], 'oznaczenie wszystkich');
});

tc('TF-26', 'LLM', 'WF-53, WN-06', 'Generowanie opisu fabularnego zadania przez usługę LLM', function () {
    clearLimits(); mockMode('ok');
    [$m, $mu] = user('mg17'); [$a, $au] = user('gr17'); [$g, $code] = guild($m, 'Fabuła'); joinGuild($a, $code);
    eq($a->post("/api/gildie/$g/fabula", ['tytul' => 'X'])[0], 403, 'gracz nie generuje opisu');
    eq($m->post("/api/gildie/$g/fabula", ['tytul' => ''])[0], 400, 'brak tytułu');
    gap();
    [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Napraw logowanie', 'opis' => 'Błąd 500 po zalogowaniu', 'theme' => 'FANTASY']);
    eq($s, 200, 'generowanie'); eq($j['source'] ?? '', 'llm', 'źródło opisu'); has($j['text'] ?? '', 'Opis wygenerowany przez atrapę modelu', 'treść z usługi'); eq($j['note'] ?? 'x', '', 'brak uwagi');
    [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Zbyt szybko']); eq($s, 429, 'odstęp krótszy niż 2 s w jednej sesji'); eq($j['error'] ?? '', 'Zbyt szybko. Odczekaj chwilę.', 'komunikat');
});
tc('TF-27', 'LLM', 'WF-54, WN-08', 'Szablon opisu przy niedostępnej usłudze LLM (błąd, pusta odpowiedź, niepoprawny JSON, przekroczenie czasu)', function () {
    clearLimits();
    [$m, $mu] = user('mg18'); [$g] = guild($m, 'Awarie');
    foreach ([['error500', 'błąd HTTP 500', 'API zwróciło błąd HTTP 500'], ['error429', 'limit 429', 'brak środków lub przekroczony limit (429)'], ['empty', 'pusta odpowiedź', 'model zwrócił pustą odpowiedź'], ['badjson', 'niepoprawny JSON', 'model zwrócił pustą odpowiedź']] as [$mode, $label, $reason]) {
        mockMode($mode); gap();
        [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Zadanie awaryjne', 'theme' => 'SCIFI']);
        eq([$s, $j['source'] ?? ''], [200, 'template'], "szablon przy awarii: $label"); has($j['note'] ?? '', $reason, "uwaga z przyczyną: $label"); yes(mb_strlen($j['text'] ?? '') > 10, "szablon niepusty: $label");
    }
    mockMode('slow'); gap(); $t0 = microtime(true);
    [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Zadanie wolne']); $dt = microtime(true) - $t0;
    eq([$s, $j['source'] ?? ''], [200, 'template'], 'szablon po przekroczeniu czasu'); yes($dt >= 19 && $dt < 24, sprintf('odpowiedź po limicie 20 s (zmierzono %.1f s)', $dt)); has($j['note'] ?? '', 'brak połączenia z API', 'uwaga o braku połączenia');
    mockMode('ok'); gap(); eq($m->post("/api/gildie/$g/zadania", ['tytul' => 'Praca trwa dalej'])[0], 201, 'aplikacja działa po awarii usługi');
});
tc('TF-28', 'LLM', 'WF-55, WN-06', 'Odświeżanie opisów nagród w sklepie i limit trzech odświeżeń', function () {
    clearLimits(); mockMode('ok');
    [$m, $mu] = user('mg19'); [$a, $au] = user('gr19'); [$g, $code] = guild($m, 'Opisy'); joinGuild($a, $code);
    eq($a->post("/api/gildie/$g/opisy")[0], 403, 'gracz nie odświeża opisów');
    gap(); [$s, $j] = $m->post("/api/gildie/$g/opisy"); eq($s, 200, 'odświeżenie'); yes(is_array($j) && isset($j['success']), 'odpowiedź JSON');
    $call = mockCalls(); yes(count($call) >= 1, 'żądanie dotarło do usługi LLM');
    for ($i = 2; $i <= 3; $i++) { gap(); eq($m->post("/api/gildie/$g/opisy")[0], 200, "odświeżenie nr $i"); }
    gap(); [$s, $j] = $m->post("/api/gildie/$g/opisy"); eq($s, 429, 'czwarte odświeżenie w oknie 10 minut'); has($j['error'] ?? '', 'Limit generowań wyczerpany', 'komunikat limitu');
    eq($m->get('/api/opisy')[0], 200, 'odczyt zapisanych opisów');
});
tc('TF-29', 'LLM', 'WN-06', 'Limit 20 generowań na konto w oknie 10 minut', function () {
    clearLimits(); mockMode('ok');
    [$m, $mu] = user('mg20'); [$g] = guild($m, 'Limit');
    $now = date('Y-m-d H:i:s');
    for ($i = 0; $i < 19; $i++) { q('INSERT INTO proby_logowania (zakres, klucz, ip, data) VALUES (?, ?, ?, ?)', ['llm', (string)$mu, $GLOBALS['clientIp'] ?? '127.0.0.1', $now]); }
    gap(); eq($m->post("/api/gildie/$g/fabula", ['tytul' => 'Dwudzieste'])[0], 200, 'dwudzieste generowanie dozwolone');
    gap(); [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Dwudzieste pierwsze']); eq($s, 429, 'dwudzieste pierwsze odrzucone'); has($j['error'] ?? '', 'Limit generowań wyczerpany', 'komunikat'); yes(isset($j['retry_po']) && $j['retry_po'] > 0, 'czas oczekiwania w odpowiedzi');
    clearLimits();
});
tc('TF-30', 'Sezony', 'WF-44, WF-45, WF-56', 'Rozpoczęcie sezonu: uprawnienia, czas trwania, jeden sezon naraz, zapowiedź sezonu', function () use ($admin) {
    clearLimits(); mockMode('ok');
    [$m, $mu] = user('mg21'); guild($m, 'Sezonowa');
    eq($m->post('/api/sezony', ['nazwa' => 'Hak'])[0], 403, 'zwykły użytkownik nie rozpoczyna sezonu');
    eq($admin->post('/api/sezony', ['nazwa' => 'Za krótki', 'dni' => 5])[0], 400, 'czas poniżej 7 dni');
    gap(); eq($m->post('/api/sezony/opis', ['nazwa' => 'Test'])[0], 403, 'zapowiedź sezonu tylko dla administratora');
    gap(); [$s, $j] = $admin->post('/api/sezony/opis', ['nazwa' => 'Zimowa Wyprawa']); eq([$s, $j['source'] ?? ''], [200, 'llm'], 'zapowiedź sezonu z usługi LLM');
    eq($admin->post('/api/sezony/opis', ['nazwa' => ''])[0], 400, 'brak nazwy (lub zbyt szybkie wywołanie)') ;
    [$s, $j] = $admin->post('/api/sezony', ['nazwa' => 'Sezon testowy', 'opis' => 'Opis', 'dni' => 0]); eq($s, 201, 'rozpoczęcie sezonu'); $sid = (int)$j['id_sezonu'];
    $row = q1('SELECT * FROM sezony WHERE id_sezonu = ?', [$sid]); eq($row['data_start'], today(0), 'start dziś'); eq($row['data_koniec'], today(29), 'domyślnie 30 dni'); eq($row['status'], 'AKTYWNY', 'status');
    eq($admin->post('/api/sezony', ['nazwa' => 'Drugi'])[0], 409, 'drugi sezon w tym samym czasie');
    eq($m->post("/api/sezony/$sid/zakonczenie")[0], 403, 'zwykły użytkownik nie kończy sezonu');
    eq($admin->post("/api/sezony/$sid/zakonczenie")[0], 200, 'administrator kończy sezon'); eq($admin->post("/api/sezony/$sid/zakonczenie")[0], 409, 'ponowne zakończenie');
    [$s, $j] = $admin->post('/api/sezony', ['nazwa' => 'Za długi', 'dni' => 91]); eq($s, 201, 'czas powyżej 90 dni jest przycinany do 90'); $sid3 = (int)$j['id_sezonu'];
    eq(q1('SELECT data_koniec AS k FROM sezony WHERE id_sezonu = ?', [$sid3])['k'], today(89), 'sezon trwa 90 dni'); $admin->post("/api/sezony/$sid3/zakonczenie");
    $admin->post('/api/sezony', ['nazwa' => 'Automatyczny', 'dni' => 7]); $sid2 = (int)q1('SELECT MAX(id_sezonu) AS m FROM sezony')['m'];
    q('UPDATE sezony SET data_start = ?, data_koniec = ? WHERE id_sezonu = ?', [today(-8), today(-1), $sid2]);
    $admin->get('/api/ranking'); eq(q1('SELECT status FROM sezony WHERE id_sezonu = ?', [$sid2])['status'], 'ZAKONCZONY', 'automatyczne zakończenie po upływie ostatniego dnia');
});
tc('TF-31', 'Sezony', 'WF-46..WF-50', 'Ranking gildii, nagrody i odznaki po sezonie, rankingi graczy, historia sezonów', function () use ($admin) {
    clearLimits();
    q('UPDATE historia_xp SET data = ?', [date('Y-m-d H:i:s', strtotime('-3 days'))]);
    $mk = function (string $tag) { [$m, $mu] = user("{$tag}1"); [$g, $code] = guild($m, "Sezon $tag"); [$p, $pu] = user("{$tag}2"); joinGuild($p, $code); return [$m, $mu, $p, $pu, $g]; };
    [$am, $amu, $ap, $apu, $ag] = $mk('sa'); [$bm, $bmu, $bp, $bpu, $bg] = $mk('sb'); [$cm, $cmu, $cp, $cpu, $cg] = $mk('sc');
    [$dm, $dmu] = user('sd1'); [$dg] = guild($dm, 'Sezon jednoosobowa');
    $reward = function (Cl $gm, int $g, array $members, int $xp) { $t = mkTask($gm, $g, ['xp' => $xp, 'gold' => 0, 'assignments' => array_map(fn ($id) => ['id_czlonka' => $id, 'czynnosc' => 'x'], $members)]); finishTask($gm, $t); };
    [$s, $j] = $admin->post('/api/sezony', ['nazwa' => 'Ranking testowy', 'dni' => 7]); eq($s, 201, 'start sezonu'); $sid = (int)$j['id_sezonu'];
    $reward($am, $ag, [mem($amu, $ag)], 300);
    $reward($bm, $bg, [mem($bmu, $bg), mem($bpu, $bg)], 100);
    $reward($cm, $cg, [mem($cmu, $cg)], 100);
    $reward($dm, $dg, [mem($dmu, $dg)], 500);
    [$s, $o] = $admin->get('/api/ranking'); eq($s, 200, 'ranking w trakcie sezonu');
    $table = []; foreach ($o['gildie'] as $row) { $table[$row['id_gildii']] = $row; }
    yes(!isset($table[$dg]), 'gildia z jednym członkiem nie występuje w rankingu (WF-47)');
    eq([(float)$table[$ag]['wynik'], (float)$table[$bg]['wynik'], (float)$table[$cg]['wynik']], [150.0, 100.0, 50.0], 'wynik = suma XP sezonu / liczba członków (WF-46)');
    eq([(int)$table[$ag]['miejsce'], (int)$table[$bg]['miejsce'], (int)$table[$cg]['miejsce']], [1, 2, 3], 'miejsca w rankingu');
    yes(isset($o['gracze_tydzien']) && isset($o['gracze_ogolem']), 'rankingi graczy: tydzień i wszech czasów (WF-48)');
    $gold = fn (int $u, int $g) => (int)q1('SELECT wirtualna_waluta AS w FROM czlonkowie_gildii WHERE id_czlonka = ?', [mem($u, $g)])['w'];
    $before = [$gold($amu, $ag), $gold($apu, $ag), $gold($bmu, $bg), $gold($bpu, $bg), $gold($cmu, $cg), $gold($cpu, $cg), $gold($dmu, $dg)];
    eq($admin->post("/api/sezony/$sid/zakonczenie")[0], 200, 'zakończenie sezonu');
    $after = [$gold($amu, $ag), $gold($apu, $ag), $gold($bmu, $bg), $gold($bpu, $bg), $gold($cmu, $cg), $gold($cpu, $cg), $gold($dmu, $dg)];
    eq(array_map(fn ($i) => $after[$i] - $before[$i], range(0, 6)), [250, 150, 100, 100, 50, 50, 0], 'złoto: 150/100/50 dla miejsc 1–3 oraz 100 dla MVP (WF-49)');
    eq(q1("SELECT COUNT(*) AS n FROM odznaki WHERE id_sezonu = ? AND typ = 'MISTRZ'", [$sid])['n'] + 0, 2, 'odznaki Mistrza sezonu (obaj członkowie gildii 1. miejsca)');
    eq(q1("SELECT COUNT(*) AS n FROM odznaki WHERE id_sezonu = ? AND typ = 'PODIUM'", [$sid])['n'] + 0, 4, 'odznaki podium (miejsca 2 i 3)');
    $mvp = q1("SELECT id_czlonka AS c FROM odznaki WHERE id_sezonu = ? AND typ = 'MVP'", [$sid]); eq((int)$mvp['c'], mem($amu, $ag), 'MVP sezonu – gracz z największą liczbą XP');
    $sez = q1('SELECT * FROM sezony WHERE id_sezonu = ?', [$sid]); eq([$sez['mvp_xp'] + 0], [300], 'MVP zapisany w sezonie');
    $types = array_count_values(array_column($ap->data()['powiadomienia']['lista'], 'typ')); yes(($types['SEZON'] ?? 0) === 1 && ($types['ODZNAKA'] ?? 0) === 1, 'powiadomienia o wyniku i odznace (WF-51)');
    [$s, $o2] = $am->get('/api/ranking'); eq((int)$o2['poprzedni_sezon']['id_sezonu'], $sid, 'poprzedni sezon dostępny (WF-50)'); eq(count($o2['odznaki']), 2, 'odznaki użytkownika (Mistrz i MVP)'); yes($o2['sezon'] === null, 'brak sezonu w toku');
    $admin->post('/api/sezony', ['nazwa' => 'Drugi sezon', 'dni' => 7]); $sid2 = (int)q1('SELECT MAX(id_sezonu) AS m FROM sezony')['m']; $admin->post("/api/sezony/$sid2/zakonczenie");
    [$s, $o3] = $am->get('/api/ranking'); eq((int)$o3['poprzedni_sezon']['id_sezonu'], $sid2, 'poprzedni sezon to ostatnio zakończony'); yes(in_array($sid, array_column($o3['wczesniejsze_sezony'], 'id_sezonu')), 'wcześniejsze sezony w historii');
});
tc('TF-32', 'Gildie', 'WF-14', 'Usuwanie członków jest zablokowane w trakcie sezonu', function () use ($admin) {
    clearLimits(); [$m, $mu] = user('mg22'); [$p, $pu] = user('gr22'); [$g, $code] = guild($m, 'Blokada'); joinGuild($p, $code);
    $admin->post('/api/sezony', ['nazwa' => 'Blokada', 'dni' => 7]); $sid = (int)q1('SELECT MAX(id_sezonu) AS m FROM sezony')['m'];
    [$s, $j] = $m->del('/api/czlonkowie/' . mem($pu, $g)); eq($s, 409, 'usunięcie w trakcie sezonu'); has($j['error'] ?? '', 'W trakcie sezonu', 'komunikat');
    eq($p->del('/api/czlonkowie/' . mem($pu, $g))[0], 200, 'opuszczenie gildii przez samego gracza w trakcie sezonu jest dozwolone');
    $admin->post("/api/sezony/$sid/zakonczenie");
});

tc('TI-01', 'Integracja', 'WF-18..WF-25, WF-31, WF-35, WF-51, WN-07', 'Pełny cykl zadania: tablica → czynności → weryfikacja → zatwierdzenie → nagrody → powiadomienia → osiągnięcia', function () {
    [$m, $mu] = user('i1m'); [$a, $au] = user('i1a'); [$g, $code] = guild($m, 'Cykl'); joinGuild($a, $code); $am = mem($au, $g);
    $t = mkTask($m, $g, ['tytul' => 'Cykl życia', 'xp' => 100, 'gold' => 40, 'termin' => today(3), 'priorytet' => 'KRYTYCZNY', 'assignments' => [['id_czlonka' => $am, 'czynnosc' => 'Implementacja']]]);
    $d = $a->data(); eq(count(array_filter($d['zadania'], fn ($z) => (int)$z['id_zadania'] === $t)), 1, 'zadanie widoczne na tablicy wykonawcy');
    eq(count($d['przypisanie_zadan']), 1, 'przypisanie widoczne');
    $a->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'W_TRAKCIE']); $a->patch("/api/zadania/$t/przypisania/$am", ['status_zad' => 'ZAKONCZONE']);
    eq(taskRow($t)['status'], 'DO_WERYFIKACJI', 'status po zakończeniu czynności'); yes(taskRow($t)['data_oddania'] !== null, 'zapisana data oddania zadania');
    $m->post("/api/zadania/$t/komentarze", ['tresc' => 'Zatwierdzam.']);
    [$s, $j] = $m->post("/api/zadania/$t/zatwierdzenie"); eq([$s, (int)$j['bonus']], [200, 25], 'zatwierdzenie z premią terminowości');
    $r = q1('SELECT punkty_xp x, wirtualna_waluta w FROM czlonkowie_gildii WHERE id_czlonka = ?', [$am]); eq([(int)$r['x'], (int)$r['w']], [125, 100], 'XP 100+25%, złoto 50+50');
    $h = q1('SELECT xp, waluta FROM historia_xp WHERE id_czlonka = ? AND id_zadania = ?', [$am, $t]); eq([(int)$h['xp'], (int)$h['waluta']], [125, 50], 'wpis w historii XP');
    $d = $a->data(); $z = array_values(array_filter($d['zadania'], fn ($x) => (int)$x['id_zadania'] === $t))[0];
    eq($z['status'], 'ZAKONCZONE', 'zakończone zadanie w danych klienta'); eq(count($d['komentarze']), 1, 'komentarz w danych klienta');
    $types = array_column($d['powiadomienia']['lista'], 'typ'); yes(in_array('PRZYPISANIE', $types) && in_array('ZATWIERDZENIE', $types), 'powiadomienia: przypisanie i zatwierdzenie');
    eq((int)$d['statystyki'][(string)$am]['ukonczone'], 1, 'osiągnięcie „Pierwsza krew” – statystyka'); eq((int)$d['statystyki'][(string)$am]['terminowe'], 1, 'terminowe zadanie w statystykach');
    eq((int)$d['statystyki'][(string)$am]['komentarze'], 0, 'komentarz Mistrza Gry nie liczy się wykonawcy');
});
tc('TI-02', 'Integracja', 'WN-07', 'Wyzwalacz bazy: zmiana statusu czynności bezpośrednio w bazie aktualizuje status zadania', function () {
    [$m, $mu] = user('i2m'); [$a, $au] = user('i2a'); [$b, $bu] = user('i2b'); [$g, $code] = guild($m, 'Wyzwalacz'); joinGuild($a, $code); joinGuild($b, $code);
    $am = mem($au, $g); $bm = mem($bu, $g);
    $t = mkTask($m, $g, ['assignments' => [['id_czlonka' => $am, 'czynnosc' => 'A'], ['id_czlonka' => $bm, 'czynnosc' => 'B']]]);
    q("UPDATE przypisanie_zadan SET status_zad = 'W_TRAKCIE' WHERE id_czlonka = ? AND id_zadania = ?", [$am, $t]); eq(taskRow($t)['status'], 'W_TRAKCIE', 'wyzwalacz: pierwsza czynność w toku');
    q("UPDATE przypisanie_zadan SET status_zad = 'ZAKONCZONE' WHERE id_zadania = ?", [$t]); eq(taskRow($t)['status'], 'DO_WERYFIKACJI', 'wyzwalacz: wszystkie czynności zakończone');
});
tc('TI-03', 'Integracja', 'WN-07', 'Więzy integralności: klucze obce, kaskady i unikalność członkostwa', function () {
    [$m, $mu] = user('i3m'); [$g] = guild($m, 'Więzy'); $t = mkTask($m, $g); $m->post("/api/zadania/$t/komentarze", ['tresc' => 'k']);
    $fails = function (string $sql, array $p = []): bool { try { q($sql, $p); return false; } catch (PDOException $e) { return true; } };
    yes($fails('INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc) VALUES (999999, ?, ?)', [$t, 'x']), 'przypisanie nieistniejącego członka odrzucone');
    yes($fails('INSERT INTO zadania (id_gildii, utworzone_przez, tytul) VALUES (999999, 1, ?)', ['x']), 'zadanie w nieistniejącej gildii odrzucone');
    yes($fails('INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii) SELECT id_uzytkownika, id_gildii FROM czlonkowie_gildii WHERE id_gildii = ?', [$g]), 'duplikat członkostwa odrzucony');
    yes($fails('DELETE FROM gildie WHERE id_gildii = ?', [$g]), 'usunięcie gildii z członkami odrzucone');
    q('DELETE FROM zadania WHERE id_zadania = ?', [$t]); eq((int)q1('SELECT COUNT(*) AS n FROM komentarze WHERE id_zadania = ?', [$t])['n'], 0, 'kaskadowe usunięcie komentarzy');
});
tc('TI-04', 'Integracja', 'WF-53, WN-05, WN-13', 'Żądanie do usługi LLM: format zgodny z API OpenAI, nagłówek autoryzacji i treść wiadomości', function () {
    clearLimits(); mockMode('ok');
    [$m, $mu] = user('i4m'); [$g] = guild($m, 'Format'); gap();
    [$s, $j] = $m->post("/api/gildie/$g/fabula", ['tytul' => 'Zadanie <b>z</b> HTML', 'opis' => 'Opis zadania', 'theme' => 'SCIFI']); eq($s, 200, 'generowanie');
    $c = mockCalls(); eq(count($c), 1, 'jedno wywołanie usługi'); $r = $c[0] ?? [];
    eq($r['auth'] ?? '', 'Bearer klucz-testowy', 'nagłówek Authorization'); has($r['content_type'] ?? '', 'application/json', 'typ zawartości');
    eq($r['req']['model'] ?? '', 'model-testowy', 'nazwa modelu z konfiguracji'); eq(array_column($r['req']['messages'] ?? [], 'role'), ['system', 'user'], 'komunikaty system i user');
    has($r['req']['messages'][1]['content'] ?? '', '<zadanie>', 'dane użytkownika w znacznikach'); has($r['req']['messages'][1]['content'] ?? '', 'Opis zadania', 'opis zadania w wiadomości');
    yes(($r['req']['max_tokens'] ?? 0) > 0 && isset($r['req']['temperature']), 'parametry generowania');
    yes(!str_contains(json_encode($j), 'klucz-testowy'), 'klucz API nie trafia do odpowiedzi serwera');
});
tc('TI-05', 'Integracja', 'WN-05', 'Klucz API i dane dostępowe nie są ujawniane klientowi', function () use ($base, $appDir) {
    [$m, $mu] = user('i5m'); [$g] = guild($m, 'Sekrety');
    $html = (string)file_get_contents($base . '/');
    foreach ([$m->get('/api/dane'), $m->get('/api/ranking'), $m->get('/api/opisy')] as $i => [$s, $j]) { yes(!str_contains(json_encode($j), 'klucz-testowy'), "odpowiedź API nr " . ($i + 1) . ' bez klucza'); }
    yes(!str_contains($html, 'klucz-testowy') && !str_contains($html, 'LLM_KEY'), 'strona główna bez klucza');
    $c = new Cl($base); [$s] = $c->get('/.env'); yes($s === 404, 'plik .env niedostępny przez HTTP');
    [$s] = $c->get('/storage/app/poczta.log.php'); yes($s >= 400 && !str_contains($c->last['raw'], 'kod do ustawienia'), 'dziennik poczty niedostępny przez HTTP (kod ' . $s . ')');
    yes(str_starts_with((string)file_get_contents("$appDir/storage/app/poczta.log.php"), '<?php http_response_code(404); exit; ?>'), 'dziennik poczty zaczyna się od zabezpieczenia');
});
tc('TI-06', 'Integracja', 'WN-09', 'Odświeżanie danych: nagłówek ETag i odpowiedź 304', function () {
    [$m, $mu] = user('i6m'); [$g] = guild($m, 'ETag');
    [$s] = $m->get('/api/dane'); eq($s, 200, 'pierwsze pobranie'); $etag = $m->header('ETag'); yes($etag !== null && $etag !== '', 'nagłówek ETag');
    [$s] = $m->get('/api/dane', ['Content-Type: application/json', 'If-None-Match: ' . $etag]); eq($s, 304, 'dane niezmienione – kod 304'); eq($m->last['raw'], '', 'pusta treść odpowiedzi');
    mkTask($m, $g, ['tytul' => 'Zmiana']);
    [$s] = $m->get('/api/dane', ['Content-Type: application/json', 'If-None-Match: ' . $etag]); eq($s, 200, 'po zmianie danych – pełna odpowiedź'); yes($m->header('ETag') !== $etag, 'nowy ETag');
});

tc('TB-01', 'Bezpieczeństwo', 'WN-01', 'Sesja po stronie serwera: odnowienie identyfikatora po logowaniu i ciasteczko HttpOnly', function () use ($base, $pass, $runId) {
    clearLimits(); $c = new Cl($base); $c->get('/api/dane'); $c->get('/');
    $before = $c->cookieHeaders(); $c2 = new Cl($base);
    $c2->get('/'); $b = implode('|', $c2->cookieHeaders());
    [$s] = $c2->post('/api/sesje', ['identifier' => "rej_$runId", 'password' => 'NoweHaslo99']); $after = $c2->cookieHeaders();
    eq($s, 200, 'logowanie'); yes($after !== [], 'serwer ustawia ciasteczko sesji po logowaniu');
    $sid = fn (array $h) => preg_match('/Set-Cookie:\s*([^=;]*session)=([^;]+)/i', implode('|', $h), $mm) ? $mm[2] : '';
    yes($sid($after) !== '' && $sid($after) !== $sid(explode('|', $b)), 'identyfikator sesji zmieniony po zalogowaniu');
    yes((bool)preg_match('/HttpOnly/i', implode('|', $after)), 'atrybut HttpOnly'); yes((bool)preg_match('/SameSite=Lax/i', implode('|', $after)), 'atrybut SameSite=Lax');
    clearLimits();
});
tc('TB-02', 'Bezpieczeństwo', 'WN-02', 'Blokada po 5 nieudanych próbach logowania i po 10 błędnych kodach zaproszenia', function () use ($base, $pass) {
    clearLimits(); [$u, $uid] = user('lim', $name); $c = new Cl($base);
    for ($i = 1; $i <= 5; $i++) { eq($c->post('/api/sesje', ['identifier' => $name, 'password' => "zle-haslo-$i"])[0], 401, "nieudana próba $i"); }
    [$s, $j] = $c->post('/api/sesje', ['identifier' => $name, 'password' => $pass]); eq($s, 429, 'szósta próba z poprawnym hasłem zablokowana'); yes(($j['retry_po'] ?? 0) > 0, 'czas do odblokowania w odpowiedzi');
    eq((new Cl($base))->post('/api/sesje', ['identifier' => 'inna_nazwa_' . $name, 'password' => 'x'])[0], 401, 'inne konto z tego samego adresu nie jest blokowane przez limit konta');
    clearLimits();
    for ($i = 1; $i <= 10; $i++) { eq($u->post('/api/gildie/dolacz', ['kod' => 'NIEI-STNI' . $i, 'klasa_postaci' => ''])[0], 404, "błędny kod $i"); }
    eq($u->post('/api/gildie/dolacz', ['kod' => 'NIEI-STNX', 'klasa_postaci' => ''])[0], 429, 'jedenasty błędny kod zablokowany');
    clearLimits();
});
tc('TB-03', 'Bezpieczeństwo', 'WN-03', 'Autoryzacja po stronie serwera: izolacja gildii, role i administrator', function () use ($base) {
    [$a, $au] = user('b3a'); [$b, $bu] = user('b3b'); [$ga] = guild($a, 'Gildia A'); [$gb] = guild($b, 'Gildia B'); $ta = mkTask($a, $ga, ['tytul' => 'Tajne zadanie A']);
    $d = $b->data(); eq(count($d['gildie']), 1, 'użytkownik widzi tylko własną gildię'); yes(!str_contains(json_encode($d), 'Tajne zadanie A'), 'dane cudzej gildii nie są zwracane');
    eq($b->post("/api/gildie/$ga/zadania", ['tytul' => 'Włamanie'])[0], 403, 'tworzenie zadania w cudzej gildii'); eq($b->patch("/api/zadania/$ta", ['tytul' => 'Hak'])[0], 403, 'edycja cudzego zadania');
    eq($b->del("/api/zadania/$ta")[0], 403, 'usunięcie cudzego zadania'); eq($b->post("/api/zadania/$ta/komentarze", ['tresc' => 'x'])[0], 403, 'komentarz w cudzym zadaniu');
    eq($b->patch("/api/zadania/$ta/status", ['status' => 'W_TRAKCIE'])[0], 403, 'zmiana statusu cudzego zadania'); eq($b->post("/api/gildie/$ga/kod")[0], 403, 'kod zaproszenia cudzej gildii');
    eq($b->post("/api/gildie/$ga/zakupy", ['id_nagrody' => 1])[0], 403, 'zakup w cudzej gildii'); eq($b->del('/api/czlonkowie/' . mem($au, $ga))[0], 403, 'usunięcie członka cudzej gildii');
    eq($b->patch('/api/czlonkowie/' . mem($au, $ga), ['rola' => 'GRACZ'])[0], 403, 'zmiana roli w cudzej gildii'); eq($b->post('/api/sezony', ['nazwa' => 'X'])[0], 403, 'sezon bez uprawnień administratora');
    $anon = new Cl($base); foreach ([['GET', '/api/dane'], ['GET', '/api/ranking'], ['POST', '/api/gildie'], ['PATCH', '/api/profil'], ['POST', '/api/sezony']] as [$mth, $p]) { eq($anon->req($mth, $p, [])[0], 401, "$mth $p bez sesji"); }
    eq($a->get('/api/nie-ma-takiej')[0], 404, 'nieznana ścieżka API'); eq($a->del('/api/dane')[0], 405, 'niedozwolona metoda');
});
tc('TB-04', 'Bezpieczeństwo', 'WN-04, WN-08', 'Walidacja danych wejściowych: SQL injection, skrypty w treści, błędne typy i format żądania', function () use ($base, $pass) {
    clearLimits();
    $c = new Cl($base); [$s] = $c->post('/api/sesje', ['identifier' => "' OR '1'='1' --", 'password' => "' OR '1'='1"]); eq($s, 401, 'logowanie z wstrzyknięciem SQL');
    [$m, $mu] = user('b4'); [$g] = guild($m, "Robert'); DROP TABLE zadania; --");
    eq(q1('SELECT nazwa FROM gildie WHERE id_gildii = ?', [$g])['nazwa'], "Robert'); DROP TABLE zadania; --", 'ładunek zapisany jako zwykły tekst');
    $xss = '<script>alert(1)</script>'; $t = mkTask($m, $g, ['tytul' => $xss]); eq(taskRow($t)['tytul'], $xss, 'treść zapisana bez zmian'); $m->get('/api/dane'); yes(str_contains($m->header('Content-Type') ?? '', 'application/json'), 'odpowiedź API ma typ application/json');
    eq((int)q1('SELECT COUNT(*) AS n FROM zadania')['n'] > 0, true, 'tabela zadań nadal istnieje');
    foreach ([['tytul' => ['a']], ['tytul' => 12345], ['xp' => 'abc', 'tytul' => 'Typy'], ['termin' => 'jutro', 'tytul' => 'Data'], ['priorytet' => 'PILNY', 'tytul' => 'Priorytet']] as $i => $body) {
        [$s] = $m->post("/api/gildie/$g/zadania", $body); yes(in_array($s, [201, 400], true), 'żądanie nr ' . ($i + 1) . ' obsłużone bez błędu serwera (kod ' . $s . ')');
    }
    eq(q1("SELECT priorytet FROM zadania WHERE tytul = 'Priorytet'")['priorytet'], 'SREDNI', 'nieznany priorytet zastąpiony wartością domyślną');
    [$s, $j] = $m->req('POST', "/api/gildie/$g/zadania", null, ['Content-Type: text/plain'], 'tytul=Zadanie'); eq($s, 415, 'typ zawartości inny niż JSON'); eq($j['error'] ?? '', 'Nieobsługiwany typ zawartości.', 'komunikat błędu w formacie JSON');
    [$s, $j] = $m->req('POST', "/api/gildie/$g/zadania", null, ['Content-Type: application/json'], '{to nie jest json'); yes($s >= 400 && $s < 500 && ($j['success'] ?? true) === false, 'niepoprawny JSON odrzucony błędem 4xx w formacie JSON (kod ' . $s . ')');
    [$s, $j] = $m->get('/api/zadania/abc'); eq($s, 404, 'identyfikator nienumeryczny w ścieżce'); eq($j['success'] ?? null, false, 'odpowiedź błędu zawiera success=false');
});
tc('TB-05', 'Bezpieczeństwo', 'WN-01, WN-05', 'Odzyskiwanie hasła nie ujawnia istnienia konta i ma limit prób', function () use ($base) {
    clearLimits(); $c = new Cl($base);
    for ($i = 1; $i <= 5; $i++) { eq($c->post('/api/haslo/reset', ['email' => "nie$i@example.com"])[0], 200, "prośba $i"); }
    eq($c->post('/api/haslo/reset', ['email' => 'nie6@example.com'])[0], 429, 'szósta prośba z jednego adresu IP zablokowana');
    clearLimits();
    for ($i = 1; $i <= 10; $i++) { eq($c->post('/api/haslo/ustaw', ['code' => "ZLY$i-KODKK", 'new_password' => 'NoweHaslo99'])[0], 400, "błędny kod $i"); }
    eq($c->post('/api/haslo/ustaw', ['code' => 'ZLYX-KODKK', 'new_password' => 'NoweHaslo99'])[0], 429, 'jedenasty błędny kod zablokowany');
    clearLimits();
});

tc('TS-01', 'Kod', 'WN-09, WN-13, WN-14, WN-15', 'Struktura kodu: warstwy, brak SQL poza repozytoriami, wymagania instalacji, cykliczne odświeżanie danych', function () use ($appDir) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$appDir/app", FilesystemIterator::SKIP_DOTS));
    $n = 0; $viol = []; $sqlOut = [];
    foreach ($files as $f) {
        if ($f->getExtension() !== 'php') { continue; }
        $n++; $src = (string)file_get_contents($f->getPathname()); $rel = str_replace($appDir . '/', '', str_replace('\\', '/', $f->getPathname()));
        if (str_contains($rel, 'Providers/SqliteShim')) { continue; }
        if (str_contains($rel, 'Http/Controllers/') && preg_match('/DB::|Database|->db->|\b(SELECT|INSERT INTO|UPDATE|DELETE FROM)\s/', $src)) { $viol[] = $rel; }
        if (!str_contains($rel, 'Repositories/') && !str_contains($rel, 'Support/Database.php') && preg_match('/[\'"]\s*(SELECT|INSERT INTO|UPDATE|DELETE FROM)\s/', $src)) { $sqlOut[] = $rel; }
    }
    yes($n >= 50, "liczba plików PHP w katalogu app: $n"); eq($viol, [], 'kontrolery nie zawierają SQL ani nie używają warstwy dostępu do bazy');
    eq($sqlOut, [], 'brak zapytań SQL poza warstwą repozytoriów');
    $comp = json_decode((string)file_get_contents("$appDir/composer.json"), true); eq($comp['require']['php'] ?? '', '^8.2', 'wymagany PHP 8.2+'); eq(array_keys($comp['require']), ['php', 'laravel/framework'], 'jedyna zależność: Laravel');
    $log = "$appDir/storage/app/poczta.log.php"; yes(!is_file($log) || str_starts_with((string)file_get_contents($log), '<?php http_response_code(404); exit; ?>'), 'dziennik poczty zaczyna się od zabezpieczenia przed odczytem przez HTTP');
    $gra = (string)file_get_contents("$appDir/app/Support/gra.php"); $jsx = (string)file_get_contents("$appDir/public/materialy/app.jsx");
    yes(preg_match('/const REFRESH_SECONDS = 30;/', $gra) === 1, 'okres odświeżania danych wynosi 30 s');
    yes(str_contains($jsx, 'setTimeout(loop, REFRESH_SECONDS * 1000'), 'aplikacja odświeża dane cyklicznie z użyciem tego okresu');
    foreach (['Services', 'Repositories', 'Http/Controllers', 'Styles', 'Rewards'] as $d) { yes(is_dir("$appDir/app/$d"), "katalog warstwy $d"); }
    yes(is_file("$appDir/app/Styles/StoryStyle.php") && is_file("$appDir/app/Rewards/RewardCatalog.php"), 'wzorce Strategia i Fabryka');
    $sql = (string)file_get_contents("$appDir/e_gildia.sql"); eq(preg_match_all('/CREATE TABLE `/', $sql), 14, 'liczba tabel w skrypcie SQL'); eq(preg_match_all('/CREATE TRIGGER/', $sql), 1, 'liczba wyzwalaczy');
});

$pass_n = count(array_filter($results, fn ($r) => $r['wynik'] === 'ZALICZONY'));
$assertsN = array_sum(array_column($results, 'asercje'));
echo str_repeat('-', 78) . "\nPrzypadków: " . count($results) . ", zaliczonych: $pass_n, niezaliczonych: " . (count($results) - $pass_n) . ", asercji: $assertsN\n";
file_put_contents(__DIR__ . '/wyniki_testow.json', json_encode(['data' => date('c'), 'baza' => $driver, 'przypadki' => $results, 'asercje' => $assertsN], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
exit($pass_n === count($results) ? 0 : 1);
