<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class AttemptRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(string $scope, string $key, string $ip, string $now): void
    {
        $this->db->run('INSERT INTO proby_logowania (zakres, klucz, ip, data) VALUES (?, ?, ?, ?)', 'ssss', [$scope, $key, $ip, $now]);
    }

    public function recent(string $scope, ?string $key, string $ip, string $since): array
    {
        $row = $key === null
            ? $this->db->one('SELECT COUNT(*) AS n, MIN(data) AS oldest FROM proby_logowania WHERE zakres = ? AND ip = ? AND data > ?', 'sss', [$scope, $ip, $since])
            : $this->db->one('SELECT COUNT(*) AS n, MIN(data) AS oldest FROM proby_logowania WHERE zakres = ? AND klucz = ? AND ip = ? AND data > ?', 'ssss', [$scope, $key, $ip, $since]);
        return ['n' => (int)$row['n'], 'oldest' => $row['oldest']];
    }

    public function clear(string $scope, string $key, string $ip): void
    {
        $this->db->run('DELETE FROM proby_logowania WHERE zakres = ? AND klucz = ? AND ip = ?', 'sss', [$scope, $key, $ip]);
    }

    public function purge(string $before): void
    {
        $this->db->run('DELETE FROM proby_logowania WHERE data < ?', 's', [$before]);
    }
}
