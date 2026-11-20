<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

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

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT id_uzytkownika, nazwa_uzytkownika, email, haslo_hash FROM uzytkownicy WHERE id_uzytkownika = ?', 'i', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->one('SELECT id_uzytkownika, nazwa_uzytkownika, email FROM uzytkownicy WHERE LOWER(email) = LOWER(?)', 's', [$email]);
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $this->db->run('UPDATE uzytkownicy SET nazwa_uzytkownika = ?, email = ? WHERE id_uzytkownika = ?', 'ssi', [$name, $email, $id]);
    }

    public function visibleTo(int $uid, string $guildIdList): array
    {
        return $this->db->rows(
            "SELECT DISTINCT u.id_uzytkownika, u.nazwa_uzytkownika, IF(u.id_uzytkownika = ?, u.email, NULL) AS email
             FROM uzytkownicy u LEFT JOIN czlonkowie_gildii c ON c.id_uzytkownika = u.id_uzytkownika
             WHERE u.id_uzytkownika = ? OR c.id_gildii IN ($guildIdList)", 'ii', [$uid, $uid]);
    }
}
