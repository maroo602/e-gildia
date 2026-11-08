<?php
declare(strict_types=1);

function respond(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok(array $extra = []): void
{
    respond(['success' => true] + $extra);
}

function fail(string $message, int $code = 400, array $extra = []): void
{
    respond(['success' => false, 'error' => $message] + $extra, $code);
}

function db_connect(): mysqli
{
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
    $c = app_config();
    $db->real_connect($c['db_host'], $c['db_user'], $c['db_pass'], $c['db_name']);
    $db->set_charset('utf8mb4');
    return $db;
}

function run(mysqli $db, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $st = $db->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}

function rows(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    return run($db, $sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function one(mysqli $db, string $sql, string $types = '', array $params = []): ?array
{
    return rows($db, $sql, $types, $params)[0] ?? null;
}

function in_int(array $in, string $key, int $min = 0, int $max = PHP_INT_MAX): int
{
    $v = filter_var($in[$key] ?? 0, FILTER_VALIDATE_INT);
    return max($min, min($max, $v === false ? 0 : $v));
}

function in_str(array $in, string $key, int $maxLen): string
{
    $v = $in[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maxLen) : '';
}

function in_date(array $in, string $key): ?string
{
    $v = $in[$key] ?? null;
    if (!is_string($v) || $v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}

function require_login(): int
{
    if (empty($_SESSION['uid'])) {
        fail('Sesja wygasła. Zaloguj się ponownie.', 401, ['code' => 'AUTH']);
    }
    return (int)$_SESSION['uid'];
}

function member_in_guild(mysqli $db, int $uid, int $guildId): ?array
{
    return one($db, 'SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ? LIMIT 1', 'ii', [$uid, $guildId]);
}

function require_member(mysqli $db, int $uid, int $guildId): array
{
    return member_in_guild($db, $uid, $guildId) ?? fail('Nie należysz do tej gildii.', 403);
}

function require_gm(mysqli $db, int $uid, int $guildId): array
{
    $m = require_member($db, $uid, $guildId);
    if ($m['rola'] !== 'MISTRZ_GRY') {
        fail('Ta akcja wymaga roli Mistrza Gry.', 403);
    }
    return $m;
}

function load_task(mysqli $db, int $taskId): array
{
    return one($db, 'SELECT * FROM zadania WHERE id_zadania = ?', 'i', [$taskId]) ?? fail('Nie znaleziono zadania.', 404);
}

function clean_assignments(mysqli $db, array $raw, int $guildId): array
{
    $valid = array_column(rows($db, 'SELECT id_czlonka FROM czlonkowie_gildii WHERE id_gildii = ?', 'i', [$guildId]), 'id_czlonka');
    $out = [];
    foreach ($raw as $a) {
        if (!is_array($a)) {
            continue;
        }
        $id = (int)($a['id_czlonka'] ?? 0);
        if ($id === 0 || isset($out[$id]) || !in_array($id, $valid, true)) {
            continue;
        }
        $czynnosc = in_str($a, 'czynnosc', 150);
        $status = in_array($a['status_zad'] ?? '', SUBTASK_STATUSES, true) ? $a['status_zad'] : 'DO_ZROBIENIA';
        $out[$id] = ['id' => $id, 'czynnosc' => $czynnosc === '' ? 'Wykonywanie zadania' : $czynnosc, 'status' => $status];
    }
    return array_values($out);
}
