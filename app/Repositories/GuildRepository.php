<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class GuildRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->rows('SELECT id_gildii, nazwa, opis, avatar_gildii, tlo_szablonu, data_utworzenia FROM gildie');
    }

    public function exists(int $id): bool
    {
        return $this->db->one('SELECT 1 AS x FROM gildie WHERE id_gildii = ?', 'i', [$id]) !== null;
    }

    public function ofUser(int $uid): array
    {
        return $this->db->rows("SELECT g.id_gildii, g.nazwa, g.opis, g.avatar_gildii, g.tlo_szablonu, g.data_utworzenia,
                                       CASE WHEN c.rola = 'MISTRZ_GRY' THEN g.kod_zaproszenia END AS kod_zaproszenia
                                FROM gildie g JOIN czlonkowie_gildii c ON c.id_gildii = g.id_gildii WHERE c.id_uzytkownika = ?", 'i', [$uid]);
    }

    public function create(string $name, string $desc, string $code): int
    {
        return $this->db->insert('INSERT INTO gildie (nazwa, opis, kod_zaproszenia) VALUES (?, ?, ?)', 'sss', [$name, $desc, $code]);
    }

    public function findByCode(string $code): ?array
    {
        return $this->db->one('SELECT id_gildii, nazwa FROM gildie WHERE kod_zaproszenia = ?', 's', [$code]);
    }

    public function setCode(int $guildId, string $code): void
    {
        $this->db->run('UPDATE gildie SET kod_zaproszenia = ? WHERE id_gildii = ?', 'si', [$code, $guildId]);
    }

    public function setColumn(string $column, string $value, int $guildId): void
    {
        $this->db->run("UPDATE gildie SET $column = ? WHERE id_gildii = ?", 'si', [$value, $guildId]);
    }

    public function member(int $uid, int $guildId): ?array
    {
        return $this->db->one('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ? AND id_gildii = ? LIMIT 1', 'ii', [$uid, $guildId]);
    }

    public function memberById(int $id): ?array
    {
        return $this->db->one('SELECT * FROM czlonkowie_gildii WHERE id_czlonka = ?', 'i', [$id]);
    }

    public function memberForUpdate(int $id): ?array
    {
        return $this->db->one('SELECT * FROM czlonkowie_gildii WHERE id_czlonka = ? FOR UPDATE', 'i', [$id]);
    }

    public function membershipsOf(int $uid): array
    {
        return $this->db->rows('SELECT * FROM czlonkowie_gildii WHERE id_uzytkownika = ?', 'i', [$uid]);
    }

    public function isMaster(int $uid): bool
    {
        return array_filter($this->membershipsOf($uid), static fn (array $m): bool => $m['rola'] === 'MISTRZ_GRY') !== [];
    }

    public function membersOf(string $guildIdList): array
    {
        return $this->db->rows("SELECT * FROM czlonkowie_gildii WHERE id_gildii IN ($guildIdList)");
    }

    public function memberIds(int $guildId): array
    {
        return array_column($this->db->rows('SELECT id_czlonka FROM czlonkowie_gildii WHERE id_gildii = ?', 'i', [$guildId]), 'id_czlonka');
    }

    public function memberUsers(int $guildId): array
    {
        return $this->db->rows('SELECT id_czlonka, id_uzytkownika FROM czlonkowie_gildii WHERE id_gildii = ?', 'i', [$guildId]);
    }

    public function userIdsOf(array $memberIds): array
    {
        if (!$memberIds) {
            return [];
        }
        return array_map('intval', array_column($this->db->rows('SELECT DISTINCT id_uzytkownika FROM czlonkowie_gildii WHERE id_czlonka IN (' . implode(',', array_map('intval', $memberIds)) . ')'), 'id_uzytkownika'));
    }

    public function addMember(int $uid, int $guildId, string $role, string $class, int $gold): void
    {
        $this->db->run('INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, ?, ?, ?)', 'iissi', [$uid, $guildId, $role, $class, $gold]);
    }

    public function countMembers(int $guildId): int
    {
        return (int)$this->db->one('SELECT COUNT(*) AS n FROM czlonkowie_gildii WHERE id_gildii = ? FOR UPDATE', 'i', [$guildId])['n'];
    }

    public function countMasters(int $guildId): int
    {
        return (int)$this->db->one("SELECT COUNT(*) AS n FROM czlonkowie_gildii WHERE id_gildii = ? AND rola = 'MISTRZ_GRY'", 'i', [$guildId])['n'];
    }

    public function successorMaster(int $guildId, int $exceptMemberId): ?int
    {
        $row = $this->db->one("SELECT id_czlonka FROM czlonkowie_gildii WHERE id_gildii = ? AND rola = 'MISTRZ_GRY' AND id_czlonka <> ? ORDER BY id_czlonka LIMIT 1", 'ii', [$guildId, $exceptMemberId]);
        return $row === null ? null : (int)$row['id_czlonka'];
    }

    public function setRole(int $memberId, string $role): void
    {
        $this->db->run('UPDATE czlonkowie_gildii SET rola = ? WHERE id_czlonka = ?', 'si', [$role, $memberId]);
    }

    public function setClass(int $uid, string $class): void
    {
        $this->db->run('UPDATE czlonkowie_gildii SET klasa_postaci = ? WHERE id_uzytkownika = ?', 'si', [$class, $uid]);
    }

    public function removeMember(int $memberId): void
    {
        $this->db->run('DELETE FROM przypisanie_zadan WHERE id_czlonka = ?', 'i', [$memberId]);
        $this->db->run('DELETE FROM czlonkowie_gildii WHERE id_czlonka = ?', 'i', [$memberId]);
    }

    public function wallet(int $memberId): array
    {
        return $this->db->one('SELECT zakupione_nagrody, wirtualna_waluta FROM czlonkowie_gildii WHERE id_czlonka = ? FOR UPDATE', 'i', [$memberId]);
    }

    public function spend(int $memberId, int $cost, string $ownedJson): void
    {
        $this->db->run('UPDATE czlonkowie_gildii SET wirtualna_waluta = wirtualna_waluta - ?, zakupione_nagrody = ? WHERE id_czlonka = ?', 'isi', [$cost, $ownedJson, $memberId]);
    }

    public function unequipAll(int $memberId): void
    {
        $this->db->run("UPDATE czlonkowie_gildii SET kolor_nicku = '', avatar_ikona = 'user', ramka_profilu = '', tytul_kosmetyczny = '' WHERE id_czlonka = ?", 'i', [$memberId]);
    }

    public function addGold(int $memberId, int $gold): void
    {
        $this->db->run('UPDATE czlonkowie_gildii SET wirtualna_waluta = wirtualna_waluta + ? WHERE id_czlonka = ?', 'ii', [$gold, $memberId]);
    }

    public function equip(string $column, string $value, int $memberId): void
    {
        $this->db->run("UPDATE czlonkowie_gildii SET $column = ? WHERE id_czlonka = ?", 'si', [$value, $memberId]);
    }
}
