<?php
declare(strict_types=1);

final class UserRepository
{
    public function __construct(private Database $db)
    {
    }

    public function findByIdentifier(string $ident): array
    {
        return $this->db->rows('SELECT id_uzytkownika, haslo_hash FROM uzytkownicy WHERE LOWER(email) = LOWER(?) OR LOWER(nazwa_uzytkownika) = LOWER(?)', 'ss', [$ident, $ident]);
    }

    public function create(string $name, string $email, string $hash): int
    {
        return $this->db->insert('INSERT INTO uzytkownicy (nazwa_uzytkownika, email, haslo_hash) VALUES (?, ?, ?)', 'sss', [$name, $email, $hash]);
    }

    public function updateHash(int $id, string $hash): void
    {
        $this->db->run('UPDATE uzytkownicy SET haslo_hash = ? WHERE id_uzytkownika = ?', 'si', [$hash, $id]);
    }

    public function visibleTo(int $uid, string $guildIdList): array
    {
        return $this->db->rows(
            "SELECT DISTINCT u.id_uzytkownika, u.nazwa_uzytkownika, IF(u.id_uzytkownika = ?, u.email, NULL) AS email
             FROM uzytkownicy u LEFT JOIN czlonkowie_gildii c ON c.id_uzytkownika = u.id_uzytkownika
             WHERE u.id_uzytkownika = ? OR c.id_gildii IN ($guildIdList)", 'ii', [$uid, $uid]);
    }
}

final class GuildRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->rows('SELECT * FROM gildie');
    }

    public function exists(int $id): bool
    {
        return $this->db->one('SELECT 1 AS x FROM gildie WHERE id_gildii = ?', 'i', [$id]) !== null;
    }

    public function create(string $name, string $desc): int
    {
        return $this->db->insert('INSERT INTO gildie (nazwa, opis) VALUES (?, ?)', 'ss', [$name, $desc]);
    }

    public function member(int $uid, int $guildId): ?array
    {
        return $this->db->one('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ? LIMIT 1', 'ii', [$uid, $guildId]);
    }

    public function membershipsOf(int $uid): array
    {
        return $this->db->rows('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ?', 'i', [$uid]);
    }

    public function membersOf(string $guildIdList): array
    {
        return $this->db->rows("SELECT * FROM czlonkowie_gildii WHERE id_gildii IN ($guildIdList)");
    }

    public function memberIds(int $guildId): array
    {
        return array_column($this->db->rows('SELECT id_czlonka FROM czlonkowie_gildii WHERE id_gildii = ?', 'i', [$guildId]), 'id_czlonka');
    }

    public function addMember(int $uid, int $guildId, string $role, string $class, int $gold): void
    {
        $this->db->run('INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, ?, ?, ?)', 'iissi', [$uid, $guildId, $role, $class, $gold]);
    }

    public function countMembers(int $guildId): int
    {
        return (int)$this->db->one('SELECT COUNT(*) AS n FROM czlonkowie_gildii WHERE id_gildii = ? FOR UPDATE', 'i', [$guildId])['n'];
    }

    public function wallet(int $memberId): array
    {
        return $this->db->one('SELECT zakupione_nagrody, wirtualna_waluta FROM czlonkowie_gildii WHERE id_czlonka = ? FOR UPDATE', 'i', [$memberId]);
    }

    public function spend(int $memberId, int $cost, string $ownedJson): void
    {
        $this->db->run('UPDATE czlonkowie_gildii SET wirtualna_waluta = wirtualna_waluta - ?, zakupione_nagrody = ? WHERE id_czlonka = ?', 'isi', [$cost, $ownedJson, $memberId]);
    }

    public function equip(string $column, string $value, int $memberId): void
    {
        $this->db->run("UPDATE czlonkowie_gildii SET $column = ? WHERE id_czlonka = ?", 'si', [$value, $memberId]);
    }
}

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
            'INSERT INTO zadania (id_gildii, utworzone_przez, tytul, opis_podstawowy, opis_fabularny_ai, nagroda_xp, nagroda_waluta, theme) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iisssiis', [$t['guild'], $t['author'], $t['title'], $t['desc'], $t['story'], $t['xp'], $t['gold'], $t['theme']]);
    }

    public function update(int $id, array $t): void
    {
        $this->db->run('UPDATE zadania SET tytul = ?, opis_podstawowy = ?, nagroda_xp = ?, nagroda_waluta = ? WHERE id_zadania = ?', 'ssiii',
            [$t['title'], $t['desc'], $t['xp'], $t['gold'], $id]);
    }

    public function replaceAssignments(int $taskId, array $assignments, bool $keepExisting): void
    {
        if ($keepExisting) {
            $keep = array_column($assignments, 'id');
            $notIn = $keep ? ' AND id_czlonka NOT IN (' . implode(',', array_map('intval', $keep)) . ')' : '';
            $this->db->run('DELETE FROM przypisanie_zadan WHERE id_zadania = ?' . $notIn, 'i', [$taskId]);
        }
        $st = $this->db->prepare('INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc, status_zad) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE czynnosc = VALUES(czynnosc)');
        foreach ($assignments as $a) {
            $st->bind_param('iiss', $a['id'], $taskId, $a['czynnosc'], $a['status']);
            $st->execute();
        }
    }

    public function setSubtaskStatus(int $memberId, int $taskId, string $status): void
    {
        $this->db->run('UPDATE przypisanie_zadan SET status_zad = ? WHERE id_czlonka = ? AND id_zadania = ?', 'sii', [$status, $memberId, $taskId]);
    }

    public function setStatus(int $taskId, string $status): void
    {
        $this->db->run('UPDATE zadania SET status = ? WHERE id_zadania = ?', 'si', [$status, $taskId]);
    }

    public function complete(int $taskId, int $xp, int $gold): void
    {
        $this->db->run("UPDATE przypisanie_zadan SET status_zad = 'ZAKONCZONE' WHERE id_zadania = ?", 'i', [$taskId]);
        $this->db->run('UPDATE czlonkowie_gildii SET punkty_xp = punkty_xp + ?, wirtualna_waluta = wirtualna_waluta + ? WHERE id_czlonka IN (SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = ?)', 'iii', [$xp, $gold, $taskId]);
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
}

final class DescriptionRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): object
    {
        return (object)array_column($this->db->rows("SELECT klucz, opis FROM opisy_generowane WHERE rodzaj = 'nagroda'"), 'opis', 'klucz');
    }

    public function save(string $key, string $text): void
    {
        $this->db->run("INSERT INTO opisy_generowane (rodzaj, klucz, opis) VALUES ('nagroda', ?, ?) ON DUPLICATE KEY UPDATE opis = VALUES(opis), data_generacji = NOW()", 'ss', [$key, $text]);
    }
}
