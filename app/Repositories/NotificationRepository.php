<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use Illuminate\Database\QueryException;

final class NotificationRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(int $uid, string $type, string $text, int $objectId, string $key): void
    {
        $exists = $this->db->one('SELECT 1 AS x FROM powiadomienia WHERE id_uzytkownika = ? AND typ = ? AND id_obiektu = ? AND klucz = ?', 'isis', [$uid, $type, $objectId, $key]);
        if ($exists !== null) {
            return;
        }
        try {
            $this->db->run('INSERT INTO powiadomienia (id_uzytkownika, typ, tresc, id_obiektu, klucz) VALUES (?, ?, ?, ?, ?)', 'issis', [$uid, $type, mb_substr($text, 0, 255), $objectId, $key]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                return;
            }
            throw $e;
        }
    }

    public function latest(int $uid, int $limit): array
    {
        return $this->db->rows('SELECT id_powiadomienia, typ, tresc, id_obiektu, przeczytane, data FROM powiadomienia WHERE id_uzytkownika = ? ORDER BY id_powiadomienia DESC LIMIT ' . (int)$limit, 'i', [$uid]);
    }

    public function unread(int $uid): int
    {
        return (int)$this->db->one('SELECT COUNT(*) AS n FROM powiadomienia WHERE id_uzytkownika = ? AND przeczytane = 0', 'i', [$uid])['n'];
    }

    public function markRead(int $uid, ?int $id): void
    {
        $id === null
            ? $this->db->run('UPDATE powiadomienia SET przeczytane = 1 WHERE id_uzytkownika = ?', 'i', [$uid])
            : $this->db->run('UPDATE powiadomienia SET przeczytane = 1 WHERE id_uzytkownika = ? AND id_powiadomienia = ?', 'ii', [$uid, $id]);
    }

    public function forgetTask(int $taskId): void
    {
        $this->db->run("DELETE FROM powiadomienia WHERE typ IN ('PRZYPISANIE', 'ZATWIERDZENIE', 'TERMIN') AND id_obiektu = ?", 'i', [$taskId]);
    }

    public function purge(string $before): void
    {
        $this->db->run('DELETE FROM powiadomienia WHERE przeczytane = 1 AND data < ?', 's', [$before]);
    }
}
