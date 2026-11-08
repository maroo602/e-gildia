<?php
declare(strict_types=1);

function act_buy_reward(mysqli $db, array $in, int $uid): void
{
    $reward = rewards()[in_int($in, 'id_nagrody')] ?? fail('Nie ma takiej nagrody.', 404);
    $guildId = in_int($in, 'id_gildii');
    $member = $reward['cel'] === 'GILDIA' ? require_gm($db, $uid, $guildId) : require_member($db, $uid, $guildId);
    $memberId = (int)$member['id_czlonka'];

    $db->begin_transaction();
    $row = one($db, 'SELECT zakupione_nagrody, wirtualna_waluta FROM czlonkowie_gildii WHERE id_czlonka = ? FOR UPDATE', 'i', [$memberId]);
    $owned = $row['zakupione_nagrody'] ? (json_decode($row['zakupione_nagrody'], true) ?: []) : [];

    if (!in_array($reward['id_nagrody'], $owned, true)) {
        if ($reward['wymaga'] !== null && !in_array($reward['wymaga'], unlocked_achievements(member_stats($db, $member)), true)) {
            $db->rollback();
            $name = array_column(ACHIEVEMENTS, 'nazwa', 'id')[$reward['wymaga']] ?? $reward['wymaga'];
            fail("Najpierw odblokuj osiągnięcie: $name.", 403);
        }
        if ((int)$row['wirtualna_waluta'] < $reward['koszt']) {
            $db->rollback();
            fail('Nie masz wystarczającej ilości złota.');
        }
        $owned[] = $reward['id_nagrody'];
        run($db, 'UPDATE czlonkowie_gildii SET wirtualna_waluta = wirtualna_waluta - ?, zakupione_nagrody = ? WHERE id_czlonka = ?', 'isi', [$reward['koszt'], json_encode($owned), $memberId]);
    }

    if ($reward['cel'] === 'GILDIA') {
        $col = GUILD_REWARD_COLUMNS[$reward['typ']];
        run($db, "UPDATE gildie SET $col = ? WHERE id_gildii = ?", 'si', [$reward['wartosc'], $guildId]);
    } else {
        $col = PLAYER_REWARD_COLUMNS[$reward['typ']];
        run($db, "UPDATE czlonkowie_gildii SET $col = ? WHERE id_czlonka = ?", 'si', [$reward['wartosc'], $memberId]);
    }
    $db->commit();
    ok();
}
