<?php
declare(strict_types=1);

function act_fetch_data(mysqli $db, array $in, int $uid): void
{
    $guildIds = array_column(rows($db, 'SELECT id_gildii FROM czlonkowie_gildii WHERE id_uzytkownika = ?', 'i', [$uid]), 'id_gildii');
    $idList = $guildIds ? implode(',', array_map('intval', $guildIds)) : '0';

    ok(['data' => [
        'uzytkownicy' => rows($db,
            "SELECT DISTINCT u.id_uzytkownika, u.nazwa_uzytkownika, IF(u.id_uzytkownika = ?, u.email, NULL) AS email
             FROM uzytkownicy u LEFT JOIN czlonkowie_gildii c ON c.id_uzytkownika = u.id_uzytkownika
             WHERE u.id_uzytkownika = ? OR c.id_gildii IN ($idList)", 'ii', [$uid, $uid]),
        'gildie'            => rows($db, 'SELECT * FROM gildie'),
        'czlonkowie_gildii' => rows($db, "SELECT * FROM czlonkowie_gildii WHERE id_gildii IN ($idList)"),
        'zadania'           => rows($db, "SELECT * FROM zadania WHERE id_gildii IN ($idList)"),
        'przypisanie_zadan' => rows($db, "SELECT p.* FROM przypisanie_zadan p JOIN zadania z ON z.id_zadania = p.id_zadania WHERE z.id_gildii IN ($idList)"),
        'komentarze'        => array_reverse(rows($db, "SELECT k.* FROM komentarze k JOIN zadania z ON z.id_zadania = k.id_zadania WHERE z.id_gildii IN ($idList) ORDER BY k.id_komentarza DESC LIMIT 2000")),
        'statystyki'        => (object)array_reduce(
            rows($db, 'SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ?', 'i', [$uid]),
            static function (array $acc, array $m) use ($db): array { $acc[(int)$m['id_czlonka']] = member_stats($db, $m); return $acc; }, []),
    ]]);
}

function act_create_guild(mysqli $db, array $in, int $uid): void
{
    $name = in_str($in, 'nazwa', 100);
    if ($name === '') {
        fail('Podaj nazwę gildii.');
    }
    $db->begin_transaction();
    $guildId = (int)run($db, 'INSERT INTO gildie (nazwa, opis) VALUES (?, ?)', 'ss', [$name, in_str($in, 'opis', 2000)])->insert_id;
    run($db, "INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, 'MISTRZ_GRY', ?, 100)", 'iis', [$uid, $guildId, in_str($in, 'klasa_postaci', 100)]);
    $db->commit();
    ok(['id_gildii' => $guildId]);
}

function act_join_guild(mysqli $db, array $in, int $uid): void
{
    $guildId = in_int($in, 'id_gildii');
    if (!one($db, 'SELECT 1 AS x FROM gildie WHERE id_gildii = ?', 'i', [$guildId])) {
        fail('Nie znaleziono gildii.', 404);
    }
    if (member_in_guild($db, $uid, $guildId)) {
        fail('Już należysz do tej gildii.', 409);
    }
    $db->begin_transaction();
    $count = one($db, 'SELECT COUNT(*) AS n FROM czlonkowie_gildii WHERE id_gildii = ? FOR UPDATE', 'i', [$guildId])['n'];
    $role = ((int)$count === 0) ? 'MISTRZ_GRY' : 'GRACZ';
    run($db, 'INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, ?, ?, 50)', 'iiss', [$uid, $guildId, $role, in_str($in, 'klasa_postaci', 100)]);
    $db->commit();
    ok();
}

function act_update_role(mysqli $db, array $in, int $uid): void
{
    $target = one($db, 'SELECT * FROM czlonkowie_gildii WHERE id_czlonka = ?', 'i', [in_int($in, 'id_czlonka')]) ?? fail('Nie znaleziono członka.', 404);
    require_gm($db, $uid, (int)$target['id_gildii']);
    $role = $in['rola'] ?? '';
    if (!in_array($role, ['GRACZ', 'MISTRZ_GRY'], true)) {
        fail('Nieprawidłowa rola.');
    }
    if ($role === 'GRACZ' && $target['rola'] === 'MISTRZ_GRY') {
        $gms = one($db, "SELECT COUNT(*) AS n FROM czlonkowie_gildii WHERE id_gildii = ? AND rola = 'MISTRZ_GRY'", 'i', [$target['id_gildii']])['n'];
        if ((int)$gms <= 1) {
            fail('Gildia musi mieć przynajmniej jednego Mistrza Gry.');
        }
    }
    run($db, 'UPDATE czlonkowie_gildii SET rola = ? WHERE id_czlonka = ?', 'si', [$role, $target['id_czlonka']]);
    ok();
}

function act_remove_member(mysqli $db, array $in, int $uid): void
{
    $target = one($db, 'SELECT * FROM czlonkowie_gildii WHERE id_czlonka = ?', 'i', [in_int($in, 'id_czlonka')]) ?? fail('Nie znaleziono członka.', 404);
    if ((int)$target['id_uzytkownika'] !== $uid) {
        require_gm($db, $uid, (int)$target['id_gildii']);
    }
    try {
        $db->begin_transaction();
        run($db, 'DELETE FROM przypisanie_zadan WHERE id_czlonka = ?', 'i', [$target['id_czlonka']]);
        run($db, 'DELETE FROM czlonkowie_gildii WHERE id_czlonka = ?', 'i', [$target['id_czlonka']]);
        $db->commit();
    } catch (mysqli_sql_exception $e) {
        $db->rollback();
        if ($e->getCode() === 1451) {
            fail('Nie można usunąć członka, który utworzył zadania w tej gildii.', 409);
        }
        throw $e;
    }
    ok();
}
