<?php
declare(strict_types=1);
error_reporting(E_ALL);
set_time_limit(0);
mb_internal_encoding('UTF-8');

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$envFile = $argv[2] ?? __DIR__ . '/../.env';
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
$runId = substr(md5(uniqid('', true)), 0, 5);

function q(string $sql, array $p = []): array
{
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->columnCount() ? $st->fetchAll() : [];
}
function count_attempts(string $scope): int
{
    return (int)q('SELECT COUNT(*) AS n FROM proby_logowania WHERE zakres = ?', [$scope])[0]['n'];
}
function age_attempts(string $scope, int $seconds): void
{
    global $driver;
    $driver === 'sqlite'
        ? q("UPDATE proby_logowania SET data = datetime(data, '-$seconds seconds') WHERE zakres = ?", [$scope])
        : q("UPDATE proby_logowania SET data = DATE_SUB(data, INTERVAL $seconds SECOND) WHERE zakres = ?", [$scope]);
}
function clearLimits(): void { q('DELETE FROM proby_logowania'); }

final class Cl
{
    private string $jar;
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'egj');
    }
    public function post(string $path, mixed $body = []): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'POST', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        ]);
        $raw = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$code, json_decode($raw, true)];
    }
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
function tc(string $id, string $area, string $req, string $title, callable $f): void
{
    global $R, $results;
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

function user(string $tag, ?string &$name = null): Cl
{
    global $base, $runId, $pass;
    $name = "l{$runId}_$tag";
    $c = new Cl($base);
    [$s, $j] = $c->post('/api/uzytkownicy', ['username' => $name, 'email' => "$name@example.com", 'password' => $pass]);
    if ($s !== 201) { throw new RuntimeException("rejestracja $tag: HTTP $s " . json_encode($j)); }
    [$s] = $c->post('/api/sesje', ['identifier' => $name, 'password' => $pass]);
    if ($s !== 200) { throw new RuntimeException("logowanie $tag: HTTP $s"); }
    return $c;
}
function guild(Cl $c, string $name): int
{
    [$s, $j] = $c->post('/api/gildie', ['nazwa' => $name, 'opis' => 'opis', 'klasa_postaci' => 'Rycerz Kodu (Backend) | Pilot Serwera (Backend)']);
    if ($s !== 201) { throw new RuntimeException("gildia: HTTP $s " . json_encode($j)); }
    return (int)$j['id_gildii'];
}
function mockOk(): void
{
    global $mock;
    $ch = curl_init("$mock/_mode");
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['mode' => 'ok', 'reset' => true]), CURLOPT_RETURNTRANSFER => true]);
    if (curl_exec($ch) === false) { fwrite(STDERR, "Brak atrapy usługi LLM pod adresem $mock (uruchom atrapa.php).\n"); exit(2); }
    curl_close($ch);
}

mockOk();
clearLimits();
echo "e-Gildia – testy limitów ($base), baza: $driver, seria $runId\n" . str_repeat('-', 78) . "\n";

tc('TB-06', 'Bezpieczeństwo', 'WN-02', 'Limit 30 nieudanych prób logowania z jednego adresu IP w oknie 10 minut', function () use ($base, $pass, $runId) {
    user('ip', $name);
    clearLimits();
    $codes = [];
    for ($i = 1; $i <= 30; $i++) {
        $codes[] = (new Cl($base))->post('/api/sesje', ['identifier' => "brak_{$runId}_$i", 'password' => 'zle-haslo'])[0];
    }
    eq(array_values(array_unique($codes)), [401], '30 nieudanych prób logowania na różne konta zwraca 401');
    eq(count_attempts('login'), 30, 'w bazie zapisano 30 nieudanych prób z jednego adresu IP');
    [$s, $j] = (new Cl($base))->post('/api/sesje', ['identifier' => $name, 'password' => $pass]);
    eq($s, 429, 'po 30 nieudanych próbach z adresu IP logowanie poprawnym hasłem na inne konto jest zablokowane');
    yes(($j['retry_po'] ?? 0) > 0, 'odpowiedź zawiera czas do odblokowania');
    age_attempts('login', 601);
    eq((new Cl($base))->post('/api/sesje', ['identifier' => $name, 'password' => $pass])[0], 200, 'po upływie 10 minut logowanie jest znowu możliwe');
    clearLimits();
});

tc('TF-33', 'LLM', 'WN-06', 'Limit 60 generowań z jednego adresu IP w oknie 10 minut', function () {
    clearLimits();
    $acc = [];
    foreach (range(1, 7) as $k) {
        $c = user("llm$k");
        $acc[] = [$c, guild($c, "Limit IP $k")];
    }
    $codes = [];
    for ($i = 1; $i <= 10; $i++) {
        $t0 = microtime(true);
        foreach (array_slice($acc, 0, 6) as $k => [$c, $g]) {
            $codes[] = $c->post("/api/gildie/$g/fabula", ['tytul' => "Generowanie $i konta " . ($k + 1)])[0];
        }
        usleep((int)max(0, (3 - (microtime(true) - $t0)) * 1e6));
    }
    eq(array_values(array_unique($codes)), [200], '60 generowań z sześciu kont (po 10) z jednego adresu IP jest dozwolonych');
    eq(count_attempts('llm'), 60, 'w bazie zapisano 60 generowań z jednego adresu IP');
    [$c7, $g7] = $acc[6];
    [$s, $j] = $c7->post("/api/gildie/$g7/fabula", ['tytul' => 'Sześćdziesiąte pierwsze']);
    eq($s, 429, 'sześćdziesiąte pierwsze generowanie z adresu IP odrzucone, choć siódme konto nie generowało jeszcze opisów');
    yes(str_contains($j['error'] ?? '', 'Limit generowań wyczerpany') && ($j['retry_po'] ?? 0) > 0, 'komunikat o limicie i czas oczekiwania w odpowiedzi');
    age_attempts('llm', 601);
    sleep(3);
    eq($c7->post("/api/gildie/$g7/fabula", ['tytul' => 'Po upływie okna'])[0], 200, 'po upływie 10 minut generowanie jest znowu możliwe');
    clearLimits();
});

$passN = count(array_filter($results, fn ($r) => $r['wynik'] === 'ZALICZONY'));
$assertsN = array_sum(array_column($results, 'asercje'));
echo str_repeat('-', 78) . "\nPrzypadków: " . count($results) . ", zaliczonych: $passN, niezaliczonych: " . (count($results) - $passN) . ", asercji: $assertsN\n";
file_put_contents(__DIR__ . '/wyniki_limitow.json', json_encode(['data' => date('c'), 'baza' => $driver, 'przypadki' => $results, 'asercje' => $assertsN], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
exit($passN === count($results) ? 0 : 1);
