<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class CommentRepository
{
    public function __construct(private Database $db)
    {
    }

    public function inGuilds(string $guildIdList): array
    {
        return array_reverse($this->db->rows("SELECT k.* FROM komentarze k JOIN zadania z ON z.id_zadania = k.id_zadania WHERE z.id_gildii IN ($guildIdList) ORDER BY k.id_komentarza DESC LIMIT 2000"));
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM komentarze WHERE id_komentarza = ?', 'i', [$id]);
    }

    public function add(int $taskId, int $memberId, string $text): int
    {
        return $this->db->insert('INSERT INTO komentarze (id_zadania, id_czlonka, tresc) VALUES (?, ?, ?)', 'iis', [$taskId, $memberId, $text]);
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM komentarze WHERE id_komentarza = ?', 'i', [$id]);
    }

    public function countBy(int $memberId): int
    {
        return (int)$this->db->one('SELECT COUNT(*) AS n FROM komentarze WHERE id_czlonka = ?', 'i', [$memberId])['n'];
    }
}
