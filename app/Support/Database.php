<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Database
{
    public function run(string $sql, string $types = '', array $params = []): object
    {
        $affected = DB::affectingStatement($sql, $params);
        return (object)['affected_rows' => $affected];
    }

    public function rows(string $sql, string $types = '', array $params = []): array
    {
        return array_map(static fn (object $row): array => (array)$row, DB::select($sql, $params));
    }

    public function one(string $sql, string $types = '', array $params = []): ?array
    {
        return $this->rows($sql, $types, $params)[0] ?? null;
    }

    public function insert(string $sql, string $types = '', array $params = []): int
    {
        DB::insert($sql, $params);
        return (int)DB::getPdo()->lastInsertId();
    }

    public function transaction(callable $work): mixed
    {
        return DB::transaction($work);
    }
}
