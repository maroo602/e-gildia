<?php
declare(strict_types=1);

function act_create_task(mysqli $db, array $in, int $uid): void
{
    $guildId = in_int($in, 'id_gildii');
    $gm = require_gm($db, $uid, $guildId);
    $title = in_str($in, 'tytul', 150);
    if ($title === '') {
        fail('Podaj tytuł zadania.');
    }
    $theme = in_array($in['theme'] ?? '', TASK_THEMES, true) ? $in['theme'] : 'DEFAULT';
    $assignments = clean_assignments($db, is_array($in['assignments'] ?? null) ? $in['assignments'] : [], $guildId);
    $deadline = in_date($in, 'termin');
    $priority = in_array($in['priorytet'] ?? '', TASK_PRIORITIES, true) ? $in['priorytet'] : 'SREDNI';

    $db->begin_transaction();
    $taskId = (int)run($db,
        'INSERT INTO zadania (id_gildii, utworzone_przez, tytul, opis_podstawowy, opis_fabularny_ai, nagroda_xp, nagroda_waluta, theme, termin, priorytet) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'iisssiisss',
        [$guildId, $gm['id_czlonka'], $title, in_str($in, 'opis', 5000), in_str($in, 'opis_ai', 5000), in_int($in, 'xp', 0, MAX_REWARD_VALUE), in_int($in, 'gold', 0, MAX_REWARD_VALUE), $theme, $deadline, $priority]
    )->insert_id;
    $st = $db->prepare('INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc) VALUES (?, ?, ?)');
    foreach ($assignments as $a) {
        $st->bind_param('iis', $a['id'], $taskId, $a['czynnosc']);
        $st->execute();
    }
    $db->commit();
    ok();
}

function act_edit_task(mysqli $db, array $in, int $uid): void
{
    $task = load_task($db, in_int($in, 'id_zadania'));
    require_gm($db, $uid, (int)$task['id_gildii']);
    if ($task['status'] === 'ZAKONCZONE') {
        fail('Zakończonego zadania nie można edytować.');
    }
    $title = in_str($in, 'tytul', 150);
    if ($title === '') {
        fail('Podaj tytuł zadania.');
    }
    $assignments = clean_assignments($db, is_array($in['assignments'] ?? null) ? $in['assignments'] : [], (int)$task['id_gildii']);
    $taskId = (int)$task['id_zadania'];
    $deadline = in_date($in, 'termin');
    $priority = in_array($in['priorytet'] ?? '', TASK_PRIORITIES, true) ? $in['priorytet'] : 'SREDNI';

    $db->begin_transaction();
    run($db, 'UPDATE zadania SET tytul = ?, opis_podstawowy = ?, nagroda_xp = ?, nagroda_waluta = ?, termin = ?, priorytet = ? WHERE id_zadania = ?', 'ssiissi',
        [$title, in_str($in, 'opis', 5000), in_int($in, 'xp', 0, MAX_REWARD_VALUE), in_int($in, 'gold', 0, MAX_REWARD_VALUE), $deadline, $priority, $taskId]);

    $keep = array_column($assignments, 'id');
    $notIn = $keep ? ' AND id_czlonka NOT IN (' . implode(',', array_map('intval', $keep)) . ')' : '';
    run($db, 'DELETE FROM przypisanie_zadan WHERE id_zadania = ?' . $notIn, 'i', [$taskId]);

    $st = $db->prepare('INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc, status_zad) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE czynnosc = VALUES(czynnosc)');
    foreach ($assignments as $a) {
        $st->bind_param('iiss', $a['id'], $taskId, $a['czynnosc'], $a['status']);
        $st->execute();
    }
    $db->commit();
    ok();
}

function act_update_subtask(mysqli $db, array $in, int $uid): void
{
    $task   = load_task($db, in_int($in, 'id_zadania'));
    $member = require_member($db, $uid, (int)$task['id_gildii']);
    if ($task['status'] === 'ZAKONCZONE') {
        fail('Zakończonego zadania nie można zmieniać.');
    }
    $targetId = in_int($in, 'id_czlonka');
    if ($member['rola'] !== 'MISTRZ_GRY' && (int)$member['id_czlonka'] !== $targetId) {
        fail('Możesz zmieniać tylko swoje obowiązki.', 403);
    }
    $status = $in['status_zad'] ?? '';
    if (!in_array($status, SUBTASK_STATUSES, true)) {
        fail('Nieprawidłowy status.');
    }
    run($db, 'UPDATE przypisanie_zadan SET status_zad = ? WHERE id_czlonka = ? AND id_zadania = ?', 'sii', [$status, $targetId, $task['id_zadania']]);
    run($db, "UPDATE zadania SET data_oddania = NOW() WHERE id_zadania = ? AND status = 'DO_WERYFIKACJI' AND data_oddania IS NULL", 'i', [$task['id_zadania']]);
    ok();
}

function act_update_task_status(mysqli $db, array $in, int $uid): void
{
    $task   = load_task($db, in_int($in, 'id_zadania'));
    require_member($db, $uid, (int)$task['id_gildii']);
    $status = $in['status'] ?? '';
    if (!in_array($status, TASK_STATUSES, true)) {
        fail('Nieprawidłowy status.');
    }
    if ($status === 'ZAKONCZONE') {
        fail('Brak uprawnień do tej zmiany statusu.', 403);
    }
    if ($task['status'] === 'ZAKONCZONE') {
        fail('Zakończone zadanie można jedynie przenieść do archiwum.');
    }
    run($db, "UPDATE zadania SET status = ?, data_oddania = IF(? = 'DO_WERYFIKACJI', COALESCE(data_oddania, NOW()), NULL) WHERE id_zadania = ?", 'ssi', [$status, $status, $task['id_zadania']]);
    ok();
}

function act_complete_task(mysqli $db, array $in, int $uid): void
{
    $taskId = in_int($in, 'id_zadania');
    $db->begin_transaction();
    $task = one($db, 'SELECT * FROM zadania WHERE id_zadania = ? FOR UPDATE', 'i', [$taskId]) ?? fail('Nie znaleziono zadania.', 404);
    require_gm($db, $uid, (int)$task['id_gildii']);

    $bonus = 0;
    if ($task['status'] !== 'ZAKONCZONE') {
        $onTime = one($db, "SELECT (termin IS NOT NULL AND COALESCE(data_oddania, NOW()) <= CONCAT(termin, ' 23:59:59')) AS w_terminie FROM zadania WHERE id_zadania = ?", 'i', [$taskId]);
        $bonus = !empty($onTime['w_terminie']) ? ON_TIME_BONUS_PERCENT : 0;
        $xp   = intdiv((int)$task['nagroda_xp'] * (100 + $bonus), 100);
        $gold = intdiv((int)$task['nagroda_waluta'] * (100 + $bonus), 100);

        run($db, "UPDATE przypisanie_zadan SET status_zad = 'ZAKONCZONE' WHERE id_zadania = ?", 'i', [$taskId]);
        run($db,
            'UPDATE czlonkowie_gildii SET punkty_xp = punkty_xp + ?, wirtualna_waluta = wirtualna_waluta + ?
             WHERE id_czlonka IN (SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = ?)',
            'iii', [$xp, $gold, $taskId]);
        run($db, "UPDATE zadania SET status = 'ZAKONCZONE', data_zakonczenia = NOW() WHERE id_zadania = ?", 'i', [$taskId]);
    }
    $db->commit();
    ok(['bonus' => $bonus]);
}

function archive_rows(mysqli $db, string $where, string $types, array $params): int
{
    try {
        return run($db, "UPDATE zadania SET zarchiwizowane = 1, data_archiwizacji = NOW() WHERE zarchiwizowane = 0 AND $where", $types, $params)->affected_rows;
    } catch (mysqli_sql_exception $e) {
        $e->getCode() === 1054 ? fail('Baza nie ma kolumn archiwum. Zaimportuj plik e_gildia.sql.', 500) : throw $e;
    }
}

function act_archive_task(mysqli $db, array $in, int $uid): void
{
    $task = load_task($db, in_int($in, 'id_zadania'));
    require_gm($db, $uid, (int)$task['id_gildii']);
    $task['status'] === 'ZAKONCZONE' || fail('Do archiwum można przenieść tylko zakończone zadanie.', 409);
    archive_rows($db, 'id_zadania = ?', 'i', [$task['id_zadania']]);
    ok();
}

function act_archive_completed(mysqli $db, array $in, int $uid): void
{
    $guildId = in_int($in, 'id_gildii');
    require_gm($db, $uid, $guildId);
    ok(['liczba' => archive_rows($db, "id_gildii = ? AND status = 'ZAKONCZONE'", 'i', [$guildId])]);
}

function act_delete_task(mysqli $db, array $in, int $uid): void
{
    $task = load_task($db, in_int($in, 'id_zadania'));
    require_gm($db, $uid, (int)$task['id_gildii']);
    $db->begin_transaction();
    run($db, 'DELETE FROM przypisanie_zadan WHERE id_zadania = ?', 'i', [$task['id_zadania']]);
    run($db, 'DELETE FROM zadania WHERE id_zadania = ?', 'i', [$task['id_zadania']]);
    $db->commit();
    ok();
}
