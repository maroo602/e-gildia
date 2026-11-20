<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class PasswordResetRepository
{
    public function __construct(private Database $db)
    {
    }

    public function replace(int $uid, string $hash, string $expires): void
    {
        $this->db->run('DELETE FROM resety_hasel WHERE id_uzytkownika = ?', 'i', [$uid]);
        $this->db->run('INSERT INTO resety_hasel (id_uzytkownika, kod_hash, wygasa) VALUES (?, ?, ?)', 'iss', [$uid, $hash, $expires]);
    }

    public function userFor(string $hash, string $now): ?int
    {
        $row = $this->db->one('SELECT id_uzytkownika FROM resety_hasel WHERE kod_hash = ? AND wygasa > ?', 'ss', [$hash, $now]);
        return $row === null ? null : (int)$row['id_uzytkownika'];
    }

    public function deleteFor(int $uid): void
    {
        $this->db->run('DELETE FROM resety_hasel WHERE id_uzytkownika = ?', 'i', [$uid]);
    }
}
