<?php
declare(strict_types=1);

function member_stats(mysqli $db, array $member): array
{
    $id = (int)$member['id_czlonka'];
    $done = rows($db,
        "SELECT z.termin, z.data_oddania, z.data_zakonczenia
         FROM przypisanie_zadan p JOIN zadania z ON z.id_zadania = p.id_zadania
         WHERE p.id_czlonka = ? AND z.status = 'ZAKONCZONE'", 'i', [$id]);
    $comments = one($db, 'SELECT COUNT(*) AS n FROM komentarze WHERE id_czlonka = ?', 'i', [$id]);

    $onTime = 0;
    $days = [];
    foreach ($done as $z) {
        $finished = $z['data_oddania'] ?? $z['data_zakonczenia'];
        $onTime += ($z['termin'] !== null && $finished !== null && $finished <= $z['termin'] . ' 23:59:59') ? 1 : 0;
        if ($z['data_zakonczenia'] !== null) {
            $days[substr($z['data_zakonczenia'], 0, 10)] = true;
        }
    }
    $days = array_keys($days);
    sort($days);

    $best = 0;
    $run = 0;
    $prev = null;
    foreach ($days as $d) {
        $run = ($prev !== null && (new DateTime($prev))->diff(new DateTime($d))->days === 1) ? $run + 1 : 1;
        $best = max($best, $run);
        $prev = $d;
    }
    return [
        'ukonczone' => count($done), 'terminowe' => $onTime,
        'komentarze' => (int)$comments['n'], 'passa' => $best, 'xp' => (int)$member['punkty_xp'],
    ];
}

function unlocked_achievements(array $stats): array
{
    $ids = [];
    foreach (ACHIEVEMENTS as $a) {
        if (($stats[$a['metryka']] ?? 0) >= $a['prog']) {
            $ids[] = $a['id'];
        }
    }
    return $ids;
}
