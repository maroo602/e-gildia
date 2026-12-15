<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class TaskRepository
{
    public function __construct(private Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM zadania WHERE id_zadania = ?', 'i', [$id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->db->one('SELECT * FROM zadania WHERE id_zadania = ? FOR UPDATE', 'i', [$id]);
    }

    public function inGuilds(string $guildIdList): array
    {
        return $this->db->rows("SELECT * FROM zadania WHERE id_gildii IN ($guildIdList)");
    }

    public function assignmentsInGuilds(string $guildIdList): array
    {
        return $this->db->rows("SELECT p.* FROM przypisanie_zadan p JOIN zadania z ON z.id_zadania = p.id_zadania WHERE z.id_gildii IN ($guildIdList)");
    }

    public function create(array $t): int
    {
        return $this->db->insert(
            'INSERT INTO zadania (id_gildii, utworzone_przez, tytul, opis_podstawowy, opis_fabularny_ai, nagroda_xp, nagroda_waluta, theme, termin, priorytet) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iisssiisss', [$t['guild'], $t['author'], $t['title'], $t['desc'], $t['story'], $t['xp'], $t['gold'], $t['theme'], $t['deadline'], $t['priority']]);
    }

    public function update(int $id, array $t): void
    {
        $this->db->run('UPDATE zadania SET tytul = ?, opis_podstawowy = ?, nagroda_xp = ?, nagroda_waluta = ?, termin = ?, priorytet = ? WHERE id_zadania = ?', 'ssiissi',
            [$t['title'], $t['desc'], $t['xp'], $t['gold'], $t['deadline'], $t['priority'], $id]);
    }

    public function replaceAssignments(int $taskId, array $assignments, bool $keepExisting): void
    {
        if ($keepExisting) {
            $keep = array_column($assignments, 'id');
            $notIn = $keep ? ' AND id_czlonka NOT IN (' . implode(',', array_map('intval', $keep)) . ')' : '';
            $this->db->run('DELETE FROM przypisanie_zadan WHERE id_zadania = ?' . $notIn, 'i', [$taskId]);
        }
        foreach ($assignments as $a) {
            $this->db->run('INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc, status_zad) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE czynnosc = VALUES(czynnosc)', 'iiss', [$a['id'], $taskId, $a['czynnosc'], $a['status']]);
        }
    }

    public function setSubtaskStatus(int $memberId, int $taskId, string $status): void
    {
        $this->db->run('UPDATE przypisanie_zadan SET status_zad = ? WHERE id_czlonka = ? AND id_zadania = ?', 'sii', [$status, $memberId, $taskId]);
        $this->db->run("UPDATE zadania SET data_oddania = NOW() WHERE id_zadania = ? AND status = 'DO_WERYFIKACJI' AND data_oddania IS NULL", 'i', [$taskId]);
    }

    public function setStatus(int $taskId, string $status): void
    {
        $this->db->run("UPDATE zadania SET status = ?, data_oddania = IF(? = 'DO_WERYFIKACJI', COALESCE(data_oddania, NOW()), NULL) WHERE id_zadania = ? AND status <> 'ZAKONCZONE'", 'ssi', [$status, $status, $taskId]);
    }

    public function subtaskStatuses(int $taskId): array
    {
        return array_column($this->db->rows('SELECT status_zad FROM przypisanie_zadan WHERE id_zadania = ?', 'i', [$taskId]), 'status_zad');
    }

    public function reopenSubtasks(int $taskId): void
    {
        $this->db->run("UPDATE przypisanie_zadan SET status_zad = 'W_TRAKCIE' WHERE id_zadania = ? AND status_zad = 'ZAKONCZONE'", 'i', [$taskId]);
    }

    public function assignedMembers(int $taskId): array
    {
        return $this->db->rows('SELECT p.id_czlonka, c.id_uzytkownika FROM przypisanie_zadan p JOIN czlonkowie_gildii c ON c.id_czlonka = p.id_czlonka WHERE p.id_zadania = ?', 'i', [$taskId]);
    }

    public function dueFor(int $uid, string $fromDate, string $toDate): array
    {
        return $this->db->rows("SELECT DISTINCT z.id_zadania, z.tytul, z.termin FROM zadania z
                                JOIN przypisanie_zadan p ON p.id_zadania = z.id_zadania JOIN czlonkowie_gildii c ON c.id_czlonka = p.id_czlonka
                                WHERE c.id_uzytkownika = ? AND z.status <> 'ZAKONCZONE' AND z.zarchiwizowane = 0 AND z.termin IS NOT NULL AND z.termin >= ? AND z.termin <= ?", 'iss', [$uid, $fromDate, $toDate]);
    }

    public function deliveredOnTime(int $taskId): bool
    {
        $row = $this->db->one("SELECT (termin IS NOT NULL AND COALESCE(data_oddania, NOW()) <= CONCAT(termin, ' 23:59:59')) AS w_terminie FROM zadania WHERE id_zadania = ?", 'i', [$taskId]);
        return !empty($row['w_terminie']);
    }

    public function complete(int $taskId, int $xp, int $gold): void
    {
        $this->db->run("UPDATE przypisanie_zadan SET status_zad = 'ZAKONCZONE' WHERE id_zadania = ?", 'i', [$taskId]);
        $this->db->run('UPDATE czlonkowie_gildii SET punkty_xp = punkty_xp + ?, wirtualna_waluta = wirtualna_waluta + ? WHERE id_czlonka IN (SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = ?)', 'iii', [$xp, $gold, $taskId]);
        $this->db->run('INSERT INTO historia_xp (id_czlonka, id_gildii, id_zadania, xp, waluta) SELECT p.id_czlonka, z.id_gildii, z.id_zadania, ?, ? FROM przypisanie_zadan p JOIN zadania z ON z.id_zadania = p.id_zadania WHERE p.id_zadania = ?', 'iii', [$xp, $gold, $taskId]);
        $this->db->run("UPDATE zadania SET status = 'ZAKONCZONE', data_zakonczenia = NOW() WHERE id_zadania = ?", 'i', [$taskId]);
    }

    public function archive(string $where, string $types, array $params): int
    {
        return $this->db->run("UPDATE zadania SET zarchiwizowane = 1, data_archiwizacji = NOW() WHERE zarchiwizowane = 0 AND $where", $types, $params)->affected_rows;
    }

    public function delete(int $taskId): void
    {
        $this->db->run('DELETE FROM przypisanie_zadan WHERE id_zadania = ?', 'i', [$taskId]);
        $this->db->run('DELETE FROM zadania WHERE id_zadania = ?', 'i', [$taskId]);
    }

    public function countAuthored(int $memberId): int
    {
        return (int)$this->db->one('SELECT COUNT(*) AS n FROM zadania WHERE utworzone_przez = ?', 'i', [$memberId])['n'];
    }

    public function reassignAuthor(int $fromMemberId, int $toMemberId): void
    {
        $this->db->run('UPDATE zadania SET utworzone_przez = ? WHERE utworzone_przez = ?', 'ii', [$toMemberId, $fromMemberId]);
    }

    public function finishedBy(int $memberId): array
    {
        return $this->db->rows("SELECT z.termin, z.data_oddania, z.data_zakonczenia FROM przypisanie_zadan p JOIN zadania z ON z.id_zadania = p.id_zadania WHERE p.id_czlonka = ? AND z.status = 'ZAKONCZONE'", 'i', [$memberId]);
    }
}
